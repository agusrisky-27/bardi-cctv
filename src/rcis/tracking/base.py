"""Footpoint helper shared by the tracker and the visualizer."""

from __future__ import annotations

import numpy as np


def calculate_footpoints(xyxy: np.ndarray) -> np.ndarray:
    """
    Calculate bottom-center anchor points (footpoints) from bounding boxes.
    xyxy format: array of shape (N, 4) -> [[x1, y1, x2, y2], ...]
    Returns array of shape (N, 2) -> [[x_foot, y_foot], ...]
    """
    if len(xyxy) == 0:
        return np.empty((0, 2), dtype=np.float32)

    x_center = (xyxy[:, 0] + xyxy[:, 2]) / 2.0
    y_bottom = xyxy[:, 3]
    return np.column_stack((x_center, y_bottom))

