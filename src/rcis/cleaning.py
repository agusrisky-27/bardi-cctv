"""
R15: did the staff wipe the tables inside a cleaning window (e.g. 06:00-08:00 before opening)?

A table counts as wiped only when one person
  1. stands at it (box over >= TOUCH of the table) for >= DWELL_SECONDS without a gap > GAP_SECONDS, and
  2. has a wrist (pose model) over the table that keeps moving for >= WIPE_SECONDS in total, and
  3. sweeps over >= WIPE_SPREAD of the table width or depth (eating = small moves near the plate).
Walking past fails 1, standing and chatting fails 2, a guest eating fails 3.

Proof photo: the frame of the last sweeping moment, heads blurred (blur_faces), saved in alerts_dir.
Telegram: one "done" message once min_ratio of the known tables is wiped; otherwise one "not seen" message at
the deadline naming the tables. If the camera saw less than COVERAGE_OK of the window (engine off, dark picture)
the message says so instead of blaming the staff.
Limit: an engine that is off at the deadline sends nothing (the dashboard bot's offline alert covers opening hours).
"""

from __future__ import annotations

from dataclasses import dataclass, field
from datetime import datetime, time as dtime, timedelta
import logging
import math
from pathlib import Path
from typing import Callable, Dict, List, Optional, Sequence, Tuple

import cv2
import numpy as np
import supervision as sv

from rcis.security import blur_faces

logger = logging.getLogger("rcis.cleaning")

TOUCH = 0.2  # share of the table box covered by the person box = standing at it
DWELL_SECONDS = 20.0
GAP_SECONDS = 2.0  # lost for a moment (box flicker) still the same stay
WIPE_SECONDS = 10.0  # wrist moving over the table, summed
WIPE_MOVE = 0.03  # wrist moved this share of the table size since the last pose sample = moving
WIPE_SPREAD = 0.25  # wrist positions span this share of the table width or depth
POSE_EVERY_SECONDS = 0.5  # pose model at most twice a second, only for people standing at a table
DARK_MEAN = 35  # mean grey below this = camera sees nothing (night, lights off)
COVERAGE_OK = 0.8
Pose = Callable[[np.ndarray, Sequence], List[Optional[np.ndarray]]]  # (frame, person boxes) -> wrists (k, 2) per box


@dataclass
class Window:
    name: str
    start: dtime
    end: dtime  # end <= start = runs past midnight
    min_ratio: float = 0.8

    @classmethod
    def parse(cls, d: dict) -> "Window":
        hm = lambda s: dtime(*map(int, str(s).split(":")))  # noqa: E731
        return cls(str(d.get("name") or "Bersih meja"), hm(d["start"]), hm(d["end"]), float(d.get("min_ratio") or 0.8))

    def occurrence(self, now: datetime) -> Optional[Tuple[datetime, datetime]]:
        for day in (now.date(), now.date() - timedelta(days=1)):
            s, e = datetime.combine(day, self.start), datetime.combine(day, self.end)
            if e <= s:
                e += timedelta(days=1)
            if s <= now < e:
                return s, e
        return None


@dataclass
class _Stay:  # one person standing at one table
    first_t: float
    last_t: float
    pose_t: float = 0.0
    wipe: float = 0.0
    last: Optional[np.ndarray] = None  # last wrist position (table-relative)
    lo: Optional[np.ndarray] = None
    hi: Optional[np.ndarray] = None
    photo: Optional[np.ndarray] = None


@dataclass
class _Run:  # one occurrence of a window, e.g. 24 Nov 06:00-08:00
    window: Window
    start: datetime
    end: datetime
    seen: float = 0.0  # seconds of usable picture
    last_t: Optional[float] = None
    tables: set = field(default_factory=set)
    done: Dict[str, str] = field(default_factory=dict)  # table -> photo path
    reported: bool = False


