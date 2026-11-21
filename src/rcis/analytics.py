"""
Restaurant analytics on top of tracked detections:
named door lines in/out + entry side, polygon zones, dwell time, tables detected by the restaurant model
(no drawing: tables may be moved), sitting status, table sessions with area and party size, food wait,
and a footpoint heatmap.

All positions use the footpoint (bottom-center of the bbox), never the box center.
Timestamps are epoch seconds.
"""

from __future__ import annotations

from collections import deque
from dataclasses import dataclass, field
import logging
from pathlib import Path
from typing import Callable, Deque, Dict, List, Optional, Sequence, Set, Tuple

import cv2
import numpy as np
import supervision as sv
import yaml

from rcis.config.settings import AnalyticsConfig
from rcis.storage import Storage

logger = logging.getLogger("rcis.analytics")

ANCHOR = sv.Position.BOTTOM_CENTER
TABLE_TOUCH = 0.2  # share of a person box over a table box that counts as "at the table"
ZONE_GRACE_SECONDS = 2.0  # out of a zone this long before leaving it counts (boxes flicker)
TABLE_VISIT_SECONDS = 2.0  # at a table this long = visited it (walking past on the way in does not count)
LIVE_EMPTY_SECONDS = 10.0  # floor plan: table shown empty after this long without anyone seated
RELINK_MAX_SECONDS = 3.0  # an ID switch (occlusion) happens within seconds; older lost tracks are other people
ZONE_COLORS = {  # BGR
    "table": (80, 200, 80),
    "door": (255, 180, 0),
    "cashier": (255, 120, 60),
    "queue": (0, 200, 255),
    "staff": (200, 120, 255),
    "restricted": (40, 40, 230),
    "area": (200, 200, 200),
}


@dataclass
class Zone:
    name: str
    kind: str
    polygon: np.ndarray  # (N, 2) int pixels
    detector: sv.PolygonZone


@dataclass
class TrackState:
    first_t: float
    last_t: float
    entry_side: str
    history: Deque[Tuple[float, float, float]] = field(default_factory=lambda: deque(maxlen=2))  # (t, x, y), for relink
    zones: Dict[str, float] = field(default_factory=dict)  # zone name -> enter time
    zone_last: Dict[str, float] = field(default_factory=dict)  # zone name -> last time seen inside
    box_h: float = 0.0  # last box height (px): a relinked ID must be about the same size
    sat_in: Set[str] = field(default_factory=set)
    sitting: bool = False
    waiter_hits: int = 0
    waiter_checks: int = 0  # detector rounds this track was seen in
    tables_visited: Set[str] = field(default_factory=set)
    is_staff: bool = False  # staff place (sticky) or waiter detector (share over the whole visit)
    staff_place: bool = False  # sticky: was in a staff zone (kitchen/bar) or stopped at many tables
    gender: Tuple[Optional[str], Optional[float]] = (None, None)  # votes of tracker IDs merged into this one
    age: Tuple[Optional[str], Optional[float]] = (None, None)  # same, for the age group (anak / dewasa / lansia)


Door = Tuple[str, sv.LineZone]
ROW_NAMES = {1: [""], 2: ["belakang", "depan"], 3: ["belakang", "tengah", "depan"]}  # top -> bottom of the image
COL_NAMES = {1: [""], 2: ["kiri", "kanan"], 3: ["kiri", "tengah", "kanan"]}


def area_name(cx: float, cy: float, w: int, h: int, grid: Sequence[int]) -> str:
    """Room area of a point for area_grid [rows, cols]; 'depan' = bottom of the image (nearest the camera)."""
    rows, cols = grid
    row = ROW_NAMES[rows][min(max(int(cy / h * rows), 0), rows - 1)]
    col = COL_NAMES[cols][min(max(int(cx / w * cols), 0), cols - 1)]
    return "-".join(p for p in (row, col) if p) or "ruangan"


