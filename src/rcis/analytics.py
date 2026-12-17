"""
Restaurant analytics on top of tracked detections:
named door lines in/out + entry side, polygon zones, dwell time, tables detected by the restaurant model
(no drawing: tables may be moved), sitting status, table sessions with area and party size, food wait.

All positions use the footpoint (bottom-center of the bbox), never the box center.
Timestamps are epoch seconds.
"""

from __future__ import annotations

from collections import deque
from dataclasses import dataclass, field
import json
import logging
from pathlib import Path
from typing import Callable, Deque, Dict, List, Optional, Sequence, Set, Tuple

import cv2
import numpy as np
import supervision as sv
import yaml

from rcis.config.settings import AnalyticsConfig
from rcis.gender import AGE_MERGE
from rcis.storage import Storage

logger = logging.getLogger("rcis.analytics")

ANCHOR = sv.Position.BOTTOM_CENTER
TABLE_TOUCH = 0.2  # share of a person box over a table box that counts as "at the table"
ZONE_GRACE_SECONDS = 2.0  # out of a zone this long before leaving it counts (boxes flicker)
TABLE_VISIT_SECONDS = 2.0  # at a table this long = visited it (walking past on the way in does not count)
STAFF_COLOR, GUEST_COLOR = (200, 120, 255), (80, 200, 80)  # BGR: waiter purple, guest green (live video)
GUEST_SAT_SECONDS = 60.0  # seated this long = a guest (has_sat); a waiter taking an order stands at a table < 1 min
STAFF_HIDDEN_SECONDS = 10.0  # a waiter box on someone standing where staff vanished this recently = that staff's
FOOD_GAP_SECONDS = 2.0  # a plate missed this briefly (arms, cutlery) is still there: the 3 s check goes on
# Order arrival: the model loses a plate for seconds now and then (demo 17 Des). A plate/drink counts once it was
# seen in >= FOOD_SEEN_SHARE of the rounds over food_arrival_seconds; unseen for FOOD_RESET_SECONDS = start over.
FOOD_SEEN_SHARE = 0.5
FOOD_RESET_SECONDS = 20.0
CROWD_IOU = 0.3  # person box this much on top of another one: whose uniform the waiter box shows is unclear
# Staff classifier votes per track (models/staff_classifier, PEKERJAAN.md T2.2/T2.4): mean probability of 'staf'
STAFF_MIN_VOTES, STAFF_VOTE_ON, STAFF_VOTE_OFF, STAFF_VOTE_HOLD = 3, 0.75, 0.3, 0.5
STAFF_LOCK_VOTES, STAFF_LOCK_PROB = 5, 0.85  # upright confident staff lock: stays PELAYAN when crouching / at tables
STAFF_HANDOFF_SECONDS = 6.0  # counter/pillar exit handoff window for an active staff track
WAITER_LOCK_SECONDS, WAITER_LOCK_SHARE = 5.0, 0.8  # waiter box in >= 80% of rounds for 5 s = staff for the rest of the visit (user 2026-11-26)
LIVE_EMPTY_SECONDS = 10.0  # floor plan: table shown empty after this long without anyone seated
PARTY_SEEN_SECONDS = 2.0  # party size counts guests seen this recently: a lost ID kept until visit_timeout may be the same guest back under a new ID
RELINK_MAX_SECONDS = 3.0  # an ID switch (occlusion) happens within seconds; older lost tracks are other people
# ...except a guest hidden at their seat (passer-by, waiter) for longer: a new box almost on top of the lost one
# (same place AND size) is the same person up to visit_timeout. uji_12: 123 of 294 new IDs were such 3-20 s gaps.
SAME_SPOT_IOU = 0.5
# A door crossing counts once the person stayed on the new side this long; crossing back sooner cancels it
# (someone standing on the line, or a box jittering over it, is not 3 guests).
DOOR_CONFIRM_SECONDS = 1.0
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
    box: Optional[np.ndarray] = None  # last box xyxy (px): a relinked ID must be about the same size / spot
    sat_in: Set[str] = field(default_factory=set)
    sitting: bool = False
    has_sat: bool = False  # sat at a table >= GUEST_SAT_SECONDS in this visit: a guest, its table stops are not a waiter's
    waiter_hits: int = 0
    waiter_checks: int = 0  # detector rounds this track was seen in
    waiter_rounds: Deque[Tuple[float, bool]] = field(default_factory=deque)  # (t, waiter box) over the last WAITER_LOCK_SECONDS
    tables_visited: Set[str] = field(default_factory=set)
    is_staff: bool = False  # staff place (sticky) or waiter detector (share over the whole visit)
    staff_locked: bool = False  # sticky high-confidence staff lock (survives crouching, back views, long table stops)
    staff_place: bool = False  # sticky: was in a staff zone (kitchen/bar) or stopped at many tables
    waiter_lock: bool = False  # sticky unless the staff classifier clearly says guest: waiter box >= 80% of rounds for 5 s
    gender: Tuple[Optional[str], Optional[float]] = (None, None)  # votes of tracker IDs merged into this one
    age: Tuple[Optional[str], Optional[float]] = (None, None)  # same, for the age group (anak / dewasa; lansia counts as dewasa)
    door_pending: Dict[str, Tuple[str, float, int]] = field(default_factory=dict)  # door -> (direction, time, tracker id)
    door_last: Dict[str, str] = field(default_factory=dict)  # door -> last counted direction (no "in" twice in a row)
    crossings: List[Tuple[int, float]] = field(default_factory=list)  # stored (tracker id, time): relabelled if staff


