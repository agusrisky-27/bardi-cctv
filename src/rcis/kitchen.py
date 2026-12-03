"""
Kitchen CCTV (location "dapur"), camera above the pass counter (rancangan_ide/FITUR.md, Dapur).

D3: how long a plate waits on the pass before a waiter takes it, alert when too long.
D4: plates taken per hour (one kitchen_plates row per plate).
D2: nobody in the kitchen for kitchen_empty_minutes while the restaurant is open.

Plates are the food class of the restaurant detector (models/kitchen_detector.pt once trained, see
ModelsConfig.kitchen_path). Plates do not move, so they are matched by box overlap, without a tracker.
"""

from __future__ import annotations

from dataclasses import dataclass
from typing import List, Optional, Sequence, Tuple

import cv2
import numpy as np
import supervision as sv

from rcis.config.settings import AnalyticsConfig
from rcis.storage import Storage

SAME_PLATE_IOU = 0.3  # box overlap between detector rounds = the same plate
Alert = Tuple[str, str]  # (alert type, Telegram text)


@dataclass(eq=False)  # identity: list.remove must not compare numpy boxes
class Plate:
    box: np.ndarray
    first_t: float
    last_t: float
    alerted: bool = False


class Kitchen:
    def __init__(self, cfg: AnalyticsConfig, pass_zones: Sequence[np.ndarray] = (), storage: Optional[Storage] = None) -> None:
        self.cfg = cfg
        self.pass_zones = [np.asarray(z, dtype=np.float32) for z in pass_zones]  # zones.yaml kind "pass"; none = whole frame
        self.storage = storage
        self.plates: List[Plate] = []
        self._now = 0.0
        self._empty_since: Optional[float] = None
        self._empty_alerted = False
        self._minute: Optional[int] = None  # D1/D2: people seen in the current minute, stored when it ends
        self._people: List[int] = []

    def _on_pass(self, box: np.ndarray) -> bool:
        if not self.pass_zones:
            return True
        c = (float(box[0] + box[2]) / 2, float(box[1] + box[3]) / 2)
        return any(cv2.pointPolygonTest(z, c, False) >= 0 for z in self.pass_zones)

    def _match(self, boxes: np.ndarray, t: float) -> None:
        free = list(range(len(self.plates)))
        for b in boxes:
            best, best_iou = None, SAME_PLATE_IOU
            for i in free:
                iou = float(sv.box_iou_batch(b[None], self.plates[i].box[None])[0, 0])
                if iou >= best_iou:
                    best, best_iou = i, iou
            if best is None:
                self.plates.append(Plate(b, t, t))
            else:
                free.remove(best)
                self.plates[best].box, self.plates[best].last_t = b, t

    def _ready(self, p: Plate) -> bool:
        return p.last_t - p.first_t >= self.cfg.plate_confirm_seconds

    def update(self, t: float, people: int, plates: Optional[np.ndarray], is_open: bool) -> List[Alert]:
        """plates = plate boxes (xyxy) when the detector ran this frame, else None. Returns alerts to send."""
        self._now = t
        alerts: List[Alert] = []
        minute = int(t // 60)
        if minute != self._minute:
            if self._people and self.storage is not None:
                self.storage.add_kitchen_staff(self._minute * 60, sum(self._people) / len(self._people), max(self._people))
            self._minute, self._people = minute, []
        self._people.append(people)
        if plates is not None:
            self._match(np.array([b for b in plates if self._on_pass(b)]).reshape(-1, 4), t)
        for p in list(self.plates):
            if t - p.last_t > self.cfg.plate_gone_seconds:  # taken by a waiter
                self.plates.remove(p)
                if self._ready(p) and self.storage is not None:
                    self.storage.add_kitchen_plate(p.first_t, p.last_t)
            elif (self.cfg.plate_late_minutes and not p.alerted and self._ready(p)
                  and t - p.first_t >= self.cfg.plate_late_minutes * 60):
                p.alerted = True
                alerts.append(("plate_waiting", f"Piring menunggu diantar lebih dari {self.cfg.plate_late_minutes:g} menit"))

        if people == 0 and is_open:
            self._empty_since = t if self._empty_since is None else self._empty_since
            if (self.cfg.kitchen_empty_minutes and not self._empty_alerted
                    and t - self._empty_since >= self.cfg.kitchen_empty_minutes * 60):
                self._empty_alerted = True
                alerts.append(("kitchen_empty", f"Dapur kosong {self.cfg.kitchen_empty_minutes:g} menit di jam buka"))
        else:
            self._empty_since, self._empty_alerted = None, False
        return alerts

    def draw(self, frame: np.ndarray) -> None:
        """Plates the machine counts on the pass, with how long each has waited (orange; red once late)."""
        for p in self.plates:
            if not self._ready(p):
                continue
            wait = self._now - p.first_t
            late = self.cfg.plate_late_minutes and wait >= self.cfg.plate_late_minutes * 60
            color = (40, 40, 220) if late else (0, 165, 255)
            x1, y1, x2, y2 = (int(v) for v in p.box)
            cv2.rectangle(frame, (x1, y1), (x2, y2), color, 2)
            cv2.putText(frame, f"piring {int(wait // 60)}:{int(wait % 60):02d}", (x1, max(12, y1 - 6)),
                        cv2.FONT_HERSHEY_SIMPLEX, 0.5, color, 1)

    def live(self) -> dict:
        """Kitchen numbers for live_status.counts_json (dashboard D2 / D3)."""
        ready = [p for p in self.plates if self._ready(p)]
        return {
            "plates_waiting": len(ready),
            "plate_wait_max": round(max((self._now - p.first_t for p in ready), default=0.0)),
            "empty_seconds": None if self._empty_since is None else round(self._now - self._empty_since),
        }
