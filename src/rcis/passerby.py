"""
P10 (mentor 12 Des): the street in front of the restaurant, as a funnel (rancangan_ide/FITUR.md, Parkiran).

Passed: a vehicle or a pedestrian over a street line (zones.yaml door whose name starts with "jalan").
Glanced: the rider / pedestrian faced the camera (= the restaurant, the camera hangs on its front) in at least
passerby_glance_votes pose rounds. Car drivers are not visible: glance_known = 0.
Slowed: after moving at its own top speed, the passer-by went below SLOW_SHARE of it for passerby_slow_seconds
(speed in body heights per second, so near and far passers-by compare).
Entered: parking gate "in" crossings (vehicle_crossings, P1), counted by the dashboard.
Privacy: keypoints only, no face is recognised or stored; one row per passer-by.
"""

from __future__ import annotations

from collections import deque
from typing import Callable, Dict, List, Optional, Sequence

import numpy as np
import supervision as sv

from rcis.analytics import Door
from rcis.camera import VEHICLE_NAMES
from rcis.config.settings import AnalyticsConfig
from rcis.storage import Storage

STREET_PREFIX = "jalan"  # door lines named jalan... are street lines, the others parking gates
RIDER_SHARE = 0.3  # share of a person box on a vehicle box = its rider
FAST_SHARE, SLOW_SHARE = 0.6, 0.4  # of the passer-by's own top speed
MIN_STEP_SECONDS = 0.4  # speed measured over at least this long (box jitter)
HIST_MAX = 600  # positions kept per object (~50 s at 12 FPS): a parked car stays in view for hours
POSE_EVERY_SECONDS = 0.5  # pose per person at most twice a second (heat on the fanless Mac), like R15
Pose = Callable[[np.ndarray, Sequence], List[Optional[np.ndarray]]]  # frame, boxes -> COCO keypoints (17, 3) or None


def facing_camera(k: Optional[np.ndarray], conf: float = 0.5) -> bool:
    """Nose and both eyes seen, nose between the eyes: the face is turned to the camera."""
    if k is None:
        return False
    nose, left, right = k[0], k[1], k[2]
    return bool(min(nose[2], left[2], right[2]) >= conf and min(left[0], right[0]) <= nose[0] <= max(left[0], right[0]))


def slowed_down(hist: Sequence[tuple], slow_seconds: float) -> bool:
    """hist: (t, cx, cy, h). True if, after reaching FAST_SHARE of its top speed, it moved below SLOW_SHARE of it
    for slow_seconds in total (a car accelerating away from the curb is not 'slowed')."""
    steps, last = [], hist[0] if hist else None
    for t, x, y, h in hist[1:]:
        dt = t - last[0]
        if dt >= MIN_STEP_SECONDS:
            steps.append((dt, float(np.hypot(x - last[1], y - last[2])) / max(h, 1.0) / dt))
            last = (t, x, y, h)
    if not steps:
        return False
    top = max(v for _, v in steps)
    if top <= 0:
        return False
    first_fast = next(i for i, (_, v) in enumerate(steps) if v >= FAST_SHARE * top)
    return sum(dt for dt, v in steps[first_fast + 1:] if v < SLOW_SHARE * top) >= slow_seconds


class Passerby:
    def __init__(self, cfg: AnalyticsConfig, streets: Sequence[Door], names: dict, storage: Optional[Storage] = None,
                 pose: Optional[Pose] = None) -> None:
        self.cfg, self.streets, self.names, self.storage, self.pose = cfg, list(streets), names, storage, pose
        self.person = next((int(i) for i, n in names.items() if n == "person"), None)
        self._tracks: Dict[int, dict] = {}

    def _kind(self, class_id: int) -> str:
        return "orang" if class_id == self.person else VEHICLE_NAMES.get(str(self.names.get(class_id, "")), "lain")

    def update(self, frame: Optional[np.ndarray], detections: sv.Detections, t: float) -> None:
        if len(detections) and detections.tracker_id is not None:
            people = detections.class_id == self.person
            vehicles = np.flatnonzero(~people)
            rides = np.full(len(detections), -1)  # per person: index of the vehicle it rides, -1 = pedestrian
            if len(vehicles) and people.any():
                a, b = detections.xyxy[people], detections.xyxy[vehicles]
                iw = np.clip(np.minimum(a[:, None, 2], b[None, :, 2]) - np.maximum(a[:, None, 0], b[None, :, 0]), 0, None)
                ih = np.clip(np.minimum(a[:, None, 3], b[None, :, 3]) - np.maximum(a[:, None, 1], b[None, :, 1]), 0, None)
                share = iw * ih / np.maximum((a[:, 2] - a[:, 0]) * (a[:, 3] - a[:, 1]), 1.0)[:, None]
                rides[people] = np.where(share.max(axis=1) >= RIDER_SHARE, vehicles[share.argmax(axis=1)], -1)
            for box, tid, cls in zip(detections.xyxy, detections.tracker_id, detections.class_id):
                st = self._tracks.setdefault(int(tid), {"kind": self._kind(int(cls)), "hist": deque(maxlen=HIST_MAX),
                                                        "glances": 0, "passed": None, "rider": 0,
                                                        "known": cls == self.person, "pose_t": -1e18})
                st["last"] = t
                st["hist"].append((t, (box[0] + box[2]) / 2, (box[1] + box[3]) / 2, box[3] - box[1]))
            for i in np.flatnonzero(rides >= 0):  # a vehicle with a visible rider: its glance can be judged
                self._tracks[int(detections.tracker_id[i])]["rider"] += 1
                self._tracks[int(detections.tracker_id[rides[i]])]["known"] = True
            for _, line in self.streets:
                ins, outs = line.trigger(detections)
                for i in np.flatnonzero(ins | outs):
                    st = self._tracks[int(detections.tracker_id[i])]
                    st["passed"] = t if st["passed"] is None else st["passed"]
            if self.pose is not None and people.any():
                idx = [i for i in np.flatnonzero(people)
                       if t - self._tracks[int(detections.tracker_id[i])]["pose_t"] >= POSE_EVERY_SECONDS]
                for i in idx:
                    self._tracks[int(detections.tracker_id[i])]["pose_t"] = t
                for i, k in zip(idx, self.pose(frame, detections.xyxy[idx]) if idx else []):
                    if facing_camera(k):  # a rider's glance belongs to its vehicle, the passer-by
                        owner = detections.tracker_id[rides[i]] if rides[i] >= 0 else detections.tracker_id[i]
                        self._tracks[int(owner)]["glances"] += 1
        self._close(t, timeout=self.cfg.visit_timeout_seconds)

    def finalize(self, t: float) -> None:
        self._close(t, timeout=-1.0)

    def _close(self, t: float, timeout: float) -> None:
        for tid in [tid for tid, st in self._tracks.items() if t - st.get("last", t) > timeout]:
            st = self._tracks.pop(tid)
            if st["passed"] is None or st["rider"] * 2 > len(st["hist"]):  # never passed / a rider (its vehicle counts)
                continue
            glanced = st["glances"] >= self.cfg.passerby_glance_votes
            if self.storage is not None:
                self.storage.add_passerby(st["kind"], st["passed"], glanced,
                                          slowed_down(list(st["hist"]), self.cfg.passerby_slow_seconds), bool(st["known"]))
