"""
Parking CCTV (location "parkiran"): vehicles, never people or number plates (rancangan_ide/FITUR.md, Parkiran).

P1: vehicles over a gate line (zones.yaml `doors`, e.g. "gerbang") -> vehicle_crossings, per type.
P2: drawn slots (zones.yaml kind "slot") occupied or free.
P3: parking full (all slots occupied, or parking_capacity vehicles when no slots are drawn), alert once per full spell.
P7: vehicles while the restaurant is closed, alert (blurred photo) each time more vehicles stay than already reported.
"""

from __future__ import annotations

from typing import Dict, List, Optional, Sequence, Tuple

import cv2
import numpy as np
import supervision as sv

from rcis.analytics import Door, Zone
from rcis.camera import VEHICLE_NAMES
from rcis.config.settings import AnalyticsConfig
from rcis.storage import Storage

Alert = Tuple[str, str]  # (alert type, Telegram text)


class Parking:
    def __init__(self, cfg: AnalyticsConfig, slots: Sequence[Zone], gates: Sequence[Door], names: dict,
                 storage: Optional[Storage] = None, frame_wh: Tuple[int, int] = (1, 1)) -> None:
        self.cfg = cfg
        self.slots = list(slots)
        self.gates = list(gates)
        self.names = names  # detector class id -> name (COCO "car" or our model's "mobil")
        self.storage = storage
        self.w, self.h = frame_wh
        self.count_in = self.count_out = 0
        self._vehicles_now = 0
        self._now = 0.0
        self._at_capacity_t = -1e18  # last time the vehicle count reached parking_capacity
        self._state: Dict[str, dict] = {z.name: {"since": None, "last": -1e18, "occupied": False} for z in self.slots}
        self._full = False
        self._night = 0  # P7: vehicles already reported since closing (0 while open)
        self._more_since: Optional[float] = None  # P7: first time more vehicles than reported were seen

    def _kind(self, class_id) -> str:
        return VEHICLE_NAMES.get(str(self.names.get(int(class_id), "")), "lain")

    def full(self) -> bool:
        if self.slots:
            return all(s["occupied"] for s in self._state.values())
        if self.cfg.parking_capacity <= 0:
            return False
        # a box missed for a few frames is not "free": stay full until below capacity for slot_confirm_seconds
        return self._vehicles_now >= self.cfg.parking_capacity or (
            self._full and self._now - self._at_capacity_t < self.cfg.slot_confirm_seconds)

    def update(self, detections: sv.Detections, t: float, is_open: bool = True) -> List[Alert]:
        self._vehicles_now, self._now = len(detections), t
        if 0 < self.cfg.parking_capacity <= self._vehicles_now:
            self._at_capacity_t = t
        if len(detections) and detections.tracker_id is not None:
            for gate, line in self.gates:
                ins, outs = line.trigger(detections)
                for direction, hits in (("in", ins), ("out", outs)):
                    for i in np.flatnonzero(hits):
                        if direction == "in":
                            self.count_in += 1
                        else:
                            self.count_out += 1
                        if self.storage is not None:
                            self.storage.add_vehicle_crossing(self._kind(detections.class_id[i]), direction, gate, t)

        centers = detections.get_anchors_coordinates(sv.Position.CENTER) if len(detections) else np.empty((0, 2))
        wait = self.cfg.slot_confirm_seconds
        for z in self.slots:
            st, poly = self._state[z.name], z.polygon.astype(np.float32)
            if any(cv2.pointPolygonTest(poly, (float(x), float(y)), False) >= 0 for x, y in centers):
                st["since"] = t if st["since"] is None else st["since"]
                st["last"] = t
                st["occupied"] = st["occupied"] or t - st["since"] >= wait
            elif t - st["last"] > wait:  # gone this long (boxes flicker): free again
                st["since"], st["occupied"] = None, False

        alerts: List[Alert] = []
        was, self._full = self._full, self.full()
        if self._full and not was:
            what = f"{len(self.slots)} slot terisi" if self.slots else f"{self._vehicles_now} kendaraan"
            alerts.append(("parking_full", f"Parkir penuh ({what})"))

        n = self._vehicles_now
        if is_open:
            self._night, self._more_since = 0, None
        elif n <= self._night:
            self._more_since = None
        else:  # more vehicles than reported: wait slot_confirm_seconds (a flickering box is not a new car)
            self._more_since = t if self._more_since is None else self._more_since
            if t - self._more_since >= wait:
                self._night, self._more_since = n, None
                alerts.append(("parking_after_hours", f"Ada {n} kendaraan di parkiran di luar jam buka"))
        return alerts

    def live(self) -> dict:
        """Parking numbers for live_status.counts_json (dashboard P2 / P3)."""
        slots = []
        for z in self.slots:
            (x1, y1), (x2, y2) = z.polygon.min(axis=0), z.polygon.max(axis=0)
            slots.append({"name": z.name, "occupied": self._state[z.name]["occupied"],
                          "box": [round(float(x1) / self.w, 4), round(float(y1) / self.h, 4),
                                  round(float(x2) / self.w, 4), round(float(y2) / self.h, 4)]})
        return {"slots": slots, "slot_total": len(slots), "slot_used": sum(s["occupied"] for s in slots), "full": self._full,
                "after_hours": self._night}
