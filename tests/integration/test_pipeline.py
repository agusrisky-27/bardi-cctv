"""
Integration tests for the end-to-end VideoAnalyticsPipeline.
"""

from pathlib import Path
import cv2
import numpy as np
import pytest

from memdb import memory_storage
from rcis.config.settings import AppConfig
from rcis.pipeline import VideoAnalyticsPipeline
from rcis.video.file_source import FileVideoSource


def create_synthetic_test_video(path: Path, num_frames: int = 30) -> None:
    """
    Generate a synthetic video test pattern with an animated rectangle.
    """
    width, height = 640, 480
    fps = 30.0
    fourcc = cv2.VideoWriter_fourcc(*"mp4v")
    out = cv2.VideoWriter(str(path.resolve()), fourcc, fps, (width, height))

    for i in range(num_frames):
        # Gray background
        frame = np.full((height, width, 3), 120, dtype=np.uint8)

        # Draw a moving high-contrast object
        x = 50 + (i * 5)
        y = 100 + (i * 2)
        cv2.rectangle(frame, (x, y), (x + 80, y + 160), (20, 20, 20), -1)
        # Add head circle
        cv2.circle(frame, (x + 40, y - 20), 20, (30, 30, 30), -1)

        out.write(frame)

    out.release()


def test_end_to_end_pipeline(tmp_path: Path, monkeypatch):
    # never touch the real MySQL or data/backups
    monkeypatch.setattr("rcis.pipeline.Storage.from_env", staticmethod(memory_storage))
    monkeypatch.setenv("RCIS_BACKUP_DIR", str(tmp_path / "backups"))
    video_path = tmp_path / "test_synthetic.mp4"
    output_video_path = tmp_path / "annotated_output.mp4"

    create_synthetic_test_video(video_path, num_frames=20)
    assert video_path.exists()

    config = AppConfig()
    config.camera.source_type = "file"
    config.camera.file.path = str(video_path)
    config.detection.device = "mps" if pytest.importorskip("torch").backends.mps.is_available() else "cpu"
    config.detection.confidence_threshold = 0.25
    config.security.alerts_dir = str(tmp_path / "alerts")  # the daily cleanup must not look at the real data/alerts

    pipeline = VideoAnalyticsPipeline(config=config)
    summary = pipeline.run(
        display=False,
        output_path=output_video_path,
        max_frames=20,
    )

    # Verify summary metrics
    assert "fps" in summary
    assert "inference_ms" in summary
    assert "tracking_ms" in summary
    assert "memory_rss_mb" in summary
    assert summary["total_frames"] == 20

    # Verify annotated video output
    assert output_video_path.exists()
    assert output_video_path.stat().st_size > 0


def _pipeline(tmp_path: Path, monkeypatch) -> VideoAnalyticsPipeline:
    monkeypatch.setattr("rcis.pipeline.Storage.from_env", staticmethod(memory_storage))
    monkeypatch.setenv("RCIS_BACKUP_DIR", str(tmp_path / "backups"))
    video_path = tmp_path / "v.mp4"
    create_synthetic_test_video(video_path, num_frames=12)
    config = AppConfig()
    config.camera.source_type = "file"
    config.camera.file.path = str(video_path)
    config.detection.device = "mps" if pytest.importorskip("torch").backends.mps.is_available() else "cpu"
    config.models.restaurant_path = str(tmp_path / "missing.pt")
    config.models.restaurant_every_n = 1
    config.analytics.frame_stride = 1
    config.security.alerts_dir = str(tmp_path / "alerts")
    config.analytics.zones_path = str(tmp_path / "no_zones.yaml")  # never this Mac's own configs/zones.yaml
    return VideoAnalyticsPipeline(config=config)


def test_pipeline_runs_without_restaurant_model(tmp_path: Path, monkeypatch):
    pipeline = _pipeline(tmp_path, monkeypatch)
    assert not pipeline.restaurant.available
    pipeline.run(max_frames=12)
    assert pipeline.analytics is not None and pipeline.analytics.tables == {}


def test_pipeline_feeds_detected_tables_to_analytics(tmp_path: Path, monkeypatch):
    import supervision as sv
    import numpy as np

    pipeline = _pipeline(tmp_path, monkeypatch)
    table = sv.Detections(xyxy=np.array([[100.0, 100.0, 300.0, 220.0]]), confidence=np.array([0.9]), class_id=np.array([1]))
    pipeline.restaurant.available = True
    pipeline.restaurant.detect = lambda frame: (sv.Detections.empty(), sv.Detections.empty(), table)
    pipeline.run(max_frames=12)
    assert list(pipeline.analytics.tables) == ["meja_1"]


def test_parking_street_funnel_keeps_people_out_of_the_gate_count(tmp_path: Path, monkeypatch):
    """P10: a pedestrian over the street line is a passer-by; only the motorbike crosses the parking gate."""
    import numpy as np
    import supervision as sv
    import yaml

    from rcis.camera import apply_location

    pipeline = _pipeline(tmp_path, monkeypatch)
    zones = tmp_path / "parkir.yaml"
    zones.write_text(yaml.safe_dump({"doors": [
        {"name": "jalan_depan", "start": [0.5, 0.0], "end": [0.5, 1.0]},     # vertical: people walking left -> right
        {"name": "gerbang", "start": [0.0, 0.5], "end": [1.0, 0.5]}]}))      # horizontal: motorbike driving down
    pipeline.config.analytics.zones_path = str(zones)
    pipeline.config.analytics.frame_stride = 1
    apply_location(pipeline.config.detection, "parkiran", passerby=True)
    pipeline.location, pipeline.live_only, pipeline.count_vehicles, pipeline.passerby_on = "parkiran", True, True, True
    monkeypatch.setattr(type(pipeline.detector), "names", property(lambda self: {0: "person", 3: "motorcycle"}))
    monkeypatch.setattr("rcis.cleaning.PoseWrists.keypoints", lambda self, frame, boxes, imgsz=640: [None] * len(boxes))
    step = iter(range(100))

    def detect(frame):
        i = next(step)
        x, y = 250 + 10 * i, 100 + 20 * i  # person walks right over x=320, motorbike drives down over y=240
        return sv.Detections(xyxy=np.array([[x, 300, x + 30, 400], [500, y, 560, y + 60]], dtype=float),
                             confidence=np.array([0.9, 0.9]), class_id=np.array([0, 3]))

    pipeline.detector.detect = detect
    monkeypatch.setattr("rcis.storage.Storage.close", lambda self: None)  # read the in-memory rows after run()
    pipeline.run(max_frames=12)
    db = pipeline.analytics.storage.conn
    assert db.execute("SELECT vehicle FROM vehicle_crossings").fetchall() == [("motor",)]
    assert ("orang",) in db.execute("SELECT kind FROM passersby").fetchall()
