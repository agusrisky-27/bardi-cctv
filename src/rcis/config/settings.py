"""
Configuration management for RCIS using Pydantic schemas.
"""

from __future__ import annotations

import logging
import os
from pathlib import Path
from typing import Annotated, List, Literal, Optional
import yaml
from pydantic import BaseModel, Field

logger = logging.getLogger("rcis.config")


class FileSourceConfig(BaseModel):
    path: str = "data/videos/sample.mp4"
    loop: bool = False
    start_frame: int = 0


class WebcamSourceConfig(BaseModel):
    device_index: int = 0
    desired_fps: int = 30
    desired_width: int = 1280
    desired_height: int = 720


class RTSPSourceConfig(BaseModel):
    url: str = ""
    timeout_sec: int = 10
    reconnect_delay_sec: int = 5
    max_reconnect_attempts: int = 0  # 0 = keep trying: a camera off for minutes must not stop the engine
    buffer_size: int = 1


class CameraConfig(BaseModel):
    id: str = "camera_01"
    name: str = "Default Camera"
    description: str = "Restaurant Surveillance Feed"
    source_type: Literal["file", "webcam", "rtsp"] = "file"
    file: FileSourceConfig = Field(default_factory=FileSourceConfig)
    webcam: WebcamSourceConfig = Field(default_factory=WebcamSourceConfig)
    rtsp: RTSPSourceConfig = Field(default_factory=RTSPSourceConfig)


class DetectionConfig(BaseModel):
    model_name: str = "yolo11n.pt"
    model_path: str = "models/yolo11n.pt"
    device: Literal["mps", "cpu", "cuda"] = "mps"
    target_classes: List[int] = Field(default_factory=lambda: [0])  # 0 = person
    confidence_threshold: float = Field(default=0.35, ge=0.0, le=1.0)
    iou_threshold: float = Field(default=0.50, ge=0.0, le=1.0)
    input_size: int = Field(default=640, ge=320, le=1920)
    parking_model_path: str = ""  # parking CCTV: "" = YOLO bawaan vehicles, or models/backup/vehicle_detector_2026-11-20_tidak_dipakai.pt


class TrackingConfig(BaseModel):
    track_activation_threshold: float = Field(default=0.30, ge=0.0, le=1.0)
    lost_track_buffer_frames: int = Field(default=30, ge=1, le=300)
    minimum_matching_threshold: float = Field(default=0.80, ge=0.0, le=1.0)


class VisualizationConfig(BaseModel):
    show_bounding_boxes: bool = True
    show_track_ids: bool = True
    show_confidences: bool = True
    show_footpoints: bool = True
    show_trajectories: bool = True
    show_telemetry_hud: bool = True
    box_thickness: int = 2
    text_scale: float = 0.5