class CleaningWatch:
    def __init__(self, windows: List[Window], storage, sender: Optional[Callable[[str, bytes], None]],
                 alerts_dir: str, pose: Pose) -> None:
        self.windows, self.storage, self.sender, self.pose = windows, storage, sender, pose
        self.alerts_dir = Path(alerts_dir)
        self.runs: Dict[int, _Run] = {}  # window index -> run (two windows may share the default name)
        self.stays: Dict[str, _Stay] = {}

    def update(self, frame: np.ndarray, people: sv.Detections, tables: Dict[str, Sequence[float]], t: float) -> None:
        now = datetime.fromtimestamp(t)
        for i, w in enumerate(self.windows):
            occ = w.occurrence(now)
            run = self.runs.get(i)
            if run is not None and (occ is None or occ[0] != run.start):
                self._deadline(run, frame, people, t)
                del self.runs[i]
            if occ is not None and i not in self.runs:
                self.runs[i] = _Run(w, *occ)
        if not self.runs:
            self.stays.clear()
            return
        lit = float(frame.mean()) >= DARK_MEAN
        for run in self.runs.values():
            if lit and run.last_t is not None:
                run.seen += min(t - run.last_t, 1.0)
            run.last_t = t
            run.tables |= set(tables)
        if lit:
            self._watch_tables(frame, people, tables, t)

    # ------------------------------------------------------------------ per table
    def _watch_tables(self, frame: np.ndarray, people: sv.Detections, tables: Dict[str, Sequence[float]], t: float) -> None:
        at: Dict[str, int] = {}  # table -> index of the person most over it
        for name, box in tables.items():
            tb = np.asarray(box, dtype=float)
            if len(people):
                ix = np.clip(np.minimum(people.xyxy[:, 2], tb[2]) - np.maximum(people.xyxy[:, 0], tb[0]), 0, None)
                iy = np.clip(np.minimum(people.xyxy[:, 3], tb[3]) - np.maximum(people.xyxy[:, 1], tb[1]), 0, None)
                cover = ix * iy / max((tb[2] - tb[0]) * (tb[3] - tb[1]), 1.0)
                if cover.max() >= TOUCH:
                    at[name] = int(cover.argmax())
        for name in [n for n, s in self.stays.items() if n not in at and t - s.last_t > GAP_SECONDS]:
            del self.stays[name]
        due = []
        for name, i in at.items():
            st = self.stays.get(name)
            if st is None:
                st = self.stays[name] = _Stay(t, t)
            st.last_t = t
            if t - st.pose_t >= POSE_EVERY_SECONDS:
                due.append((name, i))
        if not due:
            return
        wrists = self.pose(frame, [people.xyxy[i] for _, i in due])
        for (name, _), wr in zip(due, wrists):
            self._hands(name, np.asarray(tables[name], dtype=float), wr, frame, people, t)

    def _hands(self, name: str, tb: np.ndarray, wrists: Optional[np.ndarray], frame: np.ndarray,
               people: sv.Detections, t: float) -> None:
        st = self.stays[name]
        dt, st.pose_t = min(t - st.pose_t, 1.0), t
        size = np.array([tb[2] - tb[0], tb[3] - tb[1]])
        rel = None if wrists is None or not len(wrists) else (np.asarray(wrists, dtype=float)[:, :2] - tb[:2]) / size
        rel = None if rel is None else rel[np.all((rel > -0.1) & (rel < 1.1), axis=1)]  # hands over the table only
        if rel is None or not len(rel):
            st.last = None
            return
        p = rel.mean(axis=0)
        if st.last is not None and np.abs(p - st.last).max() >= WIPE_MOVE:
            st.wipe += dt
            st.photo = blur_faces(frame, people.xyxy)
        st.last = p
        st.lo = p if st.lo is None else np.minimum(st.lo, p)
        st.hi = p if st.hi is None else np.maximum(st.hi, p)
        wiped = (t - st.first_t >= DWELL_SECONDS and st.wipe >= WIPE_SECONDS
                 and float((st.hi - st.lo).max()) >= WIPE_SPREAD)
        if wiped:
            for run in self.runs.values():
                if name not in run.done:
                    self._wiped(run, name, st, t)

    # ------------------------------------------------------------------ results
    def _wiped(self, run: _Run, name: str, st: _Stay, t: float) -> None:
        path = self._save(f"cleaning_{name}", st.photo, t)
        run.done[name] = path
        logger.info("%s: %s dibersihkan (%d/%d)", run.window.name, name, len(run.done), len(run.tables))
        if self.storage is not None:
            self.storage.add_cleaning_event(run.window.name, name, st.first_t, t, path)
        need = math.ceil(run.window.min_ratio * len(run.tables))
        if not run.reported and len(run.done) >= max(need, 1):
            run.reported = True
            names = ", ".join(_label(n) for n in sorted(run.done))
            text = (f"✅ {run.window.name} selesai {datetime.fromtimestamp(t):%H:%M}. "
                    f"Meja dibersihkan: {names} ({len(run.done)}/{len(run.tables)}).")
            photos = [cv2.imread(p) for p in list(run.done.values())[:4]]
            self._report(run, "cleaning_done", text, _collage([p for p in photos if p is not None]), t)

    def _deadline(self, run: _Run, frame: np.ndarray, people: sv.Detections, t: float) -> None:
        if run.reported:
            return
        run.reported = True
        span = f"{run.start:%H:%M}-{run.end:%H:%M}"
        if not run.tables:
            text = f"⚠️ {run.window.name} ({span}): meja belum dikenali kamera, kebersihan tidak bisa dinilai."
        else:
            missing = ", ".join(_label(n) for n in sorted(run.tables - set(run.done)))
            text = (f"⚠️ {run.window.name} ({span}): sampai {run.end:%H:%M} belum terdeteksi kegiatan membersihkan di "
                    f"{missing}. Terdeteksi {len(run.done)}/{len(run.tables)} meja.")
        window = (run.end - run.start).total_seconds()
        if run.seen < COVERAGE_OK * window:  # do not blame the staff for what the camera did not see
            text += (f" Catatan: kamera hanya aktif {run.seen / 60:.0f} dari {window / 60:.0f} menit,"
                     " hasil belum pasti.")
        self._report(run, "cleaning_missed", text, blur_faces(frame, people.xyxy if len(people) else []), t)

    def _report(self, run: _Run, kind: str, text: str, img: Optional[np.ndarray], t: float) -> None:
        logger.warning("%s", text)
        path = self._save(kind, img, t) if img is not None else None
        if self.storage is not None:
            self.storage.add_alert(kind, run.window.name, t, path)
        if self.sender is not None and img is not None:
            ok, jpeg = cv2.imencode(".jpg", img)
            try:
                if ok:
                    self.sender(text, jpeg.tobytes())
            except Exception as e:  # never log str(e): requests errors contain the bot token
                logger.warning("Telegram gagal: %s", type(e).__name__)

    def _save(self, prefix: str, img: Optional[np.ndarray], t: float) -> Optional[str]:
        if img is None:
            return None
        self.alerts_dir.mkdir(parents=True, exist_ok=True)
        path = self.alerts_dir / f"{prefix}_{datetime.fromtimestamp(t):%Y%m%d_%H%M%S}.jpg"
        cv2.imwrite(str(path), img)
        return str(path)


