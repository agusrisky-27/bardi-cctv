"""
Gender or age-group estimate per track (prefix "gender" / "age" in ModelsConfig).

Privacy: body crops exist only in memory for one inference call and are never
written to disk. Only the voted label (male / female / None) and its confidence
are kept, and only until the track ends.
"""

from __future__ import annotations

from collections import deque
import logging
from pathlib import Path
from typing import Deque, Dict, Optional, Sequence, Tuple

import numpy as np
import supervision as sv

from rcis.config.settings import ModelsConfig

logger = logging.getLogger("rcis.gender")


# User 2026-11-26: only child / adult. Elderly is too hard to guess from CCTV; its probability counts as adult.
AGE_MERGE = {"lansia": "dewasa"}
# Staff marker colours (OpenCV HSV). Bright, rarely worn by guests; CCTV 1 12 Jul: the real Baba Bistro uniform
# (white tee, dark apron) caught only 48% of staff boxes, so a marker needs a vivid vest/apron (rancangan_ide/PASANG_DI_RESTORAN.md).
MARKERS = {"hijau": "35,120,110,85,255,255", "kuning": "20,120,140,34,255,255", "oranye": "8,150,140,19,255,255",
           "pink": "145,90,120,170,255,255", "merah": "170,140,100,7,255,255", "biru": "95,150,100,125,255,255",
           # real uniforms (weak: use with staff_marker_weight): Baba Bistro dark apron/trousers, Social Monkey navy
           "seragam_gelap": "0,0,0,179,255,60", "seragam_navy": "95,70,25,125,255,90"}


def parse_marker(text: str) -> Optional[Tuple[np.ndarray, np.ndarray]]:
    """'hijau' or 'H1,S1,V1,H2,S2,V2' -> (low, high) HSV; '' -> None."""
    if not text:
        return None
    vals = [int(v) for v in MARKERS.get(text.strip().lower(), text).split(",")]
    if len(vals) != 6:
        raise ValueError(f"staff_marker harus nama warna {sorted(MARKERS)} atau 6 angka H,S,V,H,S,V: {text!r}")
    return np.array(vals[:3], dtype=np.uint8), np.array(vals[3:], dtype=np.uint8)


def marker_share(crop: np.ndarray, marker: Tuple[np.ndarray, np.ndarray]) -> float:
    """Share of the torso (rows 18-80%, middle half of the box) in the marker colour; H low > high wraps red."""
    h, w = crop.shape[:2]
    torso = crop[int(0.18 * h):max(int(0.8 * h), 1), int(0.25 * w):max(int(0.75 * w), 1)]
    if not torso.size:
        return 0.0
    import cv2

    hsv = cv2.cvtColor(torso, cv2.COLOR_BGR2HSV)
    lo, hi = marker
    if lo[0] > hi[0]:
        mask = cv2.inRange(hsv, lo, np.array([179, hi[1], hi[2]], np.uint8)) | \
            cv2.inRange(hsv, np.array([0, lo[1], lo[2]], np.uint8), hi)
    else:
        mask = cv2.inRange(hsv, lo, hi)
    return float(np.count_nonzero(mask)) / mask.size


MIN_UPRIGHT_RATIO = 1.3  # skip_crowded (staff): bent-over / crouching / sideways-seated boxes pollute uniform votes


def aggregate_votes(
    history: Sequence[np.ndarray], names: Sequence[str], min_votes: int, min_conf: float
) -> Tuple[Optional[str], Optional[float]]:
    """Mean probability over frames; classes sharing a name are added up. Too few votes or low confidence -> None."""
    if len(history) < min_votes:
        return None, None
    mean = np.mean(history, axis=0)
    labels = list(dict.fromkeys(names))
    summed = [float(sum(p for n, p in zip(names, mean) if n == label)) for label in labels]
    idx = int(np.argmax(summed))
    conf = summed[idx]
    return (labels[idx] if conf >= min_conf else None), round(conf, 3)


