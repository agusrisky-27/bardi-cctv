"""
Per-CCTV settings chosen in the dashboard (table `cameras`, rancangan_ide/PILIH_FITUR_CCTV.md).

One engine process per CCTV: `python -m rcis.cli --camera N`. Camera N reads its RTSP address from
RCIS_RTSP_URL (N = 1) or RCIS_RTSP_URL_N, serves video on port 8000 + N - 1 and writes live_status row N.
"""
from __future__ import annotations

from collections import Counter
from typing import Optional

from rcis.config.settings import DetectionConfig, ModelsConfig

TABLE_FEATURES = {"R4", "R6", "R7", "R11"}  # need the restaurant detector (tables, food, waiters)
GENDER_FEATURES = {"R28"}
COCO_VEHICLES = [2, 3, 5, 7]  # car, motorcycle, bus, truck in YOLO bawaan (COCO)
VEHICLE_NAMES = {"car": "mobil", "motorcycle": "motor", "bus": "bus", "truck": "truk",
                 "mobil": "mobil", "motor": "motor", "truk": "truk"}  # COCO names + our Kaggle model's names


def rtsp_env(camera: int) -> str:
    return "RCIS_RTSP_URL" if camera == 1 else f"RCIS_RTSP_URL_{camera}"


def video_port(camera: int, base: int = 8000) -> int:
    return base + camera - 1


def apply_features(models: ModelsConfig, features: Optional[set[str]]) -> list[str]:
    """Switch off the models no ticked feature needs (less GPU, less heat). Returns what was switched off.
    None = camera not set up in the dashboard yet: keep everything on, like before per-CCTV settings."""
    if features is None:
        return []
    off = []
    if not features & TABLE_FEATURES:
        models.restaurant_path = ""
        off.append("detektor meja/piring/pelayan")
    if not features & GENDER_FEATURES:
        models.gender_path = ""
        off.append("jenis kelamin")
    return off


def apply_location(det: DetectionConfig, location: Optional[str]) -> Optional[str]:
    """Parking CCTV detects vehicles instead of people. Returns the model used, None = unchanged.
    Tested 2026-11-20: YOLO bawaan is better from low/close cameras (our parking videos), our Kaggle model
    (parking_model_path) is better from high cameras looking down. Default: YOLO bawaan, still on CoreML."""
    if location != "parkiran":
        return None
    if det.parking_model_path:
        det.model_path, det.target_classes = det.parking_model_path, [0, 1, 2]  # motor, mobil, truk
    else:
        det.target_classes = list(COCO_VEHICLES)
    det.confidence_threshold = min(det.confidence_threshold, 0.25)  # small motorbikes far from the camera
    return det.model_path


def vehicle_counts(class_ids, names: dict) -> dict[str, int]:
    """Vehicles seen in one frame per type, e.g. {"motor": 2, "mobil": 1}, for the parking tab."""
    if class_ids is None:
        return {}
    c = Counter(VEHICLE_NAMES.get(str(names.get(int(i), "")), "") for i in class_ids)
    c.pop("", None)
    return dict(c)