Door = Tuple[str, sv.LineZone]
ROW_NAMES = {1: [""], 2: ["belakang", "depan"], 3: ["belakang", "tengah", "depan"]}  # top -> bottom of the image
COL_NAMES = {1: [""], 2: ["kiri", "kanan"], 3: ["kiri", "tengah", "kanan"]}


def staff_decision(*, place: bool, waiter_lock: bool, waiter_share: bool, votes: int, prob: float,
                   was_staff: bool, has_sat: bool = False, classifier_on: bool = False,
                   locked: bool = False, vote_on: Optional[float] = None,
                   vote_hold: Optional[float] = None) -> bool:
    """Staff or guest from three layers (PEKERJAAN.md T2.4).
    Once locked=True (earned from >= STAFF_LOCK_VOTES upright votes >= STAFF_LOCK_PROB while not seated), stays True
    through brief back-views/table stops, unless has_sat=True (>= 60s at one table) or clear guest votes (prob <= 0.30).
    When classifier_on=True, decides from classifier votes (+ inner staff zone / waiter-box lock unless classifier says clear guest).
    When classifier_on=False, falls back to baseline rules."""
    on = STAFF_VOTE_ON if vote_on is None else vote_on
    hold = STAFF_VOTE_HOLD if vote_hold is None else vote_hold
    sure = votes >= STAFF_MIN_VOTES
    if classifier_on:
        if place and not (sure and prob <= STAFF_VOTE_OFF):
            return True
        if has_sat:
            return False
        if waiter_lock and not (sure and prob <= STAFF_VOTE_OFF):  # 12 Des: replay CCTV 1 staff recall 0.848 -> 0.871
            return True
        if locked and not (votes >= STAFF_LOCK_VOTES and prob <= STAFF_VOTE_OFF):
            return True
        if not sure:
            return was_staff
        return prob >= on or (was_staff and prob >= hold)
    if place:
        return True
    if has_sat:
        return False
    if sure and prob <= STAFF_VOTE_OFF:
        return False  # issue #3: a dark-dress guest scored 0.9 as 'waiter' by the detector
    if waiter_lock and (not sure or prob >= hold):
        return True
    if sure and (prob >= on or (was_staff and prob >= hold)):
        return True
    return waiter_share and (not sure or prob >= hold)


WAITER_INSIDE = 0.7  # share of a 'waiter' box inside a person box for that person to own it


def _covers(people: np.ndarray, hidden: np.ndarray) -> np.ndarray:
    """Per person: does its box hold >= half of the last box of a staff track that just disappeared (hidden behind)?"""
    if not len(people) or not len(hidden):
        return np.zeros(len(people), dtype=bool)
    ix = np.clip(np.minimum(people[:, None, 2], hidden[None, :, 2]) - np.maximum(people[:, None, 0], hidden[None, :, 0]), 0, None)
    iy = np.clip(np.minimum(people[:, None, 3], hidden[None, :, 3]) - np.maximum(people[:, None, 1], hidden[None, :, 1]), 0, None)
    area = np.maximum((hidden[:, 2] - hidden[:, 0]) * (hidden[:, 3] - hidden[:, 1]), 1.0)
    return (ix * iy / area[None, :] >= 0.5).any(axis=1)


def _one_per_body(boxes: Dict[int, Optional[np.ndarray]]) -> List[int]:
    """IDs left after dropping a box that lies inside a bigger one of nearly the same width: one body with two boxes
    (whole + legs hidden by the table; replay 12 Jul meja_8). A guest seated behind shows only partly inside (~75%)."""
    def area(b):
        return 0.0 if b is None else float((b[2] - b[0]) * (b[3] - b[1]))
    keep: List[int] = []
    for tid in sorted(boxes, key=lambda k: -area(boxes[k])):
        b = boxes[tid]
        if b is None or not any(_same_body(b, boxes[k]) for k in keep if boxes[k] is not None):
            keep.append(tid)
    return [tid for tid in boxes if tid in keep]


def _same_body(small: np.ndarray, big: np.ndarray) -> bool:
    ix = max(0.0, min(small[2], big[2]) - max(small[0], big[0]))
    iy = max(0.0, min(small[3], big[3]) - max(small[1], big[1]))
    inside = ix * iy / max(float((small[2] - small[0]) * (small[3] - small[1])), 1.0)
    return inside >= 0.9 and (small[2] - small[0]) >= 0.6 * (big[2] - big[0])


