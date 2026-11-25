"""
Unit tests for video source adapters.
"""

from pathlib import Path
import cv2
import numpy as np
import pytest

from rcis.config.settings import CameraConfig
from rcis.video.base import BaseVideoSource, FrameData
from rcis.video.factory import create_video_source
from rcis.video.file_source import FileVideoSource


def test_file_video_source_non_existent():
    source = FileVideoSource("non_existent_file.mp4")
    assert not source.open()
    assert not source.is_opened()
    assert source.read() is None


def test_file_video_source_with_dummy_video(tmp_path: Path):
    video_path = tmp_path / "dummy.mp4"

    # Create a small 5-frame video
    fourcc = cv2.VideoWriter_fourcc(*"mp4v")
    out = cv2.VideoWriter(str(video_path), fourcc, 10.0, (100, 100))
    for i in range(5):
        frame = np.full((100, 100, 3), i * 50, dtype=np.uint8)
        out.write(frame)
    out.release()

    # Read with FileVideoSource context manager
    with FileVideoSource(video_path) as src:
        assert src.is_opened()
        meta = src.metadata
        assert meta.width == 100
        assert meta.height == 100
        assert meta.fps == 10.0
        assert meta.total_frames == 5

        frames_read = []
        for frame_data in src.frames():
            assert isinstance(frame_data, FrameData)
            assert frame_data.frame.shape == (100, 100, 3)
            frames_read.append(frame_data.frame_index)

        assert len(frames_read) == 5
        assert frames_read == [0, 1, 2, 3, 4]

    assert not src.is_opened()


def test_video_source_factory(tmp_path: Path):
    cfg = CameraConfig(source_type="file")
    cfg.file.path = str(tmp_path / "test.mp4")
    source = create_video_source(cfg)
    assert isinstance(source, FileVideoSource)


def _clip(path, frames=5, fps=5.0):
    w = cv2.VideoWriter(str(path), cv2.VideoWriter_fourcc(*"mp4v"), fps, (64, 48))
    for i in range(frames):
        w.write(np.full((48, 64, 3), i * 20, dtype=np.uint8))
    w.release()


def test_dvr_clip_folder_plays_in_order_with_the_clock_from_the_file_names(tmp_path):
    """Event-mode DVR export: many short clips, the real time is in the name (ch16_YYYYMMDDhhmmss.mp4)."""
    from datetime import date, datetime

    from rcis.video.factory import create_video_source
    from rcis.config.settings import CameraConfig

    _clip(tmp_path / "ch16_20260711120500.mp4")
    _clip(tmp_path / "ch16_20260711120000.mp4")  # earlier clip, listed second: sorted by name
    (tmp_path / "ch16_20260711124526.txt").write_text("DVR log")  # export log next to the clips: ignored
    src = create_video_source(CameraConfig(source_type="file", file={"path": str(tmp_path)}))
    assert src.open()
    frames = list(src.frames())
    src.release()
    assert len(frames) == 10 and src.metadata.width == 64
    noon = datetime.combine(date.today(), datetime.strptime("12:00:00", "%H:%M:%S").time()).timestamp()
    assert abs(frames[0].wall_time - noon) < 1e-6           # today's date, the clip's time of day
    assert abs(frames[5].wall_time - (noon + 300)) < 1e-6   # second clip 5 minutes later: the gap is kept
    assert frames[5].timestamp_sec - frames[4].timestamp_sec < 1  # but playback does not wait 5 minutes


def test_label_frames_are_spread_over_clips_and_skip_the_same_empty_room(tmp_path):
    sys_path = str(Path(__file__).resolve().parents[2] / "scripts")
    import sys
    sys.path.insert(0, sys_path)
    from sample_frames import sample

    clips = tmp_path / "clips"
    clips.mkdir()
    for name, shade in (("ch16_20260711120000", 40), ("ch16_20260711130000", 40), ("ch16_20260711140000", 200)):
        w = cv2.VideoWriter(str(clips / f"{name}.mp4"), cv2.VideoWriter_fourcc(*"mp4v"), 5.0, (64, 48))
        for _ in range(9):
            w.write(np.full((48, 64, 3), shade, dtype=np.uint8))
        w.release()
    kept = sample(clips, tmp_path / "out", per_clip=2)
    assert [p.name.split("_f")[0] for p in kept] == ["ch16_20260711120000", "ch16_20260711140000"]  # 13:00 = same room