class AnalyticsConfig(BaseModel):
    """Thresholds for zone, dwell, sitting and visit analytics (all times in seconds)."""

    zones_path: str = "configs/zones.yaml"
    frame_stride: int = Field(default=1, ge=1, le=30)  # process every Nth frame
    max_fps: float = Field(default=10.0, ge=0.0)  # live camera: process at most this many frames/s (0 = no cap)
    # Speed in "frame heights per second" so it is resolution independent
    sitting_min_seconds: float = Field(default=20.0, ge=0.0)  # person box touching a table this long = seated
    visit_timeout_seconds: float = Field(default=5.0, gt=0.0)  # track unseen this long = left
    # A new tracker ID whose footpoint is this close (frame heights) to a just-lost one is the same person; 0 = off
    relink_max_distance: float = Field(default=0.2, ge=0.0)
    live_recent_seconds: float = Field(default=1.0, gt=0.0)  # dashboard "people now" = seen within this
    live_update_seconds: float = Field(default=5.0, gt=0.0)  # write live counters to MySQL for the dashboard
    min_visit_seconds: float = Field(default=2.0, ge=0.0)  # shorter tracks are noise
    table_merge_gap_seconds: float = Field(default=60.0, ge=0.0)  # table empty this long = session over
    # Tables come from the restaurant model (class "table"), never drawn, so they may be moved.
    table_refresh_seconds: float = Field(default=300.0, gt=0.0)  # rebuild the table list this often
    table_min_presence: float = Field(default=0.5, gt=0.0, le=1.0)  # seen in this share of detector rounds = table
    table_margin: float = Field(default=0.25, ge=0.0)  # widen table box by this fraction per side (feet beside it)
    area_grid: List[Annotated[int, Field(ge=1, le=3)]] = Field(default_factory=lambda: [1, 1], min_length=2, max_length=2)
    staff_min_tables: int = Field(default=3, ge=0)  # visits this many tables = staff, not customer; 0 = off
    staff_waiter_hits: int = Field(default=2, ge=1)  # waiter-detector overlaps before a track is staff
    staff_waiter_ratio: float = Field(default=0.6, ge=0.0, le=1.0)  # ...and in at least this share of detector rounds
    staff_vote_on: float = Field(default=0.75, ge=0.0, le=1.0)  # per-camera staff classifier promotion threshold
    staff_vote_hold: float = Field(default=0.50, ge=0.0, le=1.0)  # hysteresis hold threshold once promoted
    # P10 street funnel (rcis.passerby): pose rounds facing the camera = glanced; seconds below 40% of top speed = slowed
    passerby_glance_votes: int = Field(default=2, ge=1)
    passerby_slow_seconds: float = Field(default=1.0, gt=0.0)
    food_confirm_seconds: float = Field(default=3.0, ge=0.0)  # R14 cleaning: leftover plates gone this long
    # "Food arrived" (wait_seconds): plate_food also holds drinks, hands/napkins score 0.20-0.30 (20 Jul A5 clip, 17 Des).
    # Counted only for a wide box (w/h >= food_min_aspect: glasses/bottles are tall), conf >= food_arrival_conf,
    # staying food_arrival_seconds on a seated table.
    food_arrival_seconds: float = Field(default=60.0, ge=0.0)
    food_arrival_conf: float = Field(default=0.35, ge=0.0, le=1.0)
    food_min_aspect: float = Field(default=1.2, ge=0.0)
    # Kitchen CCTV (rcis.kitchen): plates on the pass counter, empty kitchen in opening hours
    kitchen_empty_minutes: float = Field(default=5.0, ge=0.0)  # D2 alert: nobody in the kitchen this long while open (0 = off)
    # Parking CCTV (rcis.parking)
    slot_confirm_seconds: float = Field(default=3.0, ge=0.0)  # vehicle in a slot this long = occupied (passing cars do not count)
    parking_capacity: int = Field(default=0, ge=0)  # P3 without drawn slots: full at this many vehicles (0 = slots only)
    # DB backup to a cloud-synced folder (RCIS_BACKUP_DIR in .env, default data/backups). 0 = only at shutdown.
    backup_every_hours: float = Field(default=1.0, ge=0.0)
    # Retention promised in README.md (Prinsip privasi): older rows (and alert snapshots) are deleted daily. 0 = keep forever.
    retention_event_days: int = Field(default=30, ge=0)  # zone/line events, alerts, table sessions
    retention_visit_days: int = Field(default=365, ge=0)  # visits


class ModelsConfig(BaseModel):
    """Optional Colab-trained weights. A missing file disables that feature (no crash)."""

    restaurant_path: str = "models/restaurant_detector.pt"
    restaurant_conf: float = Field(default=0.35, ge=0.0, le=1.0)
    food_conf: float = Field(default=0.20, ge=0.0, le=1.0)  # plates only: on-table plates often score 0.15-0.35
    waiter_conf: float = Field(default=0.50, ge=0.0, le=1.0)  # waiters only: a dressed guest scored 0.38-0.46
    restaurant_every_n: int = Field(default=3, ge=1)  # run every Nth processed frame
    food_classes: List[str] = Field(default_factory=lambda: ["plate_food", "makanan", "minuman"])
    waiter_classes: List[str] = Field(default_factory=lambda: ["waiter"])
    table_classes: List[str] = Field(default_factory=lambda: ["table"])
    gender_path: str = "models/gender_classifier.mlpackage"
    gender_input_size: int = Field(default=96, ge=32)
    gender_every_n: int = Field(default=3, ge=1)  # classify each track every Nth processed frame
    gender_min_height_ratio: float = Field(default=0.25, ge=0.0, le=1.0)  # bbox height / frame height
    gender_min_votes: int = Field(default=5, ge=1)
    gender_min_confidence: float = Field(default=0.65, ge=0.0, le=1.0)
    gender_max_history: int = Field(default=30, ge=1)
    # Age group (anak / dewasa; the model's lansia is added to dewasa, gender.AGE_MERGE), training/colab/train_age_classifier.ipynb; voting uses the gender_* limits above
    age_path: str = "models/age_classifier.mlpackage"
    age_input_size: int = Field(default=128, ge=32)
    # Staff vs guest per track (staf / tamu), training/*/train_staff_classifier*.ipynb (PEKERJAAN.md T2.2). Missing = off,
    # the waiter-box rules alone decide. Voting uses the gender_* limits above; thresholds in analytics.STAFF_VOTE_*
    staff_path: str = "models/staff_classifier.mlpackage"
    staff_input_size: int = Field(default=128, ge=32)
    # Staff marker (mentor 12 Des): bright vest/apron colour per restaurant, "hijau" / "oranye" / "kuning" / "pink" /
    # "merah" / "biru" or "H1,S1,V1,H2,S2,V2" (OpenCV HSV, H 0-179; H1 > H2 wraps red). Empty = off. Works without staff_path.
    staff_marker: str = ""
    staff_marker_share: float = Field(default=0.15, gt=0.0, le=1.0)  # share of the torso in that colour = staff vote
    # None = a seen marker replaces the model's vote (vivid vest). A number = it is added to the model's log-odds of staff
    # (log of how much more often staff wear it than guests), only towards staff: a real uniform colour strengthens an
    # unsure model but does not overrule a sure guest. Measured 12 Des: CCTV 1 "seragam_gelap" 44,6% staff / 2,8% guest
    # boxes -> 2.77; CCTV 2 "seragam_navy" 13,7% / 0,4% -> 3.5.
    staff_marker_weight: Optional[float] = Field(default=None, gt=0.0)
    # Second plate pass on crops of tables still waiting for food (PEKERJAAN.md T3.3): max tables per detector round.
    # 0 = off (default) until heat and plate recall (M4) are measured with scripts/putar_ulang.py.
    table_crop_max: int = Field(default=0, ge=0, le=8)
    # R15 cleaning check: COCO pose model (wrists), no training; runs only inside cleaning windows
    pose_path: str = "models/yolo11n-pose.pt"


