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
        if self.one_by_one:  # CoreML on the Neural Engine, not the GPU (less heat on a fanless Mac)
            results = [self._model.predict(c, imgsz=self.input_size, verbose=False)[0] for c in crops]
        else:
            results = self._model.predict(crops, imgsz=self.input_size, device=self.device, verbose=False)
        for tid, res in zip(tids, results):
            hist = self._history.setdefault(tid, deque(maxlen=self.cfg.gender_max_history))
            hist.append(res.probs.data.cpu().numpy())
        # crops go out of scope here: nothing is saved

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