def load_zones(path: str | Path, frame_w: int, frame_h: int) -> Tuple[List[Zone], List[Door]]:
    """Load zones + named door lines from YAML (pixel coordinates). Old single `door_line` = door "pintu"."""
    with open(path, "r", encoding="utf-8") as f:
        data = yaml.safe_load(f) or {}
    scale = np.array([frame_w, frame_h], dtype=float)
    if data.get("coordinate_format", "normalized") == "absolute":
        scale = np.array([1.0, 1.0])

    def to_px(points) -> np.ndarray:
        return np.round(np.asarray(points, dtype=float) * scale).astype(np.int64)

    zones = []
    for z in data.get("zones", []):
        poly = to_px(z["polygon"])
        zones.append(Zone(z["name"], z.get("kind", "area"), poly, sv.PolygonZone(poly, triggering_anchors=(ANCHOR,))))

    doors = list(data.get("doors") or [])
    if data.get("door_line"):
        doors.append({"name": "pintu", **data["door_line"]})
    lines = []
    for d in doors:
        s, e = to_px([d["start"], d["end"]])
        lines.append((d["name"], sv.LineZone(
            start=sv.Point(int(s[0]), int(s[1])), end=sv.Point(int(e[0]), int(e[1])), triggering_anchors=(ANCHOR,))))
    return zones, lines


