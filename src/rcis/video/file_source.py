"""
Video file source adapter for processing recorded video files (.mp4, .avi, .mkv).
"""

from __future__ import annotations

from datetime import date, datetime
import logging
import os
import re
from pathlib import Path
from typing import Optional
import cv2
import numpy as np

from rcis.video.base import BaseVideoSource, FrameData, VideoMetadata

logger = logging.getLogger("rcis.video.file")


class FileVideoSource(BaseVideoSource):
    """
    Adapter for reading stored video files.
    """

    def __init__(
        self,
        file_path: str | Path,
        loop: bool = False,
        start_frame: int = 0,
    ) -> None:
        self.file_path = Path(file_path)
        self.loop = loop
        self._loop_offset_sec = 0.0  # keeps timestamps increasing across loops
        self.start_frame = max(0, start_frame)
        self._cap: Optional[cv2.VideoCapture] = None
        self._current_frame_index = 0
        self._cached_metadata: Optional[VideoMetadata] = None
        self._last_t: Optional[float] = None  # file time of the last frame read in this pass
        self._reads = 0  # frames read in this pass

    def open(self) -> bool:
        if not self.file_path.exists():
            logger.error("Video file not found: %s", self.file_path.resolve())
            return False

        self._cap = cv2.VideoCapture(str(self.file_path.resolve()))
        if not self._cap.isOpened():
            logger.error("Failed to open video file: %s", self.file_path)
            return False

        width = int(self._cap.get(cv2.CAP_PROP_FRAME_WIDTH))
        height = int(self._cap.get(cv2.CAP_PROP_FRAME_HEIGHT))
        fps = float(self._cap.get(cv2.CAP_PROP_FPS))
        if fps <= 0:
            fps = 25.0  # Fallback standard CCTV framerate
        total_frames = int(self._cap.get(cv2.CAP_PROP_FRAME_COUNT))

        self._cached_metadata = VideoMetadata(
            width=width,
            height=height,
            fps=fps,
            total_frames=total_frames,
            source_uri=str(self.file_path),
        )

        if self.start_frame > 0:
            self._cap.set(cv2.CAP_PROP_POS_FRAMES, self.start_frame)
            self._current_frame_index = self.start_frame
        else:
            self._current_frame_index = 0

        logger.info(
            "Opened video file: %s (%dx%d, %.1f FPS, %d frames)",
            self.file_path.name,
            width,
            height,
            fps,
            total_frames,
        )
        return True

    def read(self) -> Optional[FrameData]:
        if self._cap is None or not self._cap.isOpened():
            return None

        success, frame = self._cap.read()
        if not success or frame is None:
            if self.loop:
                logger.info("Looping video source: %s", self.file_path.name)
                self._loop_offset_sec += self.played_seconds
                self._cap.set(cv2.CAP_PROP_POS_FRAMES, 0)
                self._current_frame_index, self._last_t, self._reads = 0, None, 0
                success, frame = self._cap.read()
                if not success or frame is None:
                    return None
            else:
                logger.info("Reached end of video stream: %s", self.file_path.name)
                return None

        fps = self.metadata.fps if self._cached_metadata else 25.0
        # The file's own frame time: Baba Bistro DVR HEVC says 30 FPS but holds 15 frames per second, so
        # index / fps played the demo twice too fast (user 2026-11-28). No timestamp in the file = index / fps.
        msec = self._cap.get(cv2.CAP_PROP_POS_MSEC)
        t = msec / 1000 if msec > 0 or self._reads == 0 else self._reads / fps
        self._last_t, self._reads = t, self._reads + 1
        timestamp_sec = self._loop_offset_sec + t

        frame_data = FrameData(
            frame_index=self._current_frame_index,
            timestamp_sec=timestamp_sec,
            frame=frame,
            is_valid=True,
        )
        self._current_frame_index += 1
        return frame_data

    @property
    def played_seconds(self) -> float:
        """Length of what was read in this pass: last frame time + one average frame gap."""
        if not self._reads:
            return 0.0
        if self._reads == 1:
            return 1 / (self.metadata.fps or 25.0)
        return self._last_t * self._reads / (self._reads - 1)

    def release(self) -> None:
        if self._cap is not None:
            self._cap.release()
            self._cap = None
            logger.info("Closed video file source: %s", self.file_path.name)

    def is_opened(self) -> bool:
        return self._cap is not None and self._cap.isOpened()

    @property
    def metadata(self) -> VideoMetadata:
        if self._cached_metadata is None:
            return VideoMetadata(
                width=0,
                height=0,
                fps=0.0,
                total_frames=0,
                source_uri=str(self.file_path),
            )
        return self._cached_metadata