def _label(name: str) -> str:
    return name.replace("meja_", "Meja ")


def _collage(images: List[np.ndarray]) -> Optional[np.ndarray]:
    """Up to 4 proof photos in one picture (2 x 2)."""
    if not images:
        return None
    tiles = [cv2.resize(i, (480, 270)) for i in images[:4]]
    if len(tiles) == 1:
        return tiles[0]
    tiles += [np.zeros_like(tiles[0])] * (4 - len(tiles))
    return np.vstack([np.hstack(tiles[:2]), np.hstack(tiles[2:])])


class PoseWrists:
    """Wrists from a COCO pose model (YOLO11n-pose, no training). Loaded on first use, i.e. only inside a window."""

    def __init__(self, path: str, device: str) -> None:
        self.path, self.device, self.model = path, device, None

    def __call__(self, frame: np.ndarray, boxes: Sequence) -> List[Optional[np.ndarray]]:
        return [None if k is None else k[[9, 10]][k[[9, 10], 2] > 0.3, :2]  # COCO: left / right wrist
                for k in self.keypoints(frame, boxes)]

    def keypoints(self, frame: np.ndarray, boxes: Sequence, imgsz: int = 640) -> List[Optional[np.ndarray]]:
        """COCO keypoints (17, 3) of the pose box matching each box (IoU >= 0.3), else None."""
        if self.model is None:
            from pathlib import Path
            from ultralytics import YOLO

            p = Path(self.path)
            if not p.exists() and p.with_suffix(".pt").exists():
                p = p.with_suffix(".pt")
            self.path = str(p)
            self.model = YOLO(self.path, task="pose")
        kw = {"device": self.device} if self.path.endswith(".pt") else {}
        r = self.model.predict(frame, imgsz=imgsz, conf=0.25, verbose=False, **kw)[0]
        if r.keypoints is None or not len(r.boxes):
            return [None] * len(boxes)
        kb, kp = r.boxes.xyxy.cpu().numpy(), r.keypoints.data.cpu().numpy()  # kp: (n, 17, 3)
        iou = sv.box_iou_batch(np.asarray(boxes, dtype=float), kb)
        out: List[Optional[np.ndarray]] = []
        for i in range(len(boxes)):
            j = int(iou[i].argmax())
            out.append(kp[j] if iou[i, j] >= 0.3 else None)
        return out
