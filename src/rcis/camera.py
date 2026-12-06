"""
Per-CCTV settings chosen in the dashboard (table `cameras`, rancangan_ide/FITUR.md section 1).

One engine process per CCTV: `python -m rcis.cli --camera N`. Camera N reads its RTSP address from
RCIS_RTSP_URL (N = 1) or RCIS_RTSP_URL_N, serves video on port 8000 + N - 1 and writes live_status row N.
"""
from __future__ import annotations

from collections import Counter
import os
from pathlib import Path
from typing import Optional

from rcis.config.settings import DetectionConfig, ModelsConfig

TABLE_FEATURES = {"R4", "R6", "R7", "R11", "R14", "R15", "R18", "R19"}  # need the restaurant detector (tables, food, waiters)
PLATE_FEATURES = {"D3", "D4"}  # kitchen pass plates: same detector (food class) or models/kitchen_detector.pt
GENDER_FEATURES = {"R28"}  # gender + age group classifiers
COCO_VEHICLES = [2, 3, 5, 7]  # car, motorcycle, bus, truck in YOLO bawaan (COCO)
COCO_MODEL = "models/yolo11s.mlpackage"  # YOLO bawaan: knows vehicles even when people use a CCTV-trained model
VEHICLE_NAMES = {"car": "mobil", "motorcycle": "motor", "bus": "bus", "truck": "truk",
                 "mobil": "mobil", "motor": "motor", "truk": "truk"}  # COCO names + our Kaggle model's names


def rtsp_env(camera: int) -> str:
    return "RCIS_RTSP_URL" if camera == 1 else f"RCIS_RTSP_URL_{camera}"


def engine_cameras(storage) -> list[int]:
    """CCTVs scripts/run_engine.sh starts: CCTV 1 and every CCTV added in the web, minus switched-off ones,
    and only those with an RTSP address in .env (the password never goes into the database)."""
    try:
        cur = storage.conn.cursor()
        cur.execute("SELECT id, enabled FROM cameras")
        rows = dict(cur.fetchall())
    except Exception:  # database from before the cameras table / enabled column
        rows = {}
    ids = sorted({1, *rows} - {i for i, on in rows.items() if not on})
    return [i for i in ids if os.environ.get(rtsp_env(i))]


def zones_file(camera: int) -> str:
    """Doors / slots / pass counter of this CCTV (each CCTV sees another room)."""
    return "configs/zones.yaml" if camera == 1 else f"configs/zones_cctv{camera}.yaml"


def video_port(camera: int, base: int = 8000) -> int:
    return base + camera - 1


def apply_features(models: ModelsConfig, features: Optional[set[str]]) -> list[str]:
    """Switch off the models no ticked feature needs (less GPU, less heat). Returns what was switched off.
    None = camera not set up in the dashboard yet: keep everything on, like before per-CCTV settings."""
    if features is None:
        return []
    off = []
    if not features & (TABLE_FEATURES | PLATE_FEATURES):
        models.restaurant_path = models.staff_path = ""
        off.append("detektor meja/piring/pelayan + staf")
    if not features & GENDER_FEATURES:
        models.gender_path = models.age_path = ""
        off.append("jenis kelamin/usia")
    return off


def apply_location(det: DetectionConfig, location: Optional[str], models: Optional[ModelsConfig] = None) -> Optional[str]:
    """Parking CCTV detects vehicles instead of people. Returns the model used, None = unchanged.
    Tested 2026-11-20: YOLO bawaan is better from low/close cameras (our parking videos), our Kaggle model
    (parking_model_path) is better from high cameras looking down. Default: YOLO bawaan, still on CoreML.
    Kitchen CCTV: plates come from models/kitchen_detector.pt once it is trained, else the restaurant model."""
    if location == "dapur" and models is not None and models.restaurant_path and Path(models.kitchen_path).exists():
        coreml = Path(models.kitchen_path).with_suffix(".mlpackage")  # Neural Engine: the .pt on the GPU heats the Mac
        models.restaurant_path = str(coreml) if coreml.exists() else models.kitchen_path
    if location != "parkiran":
        return None
    if det.parking_model_path:
        det.model_path, det.target_classes = det.parking_model_path, [0, 1, 2]  # motor, mobil, truk
    else:
        det.model_path, det.target_classes = COCO_MODEL, list(COCO_VEHICLES)
    det.confidence_threshold = min(det.confidence_threshold, 0.25)  # small motorbikes far from the camera
    return det.model_path


def vehicle_counts(class_ids, names: dict) -> dict[str, int]:
    """Vehicles seen in one frame per type, e.g. {"motor": 2, "mobil": 1}, for the parking tab."""
    if class_ids is None:
        return {}
    c = Counter(VEHICLE_NAMES.get(str(names.get(int(i), "")), "") for i in class_ids)
    c.pop("", None)
    return dict(c)


def location_max_fps(location: Optional[str], max_fps: float) -> float:
    """Kitchen and parking need few frames per second (RANCANGAN.md bagian 6): less heat with 3 cameras."""
    return min(max_fps, 5) if location in ("dapur", "parkiran") else max_fps
