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


class _HalfRateCap:
    """Baba Bistro DVR HEVC (A5 12 Jul): the file says 30 FPS but only every 2nd frame exists, 15 per second.
    OpenCV reads 226 of 451 'frames' of a 15 s clip; the real time of each frame is in CAP_PROP_POS_MSEC."""
    def __init__(self, n=10):
        self.n, self.i = n, 0
    def isOpened(self):
        return True
    def read(self):
        if self.i >= self.n:
            return False, None
        self.i += 1
        return True, np.zeros((4, 4, 3), np.uint8)
    def get(self, prop):
        return (self.i - 1) * 1000 / 15 if prop == cv2.CAP_PROP_POS_MSEC else 0
    def release(self):
        pass


def test_video_time_comes_from_the_file_not_from_a_wrong_fps(tmp_path):
    """User 2026-11-28: the demo played twice too fast. Frame time = the file's own timestamp."""
    src = FileVideoSource(tmp_path / "x.mp4")
    src._cap, src._cached_metadata = _HalfRateCap(), None
    from rcis.video.base import VideoMetadata
    src._cached_metadata = VideoMetadata(width=4, height=4, fps=30.0, total_frames=20, source_uri="x")
    frames = [src.read() for _ in range(10)]
    assert abs(frames[9].timestamp_sec - 9 / 15) < 1e-6   # 0.6 s, not 9 / 30 = 0.3 s
    assert abs(src.played_seconds - 10 / 15) < 1e-6       # clip length for the next clip of a DVR folder


def test_video_source_factory(tmp_path: Path):
    cfg = CameraConfig(source_type="file")
    cfg.file.path = str(tmp_path / "test.mp4")
    source = create_video_source(cfg)
    assert isinstance(source, FileVideoSource)


def _clip(path, frames=5, fps=5.0):
    w = cv2.VideoWriter(str(path), cv2.VideoWriter_fourcc(*"mp4v"), fps, (64, 48))
    for i in range(frames):
        w.write(np.full((48, 64, 3), (i * 20) % 250, dtype=np.uint8))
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
    assert frames[5].notice == "Lompat ke 12:05 (tidak ada rekaman)"


def test_short_gaps_between_dvr_clips_play_in_real_time_long_ones_are_skipped_with_a_notice(tmp_path):
    """Demo like a real camera (user 2026-11-28): a gap <= 1 min between clips is waited through (the playback
    clock keeps running), a longer one is cut and the first seconds of the next clip say where it jumped to."""
    from rcis.video.file_source import ClipFolderSource

    _clip(tmp_path / "ch05_20260712120000.mp4", frames=5, fps=5.0)   # 12:00:00, 1 s long
    _clip(tmp_path / "ch05_20260712120031.mp4", frames=5, fps=5.0)   # 30 s after the first one ended
    _clip(tmp_path / "ch05_20260712121500.mp4", frames=20, fps=5.0)  # 12:15:00, 14 min later
    src = ClipFolderSource(tmp_path)
    assert src.open()
    frames = list(src.frames())
    src.release()
    assert abs(frames[5].timestamp_sec - frames[4].timestamp_sec - 30.2) < 1e-6  # waited the real 30 s
    assert frames[10].timestamp_sec - frames[9].timestamp_sec < 1                # 14 min skipped
    assert frames[4].notice is None and frames[5].notice is None
    assert frames[10].notice == "Lompat ke 12:15 (tidak ada rekaman)"
    assert frames[24].notice == "Lompat ke 12:15 (tidak ada rekaman)"            # shown ~3 s
    assert frames[29].notice is None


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


def _sample_fn():
    import sys
    sys.path.insert(0, str(Path(__file__).resolve().parents[2] / "scripts"))
    from sample_frames import sample
    return sample


def _shaded_clip(path, shades, fps=5.0, special=None):
    w = cv2.VideoWriter(str(path), cv2.VideoWriter_fourcc(*"mp4v"), fps, (64, 48))
    for i, s in enumerate(shades):
        img = np.full((48, 64, 3), s, dtype=np.uint8)
        if special and i in special:
            img = special[i]
        w.write(img)
    w.release()


def test_every_n_seconds_gives_long_clips_more_frames(tmp_path):
    """Maximal sampling (Risky 15 Des): a frame every N seconds of every clip, not a fixed count per clip."""
    clips = tmp_path / "clips"
    clips.mkdir()
    _shaded_clip(clips / "ch05_20260706170000.mp4", [i * 5 for i in range(50)])  # 10 s
    _shaded_clip(clips / "ch05_20260706171000.mp4", [i * 5 for i in range(10)])  # 2 s
    kept = _sample_fn()(clips, tmp_path / "out", every=2.0)
    assert [p.name.split("_f")[0] for p in kept] == ["ch05_20260706170000"] * 5 + ["ch05_20260706171000"]


def test_the_sharpest_of_the_nearby_frames_is_kept(tmp_path):
    """A walking guest is a smear in one frame and sharp half a second later: keep the sharp one."""
    clips = tmp_path / "clips"
    clips.mkdir()
    checker = np.kron((np.indices((6, 8)).sum(axis=0) % 2) * 255, np.ones((8, 8))).astype(np.uint8)
    sharp = np.dstack([checker] * 3)
    _shaded_clip(clips / "ch05_20260706170000.mp4", [120] * 10, special={7: sharp})
    kept = _sample_fn()(clips, tmp_path / "out", every=2.0)
    assert [p.name for p in kept] == ["ch05_20260706170000_f00007.jpg"]


def test_one_camera_out_of_a_folder_that_mixes_cameras(tmp_path):
    clips = tmp_path / "clips"
    clips.mkdir()
    _shaded_clip(clips / "ch05_20260720160000.mp4", [i * 5 for i in range(10)])
    _shaded_clip(clips / "ch16_20260720160000.mp4", [i * 5 for i in range(10)])
    kept = _sample_fn()(clips, tmp_path / "out", every=2.0, channel="ch16")
    assert [p.name.split("_f")[0] for p in kept] == ["ch16_20260720160000"]
