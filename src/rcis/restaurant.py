"""
Second detector for restaurant objects (tables, plates/food, waiters).

Weights come from the Colab notebook (models/restaurant_detector.pt). A missing
file disables the feature. To try food-wait timing before training, point
`models.restaurant_path` at models/yolo11n.pt and set `food_classes` to COCO
names such as [bowl, cup, sandwich, pizza, cake] (see configs/detection.yaml).
"""

from __future__ import annotations

import logging
from pathlib import Path
from typing import Tuple

import numpy as np
import supervision as sv

from rcis.config.settings import ModelsConfig

logger = logging.getLogger("rcis.restaurant")


CROP_GROW = 0.5  # table box widened by half its size on each axis: plates at the table edge stay in the crop


def crop_box(table: np.ndarray, frame_w: int, frame_h: int, grow: float = CROP_GROW) -> Tuple[int, int, int, int]:
    """Crop of a table for the second plate pass (PEKERJAAN.md T3.3), clipped to the frame."""
    x1, y1, x2, y2 = (float(v) for v in table)
    dx, dy = (x2 - x1) * grow / 2, (y2 - y1) * grow / 2
    return (int(max(0, x1 - dx)), int(max(0, y1 - dy)), int(min(frame_w, x2 + dx)), int(min(frame_h, y2 + dy)))


class RestaurantDetector:
    def __init__(self, cfg: ModelsConfig, device: str, imgsz: int = 640) -> None:
        self.cfg = cfg
        self.device = device
        self.imgsz = imgsz
        self.available = False
        self._model = None
        if not cfg.restaurant_path:
            logger.info("Restaurant detector off (restaurant_path empty): no food-wait / waiter detection.")
            return
        path = Path(cfg.restaurant_path)
        if not path.exists() and path.with_suffix(".pt").exists():
            # CoreML export missing (models/ is not in git): the PyTorch weights run on the GPU instead
            logger.warning("%s not found, using %s instead.", path, path.with_suffix(".pt"))
            path = path.with_suffix(".pt")
        if not path.exists():
            logger.warning("Restaurant weights not found at %s: food-wait & waiter detection disabled.", path)
            return
        from ultralytics import YOLO

        self._model = YOLO(str(path), task="detect")  # task: exported CoreML has no .pt metadata guess
        names = {int(i): str(n).lower() for i, n in self._model.names.items()}
        food, waiter = {c.lower() for c in cfg.food_classes}, {c.lower() for c in cfg.waiter_classes}
        table = {c.lower() for c in cfg.table_classes}
        self._food_ids = [i for i, n in names.items() if n in food]
        self._waiter_ids = [i for i, n in names.items() if n in waiter]
        self._table_ids = [i for i, n in names.items() if n in table]
        if not (self._food_ids or self._waiter_ids or self._table_ids):
            logger.warning("None of %s / %s / %s found in model classes %s: restaurant detector disabled.",
                           sorted(food), sorted(waiter), sorted(table), sorted(names.values()))
            return
        if not self._table_ids:
            logger.warning("Model has no table class: tables, party size and food wait stay off (retrain in Colab).")
        self.available = True
        logger.info("Restaurant detector loaded: %s (food ids %s, waiter ids %s, table ids %s)",
                    path, self._food_ids, self._waiter_ids, self._table_ids)

    def detect(self, frame: np.ndarray) -> Tuple[sv.Detections, sv.Detections, sv.Detections]:
        """Return (food, waiters, tables) detections for one frame."""
        low = min(self.cfg.restaurant_conf, self.cfg.food_conf, self.cfg.waiter_conf)
        res = self._model(frame, conf=low, imgsz=self.imgsz, device=self.device, verbose=False)
        det = sv.Detections.from_ultralytics(res[0])
        if len(det) == 0 or det.class_id is None:
            return sv.Detections.empty(), sv.Detections.empty(), sv.Detections.empty()
        food, waiter = np.isin(det.class_id, self._food_ids), np.isin(det.class_id, self._waiter_ids)
        limit = np.where(food, self.cfg.food_conf, np.where(waiter, self.cfg.waiter_conf, self.cfg.restaurant_conf))
        det = det[det.confidence >= limit]
        return tuple(det[np.isin(det.class_id, ids)] for ids in (self._food_ids, self._waiter_ids, self._table_ids))

    def detect_food_in(self, frame: np.ndarray, tables: list) -> sv.Detections:
        """Plates found in crops of the given tables, in frame coordinates. A far table is small at 960 px; its
        crop is upscaled to the model input, so small plates get bigger (PEKERJAAN.md T3.3)."""
        h, w = frame.shape[:2]
        found = []
        for table in tables:
            x1, y1, x2, y2 = crop_box(table, w, h)
            if x2 - x1 < 8 or y2 - y1 < 8:
                continue
            res = self._model(frame[y1:y2, x1:x2], conf=self.cfg.food_conf, imgsz=self.imgsz, device=self.device,
                              verbose=False)
            det = sv.Detections.from_ultralytics(res[0])
            if len(det) == 0 or det.class_id is None:
                continue
            det = det[np.isin(det.class_id, self._food_ids) & (det.confidence >= self.cfg.food_conf)]
            if len(det):
                det.xyxy = det.xyxy + np.array([x1, y1, x1, y1], dtype=float)
                found.append(det)
        return sv.Detections.merge(found) if found else sv.Detections.empty()