class SecurityConfig(BaseModel):
    """Alert rules. Telegram token/chat id come from .env (TELEGRAM_TOKEN, TELEGRAM_CHAT_ID)."""

    alerts_dir: str = "data/alerts"  # only face-blurred snapshots are ever written here
    restricted_cooldown_seconds: float = Field(default=60.0, ge=0.0)
    loiter_seconds: float = Field(default=600.0, ge=0.0)  # present this long without sitting = loitering; 0 = off
    after_hours_cooldown_seconds: float = Field(default=600.0, ge=0.0)
    open_hour: Optional[int] = Field(default=None, ge=0, le=23)  # None = after-hours alert off
    close_hour: Optional[int] = Field(default=None, ge=0, le=23)
    after_hours_people: bool = True  # "people after hours" alert; kitchen CCTV only with D12 (camera.after_hours_people)
    head_blur_fraction: float = Field(default=0.25, gt=0.0, le=1.0)  # top part of a person box that is blurred
    live_blur: bool = False  # blur heads in live video / display / --save; off while testing and demoing (user 14 Dec)


class AppConfig(BaseModel):
    camera: CameraConfig = Field(default_factory=CameraConfig)
    detection: DetectionConfig = Field(default_factory=DetectionConfig)
    tracking: TrackingConfig = Field(default_factory=TrackingConfig)
    visualization: VisualizationConfig = Field(default_factory=VisualizationConfig)
    analytics: AnalyticsConfig = Field(default_factory=AnalyticsConfig)
    models: ModelsConfig = Field(default_factory=ModelsConfig)
    security: SecurityConfig = Field(default_factory=SecurityConfig)

    @classmethod
    def load(
        cls,
        camera_config_path: Optional[str | Path] = None,
        detection_config_path: Optional[str | Path] = None,
    ) -> AppConfig:
        """
        Load application configuration from YAML files with graceful fallbacks.
        """
        config_data = {}

        if camera_config_path:
            c_path = Path(camera_config_path)
            if c_path.exists():
                try:
                    with open(c_path, "r", encoding="utf-8") as f:
                        data = yaml.safe_load(f) or {}
                        if "camera" in data:
                            config_data["camera"] = data["camera"]
                except Exception as e:
                    logger.warning("Failed to load camera config from %s: %s", c_path, e)

        if detection_config_path:
            d_path = Path(detection_config_path)
            if d_path.exists():
                try:
                    with open(d_path, "r", encoding="utf-8") as f:
                        data = yaml.safe_load(f) or {}
                        for section in ("detection", "tracking", "visualization", "analytics", "models", "security"):
                            if section in data:
                                config_data[section] = data[section]
                except Exception as e:
                    logger.warning("Failed to load detection config from %s: %s", d_path, e)

        return cls(**config_data)


def load_dotenv(path: str = ".env") -> None:
    """Minimal .env reader (KEY=VALUE lines); real env vars win."""
    if not Path(path).exists():
        return
    for line in Path(path).read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if line and not line.startswith("#") and "=" in line:
            key, value = line.split("=", 1)
            os.environ.setdefault(key.strip(), value.split(" #")[0].strip().strip('"').strip("'"))


def camera_rotation() -> int:
    """RCIS_CAMERA_ROTATE in .env: 180 when the camera is mounted upside down (tripod/ceiling), else 0."""
    value = int(os.environ.get("RCIS_CAMERA_ROTATE", "0") or 0)
    if value not in (0, 180):
        raise ValueError(f"RCIS_CAMERA_ROTATE must be 0 or 180, got {value}")
    return value