def _waiter_owner(people: np.ndarray, waiters: np.ndarray) -> np.ndarray:
    """Per person: owns a 'waiter' box this round. Each waiter box goes to ONE person: among the people whose box
    holds >= WAITER_INSIDE of it, the best IoU. The detector often boxes only the upper body (IoU with the full
    person box is low), and a waiter standing in front of a seated guest overlaps both (2026-11-26, A5 12 Jul)."""
    ix = np.clip(np.minimum(people[:, None, 2], waiters[None, :, 2]) - np.maximum(people[:, None, 0], waiters[None, :, 0]), 0, None)
    iy = np.clip(np.minimum(people[:, None, 3], waiters[None, :, 3]) - np.maximum(people[:, None, 1], waiters[None, :, 1]), 0, None)
    w_area = np.maximum((waiters[:, 2] - waiters[:, 0]) * (waiters[:, 3] - waiters[:, 1]), 1.0)
    score = np.where(ix * iy / w_area[None, :] >= WAITER_INSIDE, sv.box_iou_batch(people, waiters), -1.0)
    owner = np.zeros(len(people), dtype=bool)
    for k in range(score.shape[1]):
        j = int(score[:, k].argmax())
        owner[j] |= score[j, k] > 0
    return owner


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
        self._home: Dict[str, np.ndarray] = {}  # single table name -> box where it was last seen (put back = same name)
        self._recalibrate = False  # "Kenali ulang meja": rebuild the tables from the next few rounds
        self.doors = list(doors or [])
        self.storage = storage
        self.tracks: Dict[int, TrackState] = {}
        self._lent: Dict[int, Tuple[int, float]] = {}  # old ID -> (ID that got its state by relink, when)
        self.count_in = 0
        self.count_out = 0
        self.table_sessions: Dict[str, dict] = {}  # zone -> {"id", "seated_at", "last_occupied"}
        # track_id -> (gender label, confidence); wired to GenderVoter.pop by the pipeline
        self.gender_lookup: Optional[Callable[[int], Tuple[Optional[str], Optional[float]]]] = None
        self.age_lookup: Optional[Callable[[int], Tuple[Optional[str], Optional[float]]]] = None  # age GenderVoter.pop
        self.gender_now: Optional[Callable[[int], Tuple[Optional[str], Optional[float]]]] = None  # GenderVoter.current
        self.age_now: Optional[Callable[[int], Tuple[Optional[str], Optional[float]]]] = None
        self._final_labels: Dict[int, Tuple[Optional[str], Optional[str]]] = {}  # tid -> (gender, age) of a closed visit
        self.staff_votes: Optional[Callable[[int], Tuple[int, float]]] = None  # staff GenderVoter.share: (votes, P(staf))
        self.staff_recent: Optional[Callable[[int, int], Tuple[int, float]]] = None  # last N votes (ID-swap guard)
        self.staff_forget: Optional[Callable[[int], object]] = None  # staff GenderVoter.pop: frees the votes
        self.staff_merge: Optional[Callable[[int, int], object]] = None  # staff GenderVoter.merge on _relink
        self._food_seen: Dict[str, float] = {}
        self._food_last: Dict[str, float] = {}  # table -> last round a plate was seen on it
        self._food_rounds: Dict[str, List[int]] = {}  # table -> [rounds, rounds with a plate] since _food_seen
        self._plate_since: Dict[str, float] = {}  # table -> first round of the plate now on it (also before a session opens)
        self._staff_gone: List[Tuple[float, np.ndarray]] = []  # (last seen, box) of staff tracks that disappeared
        self._cleaning: Dict[str, dict] = {}  # table -> watch for leftover plates after the guests left (R14)
        self._now = 0.0
        self._staff_seen_t: Optional[float] = None  # R19: last time staff was in view (or nobody sat)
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
        food: Optional[sv.Detections] = None,
        waiters: Optional[sv.Detections] = None,
        tables: Optional[sv.Detections] = None,
    ) -> None:
        """food / waiters / tables are None on frames where the restaurant detector did not run."""
        self._now = t
        if tables is not None and not any(z.kind == "table" for z in self._static_zones):
            self._collect_tables(tables.xyxy, t)  # tables drawn in the zones file win: the model missed them there
        if len(detections) and detections.tracker_id is not None:
            waiter_hit = np.zeros(len(detections), dtype=bool)
            if waiters is not None and len(waiters):
                waiter_hit = _waiter_owner(detections.xyxy, waiters.xyxy)
            seen = {int(tid) for tid in detections.tracker_id}
            self._staff_gone = [(lt, b) for lt, b in self._staff_gone if t - lt <= STAFF_HIDDEN_SECONDS]
            covers_staff = _covers(detections.xyxy, np.array(
                [st.box for tid, st in self.tracks.items() if st.is_staff and tid not in seen and st.box is not None]
                + [b for _, b in self._staff_gone]).reshape(-1, 4))
            # squeezed together (guest pressed to a waiter at the bar, A5 12 Jul): the waiter box and even the
            # track IDs jump between the two, so these rounds never lock anyone as staff (the share rule still sees them)
            overlap = sv.box_iou_batch(detections.xyxy, detections.xyxy)
            np.fill_diagonal(overlap, 0.0)
            crowded = overlap.max(axis=1) >= CROWD_IOU
            feet = detections.get_anchors_coordinates(ANCHOR)
            inside = {z.name: z.detector.trigger(detections) for z in self.zones if z.kind != "table"}
            inside.update(self._at_table(detections.xyxy))
            crossings = [(name, *line.trigger(detections)) for name, line in self.doors]
            current = {int(tid) for tid in detections.tracker_id}
            for i, tid in enumerate(detections.tracker_id):
                tid = int(tid)
                x, y = float(feet[i, 0]), float(feet[i, 1])
                box = detections.xyxy[i]
                st = self.tracks.get(tid)
                if st is None:
                    st = self.tracks[tid] = self._take_back(tid, current) or self._relink(tid, x, y, t, current, box) \
                        or TrackState(first_t=t, last_t=t, entry_side=self._edge_side(x, y))
                st.last_t = t
                st.history.append((t, x, y))
                st.box = box
                self._update_zones(tid, st, {n: bool(m[i]) for n, m in inside.items()}, t)
                counted = waiters is not None and not covers_staff[i]  # a hidden waiter's box is not this person's
                st.waiter_hits += int(waiter_hit[i] and counted)
                st.waiter_checks += counted
                if counted and not crowded[i]:
                    r = st.waiter_rounds
                    r.append((t, bool(waiter_hit[i])))
                    while len(r) > 1 and r[1][0] <= t - WAITER_LOCK_SECONDS:
                        r.popleft()  # keep one round at or before the window start: covered = t - r[0][0]
                st.staff_place = (
                    st.staff_place
                    or any(z.kind == "staff" and z.name in st.zones for z in self.zones)
                )
                many_tables = 0 < self.cfg.staff_min_tables <= len(st.tables_visited) and not st.has_sat
                st.waiter_lock = st.waiter_lock or (
                    (t - st.waiter_rounds[0][0] >= WAITER_LOCK_SECONDS if st.waiter_rounds else False)
                    and sum(h for _, h in st.waiter_rounds) >= WAITER_LOCK_SHARE * len(st.waiter_rounds))
                # The waiter share is not sticky: a dark-jacket guest called 'waiter' for a few seconds becomes
                # a guest again once the share of waiter rounds drops (real waiters stay near 100%).
                share = (st.waiter_hits >= self.cfg.staff_waiter_hits
                         and st.waiter_checks >= 2 * self.cfg.staff_waiter_hits  # seen long enough: not a guest passing the counter
                         and st.waiter_hits >= self.cfg.staff_waiter_ratio * st.waiter_checks)
                votes, prob = self.staff_votes(tid) if self.staff_votes else (0, 0.0)
                if st.staff_locked and self.staff_recent is not None:
                    rn, rp = self.staff_recent(tid, STAFF_LOCK_VOTES)
                    if rn >= STAFF_LOCK_VOTES and rp <= STAFF_VOTE_OFF:
                        st.staff_locked = False  # recent upright votes clearly say guest (ID swap when passing)
                        votes, prob = rn, rp
                at_table_long = any(
                    z.kind == "table" and z.name in st.zones and t - st.zones[z.name] >= self.cfg.sitting_min_seconds
                    for z in self.zones)
                if not st.has_sat and not at_table_long and votes >= STAFF_LOCK_VOTES and prob >= STAFF_LOCK_PROB:
                    st.staff_locked = True
                clf_on = self.staff_votes is not None
                place = st.staff_place if clf_on else (st.staff_place or many_tables)
                v_on = self.cfg.staff_vote_on if self.cfg.staff_vote_on != 0.75 else None
                v_hold = self.cfg.staff_vote_hold if self.cfg.staff_vote_hold != 0.50 else None
                st.is_staff = staff_decision(place=place, waiter_lock=st.waiter_lock, waiter_share=share,
                                             votes=votes, prob=prob, was_staff=st.is_staff, has_sat=st.has_sat,
                                             classifier_on=clf_on, locked=st.staff_locked,
                                             vote_on=v_on, vote_hold=v_hold)
                for door, crossed_in, crossed_out in crossings:
                    if crossed_in[i] or crossed_out[i]:
                        way = "in" if crossed_in[i] else "out"
                        if st.door_pending.get(door, ("",))[0] not in ("", way):
                            del st.door_pending[door]  # back over the line before it was confirmed: neither counts
                        else:
                            st.door_pending[door] = (way, t, tid)
                self._confirm_doors(st, t)

        self._expire(t)
        self._update_tables(t)
        recent = [st for st in self.tracks.values() if t - st.last_t <= self.cfg.live_recent_seconds]
        behind = {z.name for z in self.zones if z.kind == "staff"}  # bar/kitchen: staff there is not serving tables
        if (self._staff_seen_t is None or not any(st.sitting for st in recent)
                or any(st.is_staff and not behind & st.zones.keys() for st in recent)):
            self._staff_seen_t = t  # absence counts only while guests sit and no staff is in the dining area
        self._update_food(t, food)

    def table_boxes(self) -> Dict[str, Tuple[float, float, float, float]]:
        """Table name -> box (px) of every table zone, for the cleaning check (rcis.cleaning)."""
        return {z.name: (*z.polygon.min(axis=0), *z.polygon.max(axis=0)) for z in self.zones if z.kind == "table"}

    def _confirm_doors(self, st: TrackState, t: float, force: bool = False) -> None:
        """Store door crossings that held DOOR_CONFIRM_SECONDS (force: the person left the picture right after)."""
        for door, (way, t0, tid) in list(st.door_pending.items()):
            if not force and t - t0 < DOOR_CONFIRM_SECONDS:
                continue
            del st.door_pending[door]
            if st.door_last.get(door) == way:  # e.g. an ID switch replayed the same crossing
                continue
            st.door_last[door] = way
            if way == "in":
                self.count_in += 1
            else:
                self.count_out += 1
            st.crossings.append((tid, t0))
            self._store("add_line_crossing", tid, way, st.entry_side, t0, door)

    def _take_back(self, tid: int, current: Set[int]) -> Optional[TrackState]:
        """The tracker revived an ID whose state was relinked to another ID (two boxes flickering in turns):
        the state goes back to its own ID, so the timer does not restart at 0 and the visit is not split."""
        holder, since = self._lent.pop(tid, (None, 0.0))
        if holder not in self.tracks:
            return None
        st = self.tracks.pop(holder)
        if holder in current:  # both boxes visible: the borrower is someone else, starting when it was born
            self.tracks[holder] = TrackState(first_t=since, last_t=st.last_t, entry_side=st.entry_side)
        elif self.staff_merge:
            self.staff_merge(holder, tid)
        self._rename_in_crowds(holder, tid)
        return st

    def _relink(self, tid: int, x: float, y: float, t: float, current: Set[int],
                box: Optional[np.ndarray] = None) -> Optional[TrackState]:
        """Tracker ID switch (occlusion, arms raised, or staff stepping out from behind a counter): give the new ID
        the state of the nearest just-lost track, so one person stays one visit. Only the counter handoff carries
        the staff votes and lock: an ordinary relink can hand a passing waiter's state to a seated guest (12 Des)."""
        if self.cfg.relink_max_distance <= 0:
            return None
        best, best_d, best_exit = None, self.cfg.relink_max_distance * self.h, False
        upright_new = box is not None and (box[3] - box[1]) >= 1.3 * max(box[2] - box[0], 1.0)
        for old, st in self.tracks.items():  # lost tracks stay here until visit_timeout_seconds
            if old in current or not st.history:
                continue
            same_spot = box is not None and st.box is not None and \
                float(sv.box_iou_batch(box[None], st.box[None])[0, 0]) >= SAME_SPOT_IOU
            staff_exit = st.staff_place and st.is_staff and upright_new and t - st.last_t <= STAFF_HANDOFF_SECONDS
            if t - st.last_t > RELINK_MAX_SECONDS and not same_spot and not staff_exit:
                continue  # lost long ago: someone appearing there now is a new person
            if box is not None and st.box is not None:
                ratio = (box[3] - box[1]) / max(st.box[3] - st.box[1], 1e-6)
                hi = 2.6 if staff_exit else 1.67  # stepping out from behind bar counter reveals hidden legs (~2x taller)
                lo = 0.5 if staff_exit else 0.6
                if not lo <= ratio <= hi:
                    continue
            d = float(np.hypot(st.history[-1][1] - x, st.history[-1][2] - y))
            if staff_exit and box is not None and st.box is not None:
                head_d = float(np.hypot(0.5 * (st.box[0] + st.box[2]) - 0.5 * (box[0] + box[2]), st.box[1] - box[1]))
                d = min(d, head_d)
            if d <= best_d:
                best, best_d, best_exit = old, d, staff_exit
        if best is None:
            return None
        st = self.tracks.pop(best)
        self._lent[best] = (tid, t)
        if best_exit and self.staff_merge:
            self.staff_merge(best, tid)
        elif not best_exit:
            st.staff_locked = False  # replay CCTV 1 12 Des: M1 0.795 -> 0.919, M2 unchanged
            # the old ID keeps its own votes (freed with the holder's visit): the tracker may revive it (_take_back)
        for attr in ("gender", "age"):
            lookup = getattr(self, f"{attr}_lookup")
            vote = lookup(best) if lookup else (None, None)  # frees the old ID's votes
            if vote[0] is not None:
                setattr(st, attr, vote)
        self._rename_in_crowds(best, tid)
        return st

    def _rename_in_crowds(self, old: int, new: int) -> None:
        """A guest's state moved to a new tracker ID: the table composition must read the new one (else 'unknown')."""
        for sess in self.table_sessions.values():
            sess["crowd"] = [new if c == old else c for c in sess.get("crowd", [])]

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
                if z.kind == "table" and t - st.zones[z.name] >= TABLE_VISIT_SECONDS and not st.has_sat:
                    st.tables_visited.add(z.name)  # a stop, not walking past (staff_min_tables)
            elif z.name in st.zones and t - st.zone_last[z.name] > ZONE_GRACE_SECONDS:
                self._close_zone(tid, st, z.name, st.zone_last[z.name])
        st.sitting = not st.is_staff and any(  # seated = touching a table long enough (table sessions / food wait)
            z.kind == "table" and z.name in st.zones and t - st.zones[z.name] >= self.cfg.sitting_min_seconds
            for z in self.zones)
        if st.sitting:
            st.sat_in.update(z.name for z in self.zones if z.kind == "table" and z.name in st.zones)
        if st.sitting and not st.staff_place and not st.staff_locked:  # seated guest only: a waiter serving a table > 60 s stays staff (user 12 Des)
            st.has_sat |= any(z.kind == "table" and z.name in st.zones and t - st.zones[z.name] >= GUEST_SAT_SECONDS
                              for z in self.zones)
        if st.has_sat:
            st.staff_locked = False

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
            "counts": {  # R19 (dining CCTV only; kitchen/parking engines write their own counts)
                "guests_now": sum(1 for st in seen if not st.is_staff),
                "staff_now": sum(1 for st in seen if st.is_staff),
                "staff_absent_seconds": round(self._now - self._staff_seen_t) if self._staff_seen_t is not None else 0,
            },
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
                "food_wait_seconds": round(sess["food_wait"]) if sess and sess["food_done"] else None,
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
        quick = not self.tables or self._recalibrate  # no tables yet / owner asked: decide after 5 rounds
        if t - self._table_window_t0 >= self.cfg.table_refresh_seconds or (quick and len(self._table_rounds) >= 5):
            self._recalibrate = False
            self._refresh_tables(t)

    def recalibrate(self) -> None:
        """Tables were moved or pushed together: forget the rounds collected so far and rebuild from the next 5."""
        self._table_rounds, self._table_window_t0, self._recalibrate = [], None, True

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
            name = self._merged_name(box)
            if name:  # tables pushed together: one party at one table "meja_4+6"
                if name not in self.tables:
                    self._store("add_alert", "table_merged", name, t, None)
                for part in [name] + [f"meja_{n}" for n in name[5:].split("+")]:
                    if part not in self.table_sessions:
                        old.pop(part, None)
            elif any("+" not in n for n in old):  # a merged name never passes to a single table
                names = [n for n in old if "+" not in n]
                iou = sv.box_iou_batch(box[None], np.array([old[n]["box"] for n in names]))[0]
                if iou.max() >= 0.3:
                    name = names[int(iou.argmax())]
                    del old[name]
            if name is None:  # a table put back on its old spot gets its old number
                free = [n for n in self._home if n not in new and n not in old]
                if free:
                    iou = sv.box_iou_batch(box[None], np.array([self._home[n] for n in free]))[0]
                    name = free[int(iou.argmax())] if iou.max() >= 0.3 else None
            if name is None:
                name, self._next_table = f"meja_{self._next_table}", self._next_table + 1
            if "+" not in name:
                self._home[name] = box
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

    def _merged_name(self, box: np.ndarray) -> Optional[str]:
        """'meja_4+6' when this box covers most (>= 60%) of two or more known single tables, else None."""
        def covered(home: np.ndarray) -> float:
            w = min(box[2], home[2]) - max(box[0], home[0])
            h = min(box[3], home[3]) - max(box[1], home[1])
            return max(w, 0) * max(h, 0) / max((home[2] - home[0]) * (home[3] - home[1]), 1e-9)
        parts = sorted((int(n[5:]) for n, home in self._home.items() if covered(home) >= 0.6))
        return "meja_" + "+".join(map(str, parts)) if len(parts) >= 2 else None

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
            seated = {tid: st for tid, st in self.tracks.items() if st.sitting and z.name in st.zones}
            sitters = list(seated.values())  # lost IDs too: an occluded guest still occupies the table
            # at this table when last seen: a state relinked to someone away from it stays "in" the zone for the grace
            in_view = _one_per_body({tid: st.box for tid, st in seated.items()
                                     if t - st.last_t <= PARTY_SEEN_SECONDS and st.zone_last.get(z.name) == st.last_t})
            sess = self.table_sessions.get(z.name)
            if sitters:
                self._cleaning.pop(z.name, None)  # guests (back) at the table: not waiting to be cleaned
                if sess is None:
                    seated_at = min(st.zones[z.name] for st in sitters)
                    self._store("open_table_session", z.name, seated_at, self._zone_area(z))
                    # food_blocked=None: decided on the first food-detection round (plate already there?)
                    self.table_sessions[z.name] = {
                        "seated_at": seated_at, "last_occupied": t, "food_blocked": None, "food_done": False,
                        "party": len(in_view), "crowd": in_view,  # tracker ids at the fullest moment (issue #10)
                    }
                    self._store("set_party_size", z.name, seated_at, len(in_view))
                else:
                    sess["last_occupied"] = t
                    if len(in_view) > sess["party"]:  # party size = most people seated at once; saved as it grows
                        sess["party"] = len(in_view)
                        sess["crowd"] = in_view
                        self._store("set_party_size", z.name, sess["seated_at"], sess["party"])
            elif sess is not None and t - sess["last_occupied"] > self.cfg.table_merge_gap_seconds:
                self._close_table(z.name)
            elif sess is not None and t - sess["last_occupied"] > LIVE_EMPTY_SECONDS:
                self._watch_cleaning(z.name, sess)

    def _watch_cleaning(self, name: str, sess: dict) -> None:
        if name not in self._cleaning:
            self._cleaning[name] = {"seated_at": sess["seated_at"], "left_at": sess["last_occupied"], "start": self._now,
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
                    self._store("set_table_cleaned", name, w["seated_at"], w["clear_since"], w["clear_since"] - w["left_at"])

    def _update_food(self, t: float, food: Optional[sv.Detections]) -> None:
        """First plate/food that stays in a seated table's zone sets food_arrived_at (-> wait_seconds)."""
        if food is None:
            return
        self._last_food = food.xyxy
        centers = [((x1 + x2) / 2, (y1 + y2) / 2) for x1, y1, x2, y2 in food.xyxy]
        self._update_cleaning(t, centers)  # cleaning: any leftover plate/glass
        conf = food.confidence if food.confidence is not None else np.ones(len(food))
        names = food.data.get("class_name", [""] * len(food))  # "minuman" (model tahap 1): a tall glass is an order too
        centers = [((x1 + x2) / 2, (y1 + y2) / 2) for (x1, y1, x2, y2), c, n in zip(food.xyxy, conf, names)
                   if c >= self.cfg.food_arrival_conf
                   and (n == "minuman" or x2 - x1 >= self.cfg.food_min_aspect * max(y2 - y1, 1.0))]
        for z in self.zones:
            if z.kind != "table":
                continue
            poly = z.polygon.astype(np.float32)
            present = any(cv2.pointPolygonTest(poly, (float(cx), float(cy)), False) >= 0 for cx, cy in centers)
            if present:
                self._food_last[z.name] = t
                self._plate_since.setdefault(z.name, t)
            elif t - self._food_last.get(z.name, -np.inf) > FOOD_GAP_SECONDS:
                self._plate_since.pop(z.name, None)
            sess = self.table_sessions.get(z.name)
            if sess is None or sess["food_done"]:
                self._food_seen.pop(z.name, None); self._food_rounds.pop(z.name, None)
                continue
            if sess["food_blocked"] is None:  # a plate already on the table before seating does not count;
                # one served during sitting_min_seconds (before the session opened) does
                sess["food_blocked"] = present and self._plate_since[z.name] <= sess["seated_at"]
            gone = t - self._food_last.get(z.name, -np.inf)
            if not present and gone > FOOD_GAP_SECONDS:  # the plate that was there before seating is gone
                sess["food_blocked"] = False
            if sess["food_blocked"] or (not present and z.name not in self._food_seen):
                continue
            if not present and gone > FOOD_RESET_SECONDS:  # really gone: start over
                self._food_seen.pop(z.name, None); self._food_rounds.pop(z.name, None)
                continue
            first = self._food_seen.setdefault(z.name, self._plate_since.get(z.name, t))
            seen = self._food_rounds.setdefault(z.name, [0, 0])
            seen[0] += 1; seen[1] += present
            if t - first >= self.cfg.food_arrival_seconds and seen[1] >= FOOD_SEEN_SHARE * seen[0]:
                # arrived when first seen, counted once it was seen often enough
                sess["food_done"] = True
                sess["food_wait"] = first - sess["seated_at"]
                self._food_seen.pop(z.name, None); self._food_rounds.pop(z.name, None)
                self._store("set_food_arrived", z.name, sess["seated_at"], first, first - sess["seated_at"])

    def food_regions(self, n: int) -> List[np.ndarray]:
        """Up to n table boxes (xyxy) whose guests still wait for food, taking turns between calls (T3.3)."""
        if n <= 0:
            return []
        waiting = [z for z in self.zones if z.kind == "table"
                   and not self.table_sessions.get(z.name, {"food_done": True}).get("food_done", True)]
        if not waiting:
            return []
        self._crop_turn = getattr(self, "_crop_turn", -1) + 1
        start = self._crop_turn % len(waiting)
        picked = (waiting[start:] + waiting[:start])[:n]
        return [np.array([*z.polygon.min(axis=0), *z.polygon.max(axis=0)], dtype=float) for z in picked]

    def _label(self, tid: int) -> Tuple[Optional[str], Optional[str]]:
        """(gender, age) of a guest: live vote while in view, else the final vote of their closed visit."""
        st = self.tracks.get(tid)
        if st is None:
            return self._final_labels.get(tid, (None, None))
        g = (self.gender_now(tid) if self.gender_now else (None, None))[0] or st.gender[0]
        a = (self.age_now(tid) if self.age_now else (None, None))[0] or st.age[0]
        return g, AGE_MERGE.get(a, a)

    def _close_table(self, name: str) -> None:
        sess = self.table_sessions.pop(name)
        self._watch_cleaning(name, sess)
        self._store("close_table_session", name, sess["seated_at"], sess["last_occupied"], sess["party"])
        counts: Dict[str, int] = {}
        for tid in sess.get("crowd", []):
            for label in self._label(tid):
                if label:
                    counts[label] = counts.get(label, 0) + 1
            self._final_labels.pop(tid, None)
        self._store("set_composition", name, sess["seated_at"], json.dumps(counts))

    def _expire(self, t: float, force: bool = False) -> None:
        for tid, st in list(self.tracks.items()):
            if not force and t - st.last_t <= self.cfg.visit_timeout_seconds:
                continue
            for name in list(st.zones):
                self._close_zone(tid, st, name, st.last_t)
            self._confirm_doors(st, st.last_t, force=True)
            if st.is_staff and st.box is not None:
                self._staff_gone.append((st.last_t, st.box))  # maybe hidden behind someone: see _covers
            if st.is_staff and st.crossings:  # staff known only after a while: their door crossings are not guests
                self._store("mark_crossings_staff", st.crossings)
            live = self._label(tid)  # before the lookups free the votes
            gender, conf = self.gender_lookup(tid) if self.gender_lookup else (None, None)  # also frees memory
            if gender is None:
                gender, conf = st.gender
            age, age_conf = self.age_lookup(tid) if self.age_lookup else (None, None)
            if self.staff_forget:
                self.staff_forget(tid)
            if age is None:
                age, age_conf = st.age
            if any(tid in s.get("crowd", []) for s in self.table_sessions.values()):  # its table closes later
                self._final_labels[tid] = (gender or live[0], AGE_MERGE.get(age, age) or live[1])
            if st.last_t - st.first_t >= self.cfg.min_visit_seconds:
                role = "staff" if st.is_staff else "customer"
                if st.is_staff:
                    gender, conf, age, age_conf = None, None, None, None  # gender / age stats are for customers only
                self._store("add_visit", tid, st.first_t, st.last_t, st.entry_side, gender, conf, role, age, age_conf)
            del self.tracks[tid]
            for old in [old for old, v in self._lent.items() if v[0] == tid]:
                del self._lent[old]
                if self.staff_forget:
                    self.staff_forget(old)

    def _store(self, method: str, *args):
        return getattr(self.storage, method)(*args) if self.storage else None

    # ---------------------------------------------------------------- lifecycle
    def finalize(self, t: float) -> None:
        """Flush open visits, zone events and table sessions (call at shutdown)."""
        self._expire(t, force=True)
        for name in list(self.table_sessions):
            self._close_table(name)

    # --------------------------------------------------------------- rendering
    def draw(self, frame: np.ndarray, detections: sv.Detections, roles: bool = True) -> np.ndarray:
        """roles: label each person box PELAYAN / tamu (dining room; off for kitchen / parking)."""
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
            for (x, y), box, tid in zip(feet, detections.xyxy.astype(int), detections.tracker_id):
                st = self.tracks.get(int(tid))
                if st is None:
                    continue
                color = STAFF_COLOR if st.is_staff else GUEST_COLOR
                if roles:  # colored box over the plain one + role on top
                    x1, y1, x2, y2 = box
                    cv2.rectangle(frame, (x1, y1), (x2, y2), color, 2)
                    text = "PELAYAN" if st.is_staff else "tamu"
                    (tw, th), _ = cv2.getTextSize(text, cv2.FONT_HERSHEY_SIMPLEX, 0.6, 2)
                    cv2.rectangle(frame, (x1, max(0, y1 - th - 8)), (x1 + tw + 6, max(th + 8, y1)), color, -1)
                    cv2.putText(frame, text, (x1 + 3, max(th + 4, y1 - 4)), cv2.FONT_HERSHEY_SIMPLEX, 0.6, (0, 0, 0), 2)
                tags = ["staf"] if st.is_staff and not roles else []
                tags.append(f"{int(self._now - st.first_t) // 60} mnt")  # time in room so far
                cv2.putText(frame, " ".join(tags), (int(x) - 20, int(y) + 16), cv2.FONT_HERSHEY_SIMPLEX, 0.5, color, 2)
        return frame