class RestaurantAnalytics:
    def __init__(
        self,
        config: AnalyticsConfig,
        frame_wh: Tuple[int, int],
        zones: List[Zone],
        doors: Optional[List[Door]] = None,
        storage: Optional[Storage] = None,
    ) -> None:
        self.cfg = config
        self.w, self.h = frame_wh
        self._static_zones = list(zones)  # from zones.yaml; detected tables are appended on every refresh
        self.zones = list(zones)
        self.tables: Dict[str, dict] = {}  # "meja_<n>" -> {"box": xyxy, "area": str}
        self._table_rounds: List[np.ndarray] = []  # table boxes of each detector round since the last refresh
        self._table_window_t0: Optional[float] = None
        self._next_table = 1
        self.doors = list(doors or [])
        self.storage = storage
        self.tracks: Dict[int, TrackState] = {}
        self._lent: Dict[int, Tuple[int, float]] = {}  # old ID -> (ID that got its state by relink, when)
        self.count_in = 0
        self.count_out = 0
        self.table_sessions: Dict[str, dict] = {}  # zone -> {"id", "seated_at", "last_occupied"}
        s = config.heatmap_scale
        self.heatmap = np.zeros((max(1, int(self.h * s)), max(1, int(self.w * s))), dtype=np.float32)
        self._bg_samples: List[np.ndarray] = []
        self._last_bg_t: Optional[float] = None
        self._last_save_t: Optional[float] = None
        # track_id -> (gender label, confidence); wired to GenderVoter.pop by the pipeline
        self.gender_lookup: Optional[Callable[[int], Tuple[Optional[str], Optional[float]]]] = None
        self.age_lookup: Optional[Callable[[int], Tuple[Optional[str], Optional[float]]]] = None  # age GenderVoter.pop
        self._food_seen: Dict[str, float] = {}
        self._cleaning: Dict[str, dict] = {}  # table -> watch for leftover plates after the guests left (R14)
        self._now = 0.0
        self._last_food = np.empty((0, 4))

    # ------------------------------------------------------------------ update
    def _edge_side(self, x: float, y: float) -> str:
        """Side of the frame the track first appeared from (asal lintasan)."""
        dist = {"kiri": x / self.w, "kanan": 1 - x / self.w, "depan": 1 - y / self.h, "belakang": y / self.h}
        return min(dist, key=dist.get)

    def update(
        self,
        detections: sv.Detections,
        t: float,
        frame: Optional[np.ndarray] = None,
        food: Optional[sv.Detections] = None,
        waiters: Optional[sv.Detections] = None,
        tables: Optional[sv.Detections] = None,
    ) -> None:
        """food / waiters / tables are None on frames where the restaurant detector did not run."""
        self._now = t
        if tables is not None:
            self._collect_tables(tables.xyxy, t)
        if len(detections) and detections.tracker_id is not None:
            waiter_hit = np.zeros(len(detections), dtype=bool)
            if waiters is not None and len(waiters):
                waiter_hit = sv.box_iou_batch(detections.xyxy, waiters.xyxy).max(axis=1) > 0.4
            feet = detections.get_anchors_coordinates(ANCHOR)
            inside = {z.name: z.detector.trigger(detections) for z in self.zones if z.kind != "table"}
            inside.update(self._at_table(detections.xyxy))
            crossings = [(name, *line.trigger(detections)) for name, line in self.doors]
            current = {int(tid) for tid in detections.tracker_id}
            for i, tid in enumerate(detections.tracker_id):
                tid = int(tid)
                x, y = float(feet[i, 0]), float(feet[i, 1])
                box_h = float(detections.xyxy[i, 3] - detections.xyxy[i, 1])
                st = self.tracks.get(tid)
                if st is None:
                    st = self.tracks[tid] = self._take_back(tid, current) or self._relink(tid, x, y, t, current, box_h) \
                        or TrackState(first_t=t, last_t=t, entry_side=self._edge_side(x, y))
                st.last_t = t
                st.history.append((t, x, y))
                st.box_h = box_h
                self._update_zones(tid, st, {n: bool(m[i]) for n, m in inside.items()}, t)
                st.waiter_hits += int(waiter_hit[i])
                st.waiter_checks += waiters is not None
                st.staff_place = (
                    st.staff_place
                    or 0 < self.cfg.staff_min_tables <= len(st.tables_visited)
                    or any(z.kind == "staff" and z.name in st.zones for z in self.zones)
                )
                # The waiter detector is not sticky: a dark-jacket guest called 'waiter' for a few seconds becomes
                # a guest again once the share of waiter rounds drops (real waiters stay near 100%).
                st.is_staff = st.staff_place or (
                    st.waiter_hits >= self.cfg.staff_waiter_hits
                    and st.waiter_checks >= 2 * self.cfg.staff_waiter_hits  # seen long enough: not a guest passing the counter
                    and st.waiter_hits >= self.cfg.staff_waiter_ratio * st.waiter_checks)
                self._add_heat(x, y)
                for door, crossed_in, crossed_out in crossings:
                    if crossed_in[i]:
                        self.count_in += 1
                        self._store("add_line_crossing", tid, "in", st.entry_side, t, door)
                    if crossed_out[i]:
                        self.count_out += 1
                        self._store("add_line_crossing", tid, "out", st.entry_side, t, door)

        self._expire(t)
        self._update_tables(t)
        self._update_food(t, food)
        if frame is not None:
            self._sample_background(frame, t)
        if self._last_save_t is None or t - self._last_save_t >= self.cfg.heatmap_save_every_seconds:
            self._last_save_t = t
            self.save_heatmap()

    def _take_back(self, tid: int, current: Set[int]) -> Optional[TrackState]:
        """The tracker revived an ID whose state was relinked to another ID (two boxes flickering in turns):
        the state goes back to its own ID, so the timer does not restart at 0 and the visit is not split."""
        holder, since = self._lent.pop(tid, (None, 0.0))
        if holder not in self.tracks:
            return None
        st = self.tracks.pop(holder)
        if holder in current:  # both boxes visible: the borrower is someone else, starting when it was born
            self.tracks[holder] = TrackState(first_t=since, last_t=st.last_t, entry_side=st.entry_side)
        return st

    def _relink(self, tid: int, x: float, y: float, t: float, current: Set[int], box_h: float = 0.0) -> Optional[TrackState]:
        """Tracker ID switch (occlusion, arms raised): give the new ID the state of the nearest just-lost
        track, so one person stays one visit with one entry side, dwell time and sitting timer."""
        if self.cfg.relink_max_distance <= 0:
            return None
        best, best_d = None, self.cfg.relink_max_distance * self.h
        for old, st in self.tracks.items():  # lost tracks stay here until visit_timeout_seconds
            if old in current or not st.history or t - st.last_t > RELINK_MAX_SECONDS:
                continue  # lost long ago: someone appearing there now is a new person
            if st.box_h and box_h and not 0.6 <= box_h / st.box_h <= 1.67:
                continue  # much bigger or smaller: another person (e.g. guest near the camera vs waiter far away)
            d = float(np.hypot(st.history[-1][1] - x, st.history[-1][2] - y))
            if d <= best_d:
                best, best_d = old, d
        if best is None:
            return None
        st = self.tracks.pop(best)
        self._lent[best] = (tid, t)
        for attr in ("gender", "age"):
            lookup = getattr(self, f"{attr}_lookup")
            vote = lookup(best) if lookup else (None, None)  # frees the old ID's votes
            if vote[0] is not None:
                setattr(st, attr, vote)
        return st

    def _at_table(self, boxes: np.ndarray) -> Dict[str, np.ndarray]:
        """Per table: which people are at it. A person is at the ONE table their box covers most, if that share of
        their box is >= TABLE_TOUCH. Footpoints of seated guests jump around (legs hidden), the box overlap does not;
        widened boxes of neighbouring tables overlap, so one guest must not count at two tables."""
        tables = [z for z in self.zones if z.kind == "table"]
        if not tables:
            return {}
        share = np.zeros((len(tables), len(boxes)))
        area = np.maximum((boxes[:, 2] - boxes[:, 0]) * (boxes[:, 3] - boxes[:, 1]), 1.0)
        for k, z in enumerate(tables):
            (x1, y1), (x2, y2) = z.polygon.min(axis=0), z.polygon.max(axis=0)
            iw = np.clip(np.minimum(boxes[:, 2], x2) - np.maximum(boxes[:, 0], x1), 0, None)
            ih = np.clip(np.minimum(boxes[:, 3], y2) - np.maximum(boxes[:, 1], y1), 0, None)
            share[k] = iw * ih / area
        best = share.argmax(axis=0)
        return {z.name: (best == k) & (share[k] >= TABLE_TOUCH) for k, z in enumerate(tables)}

    def _update_zones(self, tid: int, st: TrackState, inside: Dict[str, bool], t: float) -> None:
        for z in self.zones:
            if inside[z.name]:
                st.zone_last[z.name] = t
                st.zones.setdefault(z.name, t)
                if z.kind == "table" and t - st.zones[z.name] >= TABLE_VISIT_SECONDS:
                    st.tables_visited.add(z.name)  # a stop, not walking past (staff_min_tables)
            elif z.name in st.zones and t - st.zone_last[z.name] > ZONE_GRACE_SECONDS:
                self._close_zone(tid, st, z.name, st.zone_last[z.name])
        st.sitting = not st.is_staff and any(  # seated = touching a table long enough (table sessions / food wait)
            z.kind == "table" and z.name in st.zones and t - st.zones[z.name] >= self.cfg.sitting_min_seconds
            for z in self.zones)
        if st.sitting:
            st.sat_in.update(z.name for z in self.zones if z.kind == "table" and z.name in st.zones)

    def live_summary(self) -> dict:
        """Current state for the web dashboard (people now, door counts, zone occupancy, tables)."""
        # Only people actually seen just now; lost tracks are kept up to visit_timeout for the visit log,
        # but counting them here showed "2 people" when someone walked out and straight back in.
        seen = [st for st in self.tracks.values() if self._now - st.last_t <= self.cfg.live_recent_seconds]
        tables = self._live_tables(seen)  # counters below agree with the floor plan
        return {
            "people_now": len(seen),
            "count_in": self.count_in,
            "count_out": self.count_out,
            "tables_occupied": sum(1 for x in tables if x["status"] != "kosong"),
            "tables_waiting_food": sum(1 for x in tables if x["status"] == "menunggu_makanan"),
            "sitting_now": sum(1 for st in seen if st.sitting),
            "zones": {z.name: sum(1 for st in seen if z.name in st.zones) for z in self.zones},
            "tables": tables,
        }

    def _live_tables(self, seen: List[TrackState]) -> List[dict]:
        """Every table for the dashboard floor plan: position (0..1 of the frame), status, guests seated now."""
        out = []
        for z in self.zones:
            if z.kind != "table":
                continue
            box = self.tables[z.name]["box"] if z.name in self.tables else [*z.polygon.min(axis=0), *z.polygon.max(axis=0)]
            sess = self.table_sessions.get(z.name)
            if sess is not None and self._now - sess["last_occupied"] > LIVE_EMPTY_SECONDS:
                sess = None  # nobody seated for a while: show empty now; the session itself closes after the merge gap
            status = "kosong" if sess is None else ("terisi" if sess["food_done"] else "menunggu_makanan")
            out.append({
                "name": z.name, "area": self._zone_area(z), "status": status,
                "box": [round(float(v) / d, 3) for v, d in zip(box, (self.w, self.h, self.w, self.h))],
                "guests": sum(1 for st in seen if st.sitting and z.name in st.zones),
                "seated_seconds": round(self._now - sess["seated_at"]) if sess else 0,
            })
        return out

    def _close_zone(self, tid: int, st: TrackState, name: str, t: float) -> None:
        enter_t = st.zones.pop(name)
        st.zone_last.pop(name, None)
        self._store("add_zone_event", tid, name, enter_t, t, name in st.sat_in)
        st.sat_in.discard(name)

    # ------------------------------------------------------------------ tables
    def _collect_tables(self, boxes: np.ndarray, t: float) -> None:
        if self._table_window_t0 is None:
            self._table_window_t0 = t
        self._table_rounds.append(np.asarray(boxes, dtype=float).reshape(-1, 4))
        if t - self._table_window_t0 >= self.cfg.table_refresh_seconds or (not self.tables and len(self._table_rounds) >= 5):
            self._refresh_tables(t)

    def _refresh_tables(self, t: float) -> None:
        """Tables = boxes seen in most detector rounds of the window. Matching old tables keep their name, so
        open sessions continue; an occupied table the model no longer sees (people cover it) is kept."""
        clusters: List[Tuple[List[np.ndarray], Set[int]]] = []  # (boxes, rounds that contributed)
        means = np.empty((0, 4))  # running mean box per cluster; the median is taken once at the end
        for r, boxes in enumerate(self._table_rounds):
            for box in boxes:
                if len(clusters):
                    iou = sv.box_iou_batch(box[None], means)[0]
                    best = int(iou.argmax())
                    if iou[best] >= 0.5:
                        members, rounds = clusters[best]
                        members.append(box)
                        rounds.add(r)
                        means[best] += (box - means[best]) / len(members)
                        continue
                clusters.append(([box], {r}))
                means = np.vstack([means, box])
        need = self.cfg.table_min_presence * len(self._table_rounds)
        found = [np.median(c[0], axis=0) for c in clusters if len(c[1]) >= need]

        new: Dict[str, dict] = {}
        old = dict(self.tables)
        for box in found:
            name = None
            if old:
                names = list(old)
                iou = sv.box_iou_batch(box[None], np.array([old[n]["box"] for n in names]))[0]
                if iou.max() >= 0.3:
                    name = names[int(iou.argmax())]
                    del old[name]
            if name is None:
                name, self._next_table = f"meja_{self._next_table}", self._next_table + 1
            cx, cy = (box[0] + box[2]) / 2, (box[1] + box[3]) / 2
            new[name] = {"box": box, "area": area_name(cx, cy, self.w, self.h, self.cfg.area_grid)}
        for name, table in old.items():
            if name in self.table_sessions:
                new[name] = table
            else:
                for tid, st in self.tracks.items():
                    if name in st.zones:
                        self._close_zone(tid, st, name, t)
        self.tables = new
        self.zones = self._static_zones + [self._table_zone(n, tb["box"]) for n, tb in new.items()]
        self._table_rounds, self._table_window_t0 = [], t

    def _table_zone(self, name: str, box: np.ndarray) -> Zone:
        """Table box widened by table_margin: people sit beside the table, their feet are around it."""
        x1, y1, x2, y2 = box
        dx, dy = (x2 - x1) * self.cfg.table_margin, (y2 - y1) * self.cfg.table_margin
        x1, x2 = max(0.0, x1 - dx), min(float(self.w), x2 + dx)
        y1, y2 = max(0.0, y1 - dy), min(float(self.h), y2 + dy)
        poly = np.round(np.array([[x1, y1], [x2, y1], [x2, y2], [x1, y2]])).astype(np.int64)
        return Zone(name, "table", poly, sv.PolygonZone(poly, triggering_anchors=(ANCHOR,)))

    def _zone_area(self, z: Zone) -> str:
        if z.name in self.tables:
            return self.tables[z.name]["area"]
        cx, cy = z.polygon.mean(axis=0)  # hand-drawn table zone (old zones.yaml)
        return area_name(float(cx), float(cy), self.w, self.h, self.cfg.area_grid)

    def _update_tables(self, t: float) -> None:
        """One session per table; survives occlusion / ID switches shorter than table_merge_gap_seconds."""
        for z in self.zones:
            if z.kind != "table":
                continue
            sitters = [st for st in self.tracks.values() if st.sitting and z.name in st.zones]
            sess = self.table_sessions.get(z.name)
            if sitters:
                self._cleaning.pop(z.name, None)  # guests (back) at the table: not waiting to be cleaned
                if sess is None:
                    seated_at = min(st.zones[z.name] for st in sitters)
                    sid = self._store("open_table_session", z.name, seated_at, self._zone_area(z))
                    # food_blocked=None: decided on the first food-detection round (plate already there?)
                    self.table_sessions[z.name] = {
                        "id": sid, "seated_at": seated_at, "last_occupied": t, "food_blocked": None, "food_done": False,
                        "party": len(sitters),
                    }
                else:
                    sess["last_occupied"] = t
                    sess["party"] = max(sess["party"], len(sitters))  # party size = most people seated at once
            elif sess is not None and t - sess["last_occupied"] > self.cfg.table_merge_gap_seconds:
                self._close_table(z.name)
            elif sess is not None and t - sess["last_occupied"] > LIVE_EMPTY_SECONDS:
                self._watch_cleaning(z.name, sess)

    def _watch_cleaning(self, name: str, sess: dict) -> None:
        if name not in self._cleaning:
            self._cleaning[name] = {"id": sess["id"], "left_at": sess["last_occupied"], "start": self._now,
                                    "plate": False, "clear_since": None}

    def _update_cleaning(self, t: float, centers: list) -> None:
        """R14: after the guests left, the leftover plates gone for food_confirm_seconds = table cleaned.
        No plate left on the table = nothing to clean, nothing stored."""
        polys = {z.name: z.polygon.astype(np.float32) for z in self.zones if z.kind == "table"}
        for name, w in list(self._cleaning.items()):
            poly = polys.get(name)
            present = poly is not None and any(cv2.pointPolygonTest(poly, (float(cx), float(cy)), False) >= 0
                                               for cx, cy in centers)
            if present:
                w["plate"], w["clear_since"] = True, None
            elif poly is None or not w["plate"]:
                if poly is None or t - w["start"] >= self.cfg.food_confirm_seconds:  # one missed round is not "empty"
                    del self._cleaning[name]
            else:
                w["clear_since"] = w["clear_since"] or t
                if t - w["clear_since"] >= self.cfg.food_confirm_seconds:
                    del self._cleaning[name]
                    if w["id"] is not None:
                        self._store("set_table_cleaned", w["id"], w["clear_since"], w["clear_since"] - w["left_at"])

    def _update_food(self, t: float, food: Optional[sv.Detections]) -> None:
        """First plate/food that stays in a seated table's zone sets food_arrived_at (-> wait_seconds)."""
        if food is None:
            return
        self._last_food = food.xyxy
        centers = [((x1 + x2) / 2, (y1 + y2) / 2) for x1, y1, x2, y2 in food.xyxy]
        self._update_cleaning(t, centers)
        for z in self.zones:
            sess = self.table_sessions.get(z.name) if z.kind == "table" else None
            if sess is None or sess["food_done"]:
                self._food_seen.pop(z.name, None)
                continue
            poly = z.polygon.astype(np.float32)
            present = any(cv2.pointPolygonTest(poly, (float(cx), float(cy)), False) >= 0 for cx, cy in centers)
            if sess["food_blocked"] is None:
                sess["food_blocked"] = present  # a plate already on the table before seating does not count
            if not present:
                sess["food_blocked"] = False
                self._food_seen.pop(z.name, None)
            elif not sess["food_blocked"]:
                first = self._food_seen.setdefault(z.name, t)
                if t - first >= self.cfg.food_confirm_seconds:
                    sess["food_done"] = True
                    self._food_seen.pop(z.name, None)
                    if sess["id"] is not None:
                        self._store("set_food_arrived", sess["id"], t, t - sess["seated_at"])

    def _close_table(self, name: str) -> None:
        sess = self.table_sessions.pop(name)
        self._watch_cleaning(name, sess)
        if sess["id"] is not None:
            self._store("close_table_session", sess["id"], sess["last_occupied"], sess["party"])

    def _expire(self, t: float, force: bool = False) -> None:
        for tid, st in list(self.tracks.items()):
            if not force and t - st.last_t <= self.cfg.visit_timeout_seconds:
                continue
            for name in list(st.zones):
                self._close_zone(tid, st, name, st.last_t)
            gender, conf = self.gender_lookup(tid) if self.gender_lookup else (None, None)  # also frees memory
            if gender is None:
                gender, conf = st.gender
            age, age_conf = self.age_lookup(tid) if self.age_lookup else (None, None)
            if age is None:
                age, age_conf = st.age
            if st.last_t - st.first_t >= self.cfg.min_visit_seconds:
                role = "staff" if st.is_staff else "customer"
                if st.is_staff:
                    gender, conf, age, age_conf = None, None, None, None  # gender / age stats are for customers only
                self._store("add_visit", tid, st.first_t, st.last_t, st.entry_side, gender, conf, role, age, age_conf)
            del self.tracks[tid]
            self._lent = {old: v for old, v in self._lent.items() if v[0] != tid}

    def _store(self, method: str, *args):
        return getattr(self.storage, method)(*args) if self.storage else None

    # ----------------------------------------------------------------- heatmap
    def _add_heat(self, x: float, y: float) -> None:
        s = self.cfg.heatmap_scale
        r = min(int(y * s), self.heatmap.shape[0] - 1)
        c = min(int(x * s), self.heatmap.shape[1] - 1)
        if r >= 0 and c >= 0:
            self.heatmap[r, c] += 1

    def _sample_background(self, frame: np.ndarray, t: float) -> None:
        """Median of sparse samples removes passers-by; heavy blur on save hides faces."""
        if self._last_bg_t is not None and t - self._last_bg_t < 10:
            return
        self._last_bg_t = t
        small = cv2.resize(frame, (self.heatmap.shape[1] * 2, self.heatmap.shape[0] * 2))
        self._bg_samples = (self._bg_samples + [small])[-20:]

    def heatmap_image(self) -> np.ndarray:
        hm = cv2.GaussianBlur(self.heatmap, (0, 0), sigmaX=3)
        norm = (255 * hm / hm.max()).astype(np.uint8) if hm.max() > 0 else hm.astype(np.uint8)
        color = cv2.applyColorMap(norm, cv2.COLORMAP_JET)
        color = cv2.resize(color, (self.heatmap.shape[1] * 2, self.heatmap.shape[0] * 2))
        if not self._bg_samples:
            return color
        bg = np.median(np.stack(self._bg_samples), axis=0).astype(np.uint8)
        bg = cv2.GaussianBlur(bg, (0, 0), sigmaX=4)  # privacy: no recognisable faces on disk
        return cv2.addWeighted(bg, 0.55, color, 0.45, 0)

    def save_heatmap(self) -> None:
        out = Path(self.cfg.exports_dir)
        out.mkdir(parents=True, exist_ok=True)
        np.save(out / "heatmap.npy", self.heatmap)
        cv2.imwrite(str(out / "heatmap.png"), self.heatmap_image())

    # ---------------------------------------------------------------- lifecycle
    def finalize(self, t: float) -> None:
        """Flush open visits, zone events and table sessions (call at shutdown)."""
        self._expire(t, force=True)
        for name in list(self.table_sessions):
            self._close_table(name)
        self.save_heatmap()

    # --------------------------------------------------------------- rendering
    def draw(self, frame: np.ndarray, detections: sv.Detections) -> np.ndarray:
        for z in self.zones:
            color = ZONE_COLORS.get(z.kind, ZONE_COLORS["area"])
            occupancy = sum(1 for st in self.tracks.values() if z.name in st.zones)
            cv2.polylines(frame, [z.polygon.astype(np.int32)], True, color, 2)
            x, y = z.polygon.min(axis=0)
            label = f"{z.name} {self._zone_area(z)}" if z.kind == "table" else z.name
            cv2.putText(frame, f"{label}: {occupancy}", (int(x) + 4, int(y) + 18),
                        cv2.FONT_HERSHEY_SIMPLEX, 0.5, color, 2)
        for x1, y1, x2, y2 in self._last_food:
            cv2.rectangle(frame, (int(x1), int(y1)), (int(x2), int(y2)), (0, 165, 255), 2)
            cv2.putText(frame, "makanan", (int(x1), int(y1) - 4), cv2.FONT_HERSHEY_SIMPLEX, 0.45, (0, 165, 255), 1)
        for name, line in self.doors:
            s, e = line.vector.start, line.vector.end
            cv2.line(frame, (int(s.x), int(s.y)), (int(e.x), int(e.y)), (0, 255, 255), 2)
            cv2.putText(frame, f"{name}: IN {line.in_count}  OUT {line.out_count}", (int(s.x), int(s.y) - 8),
                        cv2.FONT_HERSHEY_SIMPLEX, 0.6, (0, 255, 255), 2)
        if len(detections) and detections.tracker_id is not None:
            feet = detections.get_anchors_coordinates(ANCHOR)
            for (x, y), tid in zip(feet, detections.tracker_id):
                st = self.tracks.get(int(tid))
                if st is None:
                    continue
                tags = ["staf"] if st.is_staff else []
                tags.append(f"{int(self._now - st.first_t) // 60} mnt")  # time in room so far
                cv2.putText(frame, " ".join(tags), (int(x) - 20, int(y) + 16),
                            cv2.FONT_HERSHEY_SIMPLEX, 0.5, (200, 120, 255) if st.is_staff else (80, 200, 80), 2)
        return frame