DVR_NAME = re.compile(r"ch\d+_(\d{14})")  # Hikvision export: ch16_20260711165154.mp4 = 11-07-2026 16:51:54


GAP_WAIT_SECONDS = 60.0  # demo: a gap between clips up to this long is waited through like a real camera
NOTICE_SECONDS = 3.0  # how long "Lompat ke HH:MM" stays on the video after a longer gap was cut


class ClipFolderSource(BaseVideoSource):
    """A folder of event-mode DVR clips (recorded only while something moves), played in name order.

    wall_time = today's date + the clip's time of day from its name + frame / fps, so the gaps between clips stay
    real for the analytics (a guest sitting still for 4 unrecorded minutes is still the same table session) and
    the dashboard's "Hari ini" shows the day. timestamp_sec (the --realtime playback clock) waits through gaps up to
    GAP_WAIT_SECONDS like a real camera; longer gaps are cut and FrameData.notice says where it jumped to (user
    2026-11-28: the demo felt sped up). The metadata date of these files is wrong (DVR clock reset): only the name counts.
    """

    def __init__(self, folder: str | Path) -> None:
        self.folder = Path(folder)
        self.clips = sorted(p for p in self.folder.glob("*.mp4") if DVR_NAME.search(p.name))
        self._i = -1
        self._file: Optional[FileVideoSource] = None
        self._start = 0.0  # wall clock of the current clip's first frame
        self._played = 0.0  # seconds of video before the current clip
        self._index = 0
        self._meta: Optional[VideoMetadata] = None
        self._notice: Optional[str] = None  # shown at the start of a clip that follows a cut gap

    def _next_clip(self) -> bool:
        prev_end = None
        if self._file is not None:
            length = self._file.played_seconds
            self._played += length
            prev_end = self._start + length
            self._file.release()
        while self._i + 1 < len(self.clips):
            self._i += 1
            clip = self.clips[self._i]
            self._file = FileVideoSource(clip)
            if self._file.open():
                t = datetime.strptime(DVR_NAME.search(clip.name).group(1), "%Y%m%d%H%M%S").time()
                self._start = datetime.combine(date.today(), t).timestamp()
                gap = self._start - prev_end if prev_end is not None else 0.0
                self._notice = f"Lompat ke {t:%H:%M} (tidak ada rekaman)" if gap > GAP_WAIT_SECONDS else None
                if 0 < gap <= GAP_WAIT_SECONDS:
                    self._played += gap  # --realtime waits as long as nothing was recorded
                return True
        self._file = None
        return False

    def open(self) -> bool:
        if not self.clips:
            logger.error("Tidak ada klip DVR (chNN_YYYYMMDDhhmmss.mp4) di %s", self.folder)
            return False
        if not self._next_clip():
            return False
        self._meta = self._file.metadata
        logger.info("Folder klip DVR: %d klip, %s s.d. %s", len(self.clips), self.clips[0].name, self.clips[-1].name)
        return True

    def read(self) -> Optional[FrameData]:
        while self._file is not None:
            fd = self._file.read()
            if fd is not None:
                out = FrameData(frame_index=self._index, timestamp_sec=self._played + fd.timestamp_sec, frame=fd.frame,
                                wall_time=self._start + fd.timestamp_sec,
                                notice=self._notice if fd.timestamp_sec < NOTICE_SECONDS else None)
                self._index += 1
                return out
            self._next_clip()
        return None

    def release(self) -> None:
        if self._file is not None:
            self._file.release()
            self._file = None

    def is_opened(self) -> bool:
        return self._file is not None

    @property
    def metadata(self) -> VideoMetadata:
        return self._meta or VideoMetadata(width=0, height=0, fps=0.0, total_frames=0, source_uri=str(self.folder))