class GenderVoter:
    def __init__(self, cfg: ModelsConfig, device: str, prefix: str = "gender") -> None:
        self.cfg = cfg
        self.device = device
        self.prefix = prefix
        self.input_size = getattr(cfg, f"{prefix}_input_size")
        self.available = False
        self._model = None
        self.names: list[str] = []
        self._history: Dict[int, Deque[np.ndarray]] = {}
        self._n = 0
        self.one_by_one = False  # CoreML export: fixed batch 1
        self.marker = parse_marker(cfg.staff_marker) if prefix == "staff" else None
        if self.marker is not None:  # the marker alone can vote, without a trained staff model
            self.available, self.names = True, ["staf", "tamu"]
            logger.info("staff marker on: %s (share >= %.2f)", cfg.staff_marker, cfg.staff_marker_share)
        model_path = getattr(cfg, f"{prefix}_path")
        if not model_path:
            logger.info("%s estimate off (%s_path empty).", prefix, prefix)
            return
        path = Path(model_path)
        if not path.exists() and path.with_suffix(".pt").exists():  # CoreML not exported on this laptop
            logger.warning("%s not found, using %s instead.", path, path.with_suffix(".pt"))
            path = path.with_suffix(".pt")
        if not path.exists():
            logger.warning("%s weights not found at %s: %s estimate disabled (train in Colab).", prefix, path, prefix)
            return
        from ultralytics import YOLO

        self._model = YOLO(str(path), task="classify")  # task: exported CoreML has no .pt metadata guess
        self.one_by_one = path.suffix == ".mlpackage"
        self.names = [str(n).lower() for _, n in sorted(self._model.names.items())]
        if prefix == "age":
            self.names = [AGE_MERGE.get(n, n) for n in self.names]
        self.available = True
        logger.info("%s classifier loaded: %s (classes: %s)", prefix, path, self.names)

    def update(self, frame: np.ndarray, detections: sv.Detections, skip_crowded: bool = False) -> None:
        """Classify a subset of tracks this frame (spread over frames) and store their probabilities."""
        if not self.available or len(detections) == 0 or detections.tracker_id is None:
            return
        self._n += 1
        frame_h = frame.shape[0]
        crowded = np.zeros(len(detections), dtype=bool)
        if skip_crowded and len(detections) > 1:
            iou = sv.box_iou_batch(detections.xyxy, detections.xyxy)
            np.fill_diagonal(iou, 0.0)
            crowded = iou.max(axis=1) >= 0.55
        crops, tids = [], []
        for idx, (xyxy, tid) in enumerate(zip(detections.xyxy, detections.tracker_id)):
            if crowded[idx]:
                continue  # overlapping people mix guest/staff clothes
            x1, y1, x2, y2 = (int(v) for v in xyxy)
            if (y2 - y1) < self.cfg.gender_min_height_ratio * frame_h:
                continue  # too small to classify reliably
            if skip_crowded and (y2 - y1) < MIN_UPRIGHT_RATIO * max(x2 - x1, 1):
                continue  # crouching / bending at a table or seated sideways: keep prior standing votes clean
            if (int(tid) + self._n) % self.cfg.gender_every_n:
                continue
            crop = frame[max(y1, 0):y2, max(x1, 0):x2]
            if crop.size:
                crops.append(crop)
                tids.append(int(tid))
        if not crops:
            return
        if self._model is None:  # marker only: no vest seen = guest vote
            probs = [np.array([n == "tamu" for n in self.names], dtype=np.float32) for _ in crops]
        elif self.one_by_one:  # CoreML on the Neural Engine, not the GPU (less heat on a fanless Mac)
            probs = [self._model.predict(c, imgsz=self.input_size, verbose=False)[0].probs.data.cpu().numpy() for c in crops]
        else:
            probs = [r.probs.data.cpu().numpy()
                     for r in self._model.predict(crops, imgsz=self.input_size, device=self.device, verbose=False)]
        for tid, crop, p in zip(tids, crops, probs):
            if self.marker is not None and marker_share(crop, self.marker) >= self.cfg.staff_marker_share:
                p = self._with_marker(p)
            hist = self._history.setdefault(tid, deque(maxlen=self.cfg.gender_max_history))
            hist.append(p)
        # crops go out of scope here: nothing is saved

    def _with_marker(self, p: np.ndarray) -> np.ndarray:
        """Probabilities after a marker was seen on the crop (see ModelsConfig.staff_marker_weight)."""
        staff = np.array([n == "staf" for n in self.names], dtype=np.float32)
        w = self.cfg.staff_marker_weight
        if w is None or self._model is None:
            return staff  # vivid vest beats an unsure model
        q = float(np.clip(p @ staff, 1e-4, 1 - 1e-4))
        q = 1.0 / (1.0 + np.exp(-(np.log(q / (1 - q)) + w)))
        rest = p * (1 - staff)
        return (staff * q + rest * ((1 - q) / max(float(rest.sum()), 1e-6))).astype(np.float32)

    def current(self, track_id: int) -> Tuple[Optional[str], Optional[float]]:
        """Voted result so far for a track still in view (the votes are kept, unlike pop)."""
        hist = self._history.get(track_id)
        if not hist:
            return None, None
        return aggregate_votes(list(hist), self.names, self.cfg.gender_min_votes, self.cfg.gender_min_confidence)

    def share(self, track_id: int, label: str = "staf") -> Tuple[int, float]:
        """Live (votes so far, mean probability of label) for a track still in view; (0, 0.0) without votes."""
        hist = self._history.get(track_id)
        if not hist or label not in self.names:
            return 0, 0.0
        mean = np.mean(list(hist), axis=0)
        return len(hist), float(sum(p for n, p in zip(self.names, mean) if n == label))

    def recent_share(self, track_id: int, n: int = 5, label: str = "staf") -> Tuple[int, float]:
        """Recent (votes, mean probability of label) over the last `n` upright votes: detects ID swaps quickly."""
        hist = self._history.get(track_id)
        if not hist or label not in self.names:
            return 0, 0.0
        tail = list(hist)[-n:]
        mean = np.mean(tail, axis=0)
        return len(tail), float(sum(p for name, p in zip(self.names, mean) if name == label))

    def merge(self, old_id: int, new_id: int) -> None:
        """Carry a relinked track's vote history over to its new tracker ID."""
        old = self._history.pop(old_id, None)
        if not old:
            return
        dst = self._history.setdefault(new_id, deque(maxlen=self.cfg.gender_max_history))
        for item in reversed(old):
            if len(dst) >= (dst.maxlen or len(old) + len(dst)):
                break
            dst.appendleft(item)

    def pop(self, track_id: int) -> Tuple[Optional[str], Optional[float]]:
        """Final voted result for a finished track; frees its memory."""
        hist = self._history.pop(track_id, None)
        if not hist:
            return None, None
        return aggregate_votes(list(hist), self.names, self.cfg.gender_min_votes, self.cfg.gender_min_confidence)
