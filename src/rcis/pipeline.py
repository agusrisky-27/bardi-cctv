"""
End-to-end pipeline coordinator for RCIS.
"""

from __future__ import annotations

import logging
import os
from pathlib import Path
import time
from typing import TYPE_CHECKING, Callable, Optional
import cv2
import numpy as np
import supervision as sv

from rcis.analytics import RestaurantAnalytics, load_zones
from rcis.camera import drop_bicycles, vehicle_counts
from rcis.config.settings import AppConfig, camera_rotation
from rcis.detection.yolo_detector import YOLODetector
from rcis.gender import GenderVoter
from rcis.kitchen import Kitchen
from rcis.parking import Parking
from rcis.passerby import STREET_PREFIX, Passerby
from rcis.restaurant import RestaurantDetector
from rcis.cleaning import CleaningWatch, PoseWrists, Window
from rcis.security import Security, blur_people, purge_snapshots
from rcis.storage import Storage
from rcis.tracking.byte_tracker import ByteTrackTracker
from rcis.utils.profiler import PipelineProfiler
from rcis.video.rtsp_source import RTSPSource
from rcis.utils.visualizer import PipelineVisualizer
from rcis.video.base import BaseVideoSource, FrameData
from rcis.video.factory import create_video_source

LIVE_MAX_WIDTH = 1280  # live video JPEG width: lighter for phones on Wi-Fi; analytics use the full frame

if TYPE_CHECKING:
    from rcis.web import LiveState

logger = logging.getLogger("rcis.pipeline")


PAUSE_SECONDS = 2.0  # a gap this long between two frames = the process was paused (uji.sh demo pauses unseen CCTVs)


def pause_gap(last: float, now: float) -> float:
    """Seconds to shift a --realtime video clock after a pause, so it resumes instead of racing to catch up."""
    return now - last if now - last > PAUSE_SECONDS else 0.0


def take_signal(path: Path) -> bool:
    """A request file written by the dashboard (e.g. "Kenali ulang meja"): True once, then the file is gone."""
    try:
        path.unlink()
        return True
    except FileNotFoundError:
        return False


class VideoAnalyticsPipeline:
    """
    Coordinates ingestion, detection, tracking, visualization, and profiling.
    """

    def __init__(
        self,
        config: Optional[AppConfig] = None,
        video_source: Optional[BaseVideoSource] = None,
        detector: Optional[YOLODetector] = None,
        tracker: Optional[ByteTrackTracker] = None,
        analytics: Optional[RestaurantAnalytics] = None,
        live: Optional["LiveState"] = None,
        camera: int = 1,
        live_only: bool = False,
        count_vehicles: bool = False,
        location: Optional[str] = None,
        cleaning: Optional[list] = None,
        passerby: bool = False,
    ) -> None:
        self.config = config or AppConfig()
        self.camera = camera  # CCTV number: its dashboard tab / live_status row
        self.live_only = live_only  # kitchen / parking CCTV: write live counts only (rcis.camera)
        self.count_vehicles = count_vehicles  # parking CCTV: vehicles per type for the dashboard
        self._vehicles: dict = {}
        self.location = location  # "dapur" / "parkiran": their own counters (rcis.kitchen / rcis.parking)
        self.kitchen: Optional[Kitchen] = None
        self.parking: Optional[Parking] = None
        self.passerby_on = passerby  # P10: street funnel on the parking CCTV (rcis.passerby)
        self.passerby: Optional[Passerby] = None
        self.cleaning_windows = cleaning or []  # R15 windows from the dashboard
        self.cleaning: Optional[CleaningWatch] = None
        self.video_source = video_source or create_video_source(self.config.camera)
        self.detector = detector or YOLODetector(self.config.detection)
        self.tracker = tracker or ByteTrackTracker(self.config.tracking)
        self.profiler = PipelineProfiler()
        self.visualizer = PipelineVisualizer(
            config=self.config.visualization,
            device_name=self.detector.device,
        )
        self.analytics = analytics
        # Optional Colab-trained models: each is disabled (with a warning) if its weights are missing
        self.restaurant = RestaurantDetector(self.config.models, self.detector.device, self.config.detection.input_size)
        self.gender = GenderVoter(self.config.models, self.detector.device)
        self.age = GenderVoter(self.config.models, self.detector.device, prefix="age")
        self.staff = GenderVoter(self.config.models, self.detector.device, prefix="staff")
        self._processed = 0
        self._rotate_180 = camera_rotation() == 180
        self.security: Optional[Security] = None  # created with analytics (needs the DB)
        self._last_backup = time.time()
        self._last_live = 0.0
        self._last_purge = 0.0  # 0 = the first frame triggers the retention cleanup
        self.backup_dir = os.environ.get("RCIS_BACKUP_DIR") or "data/backups"
        self.live = live  # web dashboard state (latest JPEG + counters), None = no web
        self._t0 = time.time()  # wall clock at start; frame timestamps are offsets from it
        # written by the dashboard button "Kenali ulang meja" (DashboardController::recalibrate)
        self._recal_file = Path(os.environ.get("RCIS_RUN_DIR") or "data/run") / f"kenali_meja_cctv{camera}"
        self._last_signal = 0.0

    def _clock(self, frame_data: FrameData) -> float:
        """Wall time of a frame: from the DVR clip name (ClipFolderSource), else engine start + video time."""
        return frame_data.wall_time if frame_data.wall_time is not None else self._t0 + frame_data.timestamp_sec

    def _backup(self) -> None:
        """Copy the DB to the (cloud-synced) backup folder; never let a backup error stop analytics."""
        self._last_backup = time.time()
        if self.analytics is None or self.analytics.storage is None:
            return
        try:
            path = self.analytics.storage.backup(self.backup_dir)
            logger.info("DB backup: %s", path or "dilewati (database demo)")
        except Exception as e:  # e.g. synced folder missing / disk full
            logger.warning("DB backup to %s failed: %s", self.backup_dir, e)

    def _purge_old(self) -> None:
        """Delete data past its retention limit (README.md, Prinsip privasi); never let a cleanup error stop analytics."""
        self._last_purge = time.time()
        cfg = self.config.analytics
        try:
            if self.analytics is not None and self.analytics.storage is not None:
                self.analytics.storage.purge_old(cfg.retention_event_days, cfg.retention_visit_days)
            removed = purge_snapshots(self.config.security.alerts_dir, cfg.retention_event_days)
            logger.info("Retensi: event > %d hari dan kunjungan > %d hari dihapus (0 = tidak dihapus); %d foto alert lama dihapus.",
                        cfg.retention_event_days, cfg.retention_visit_days, removed)
        except Exception as e:
            logger.warning("Retention cleanup failed: %s", e)

    def _build_analytics(self) -> Optional[RestaurantAnalytics]:
        """Create zone analytics once the frame size is known (after the source opens)."""
        cfg = self.config.analytics
        meta = self.video_source.metadata
        if meta.width <= 0 or meta.height <= 0:
            logger.warning("Unknown frame size; analytics disabled.")
            return None
        zones_path = Path(cfg.zones_path)
        if zones_path.exists():
            zones, doors = load_zones(zones_path, meta.width, meta.height)
        else:  # no example zones: they belong to another room and only confuse
            zones, doors = [], []
            logger.warning("%s not found: running without zones / doors. Draw them with scripts/draw_zones.py",
                           cfg.zones_path)
        storage = Storage.from_env()
        storage.camera_id, storage.live_only = self.camera, self.live_only
        if self.location == "dapur":
            self.kitchen = Kitchen(cfg, storage)
        elif self.location == "parkiran":  # gate lines count vehicles here, not people at a door
            streets = [d for d in doors if d[0].lower().startswith(STREET_PREFIX)]
            self.parking = Parking(cfg, [z for z in zones if z.kind == "slot"], [d for d in doors if d not in streets],
                                   self.detector.names, storage, (meta.width, meta.height))
            if self.passerby_on:
                if not streets:
                    logger.warning("P10 aktif tapi belum ada garis jalan: gambar pintu bernama 'jalan' di %s", cfg.zones_path)
                pose = PoseWrists(self.config.models.pose_path, self.detector.device)
                self.passerby = Passerby(cfg, streets, self.detector.names, storage,
                                         pose=lambda frame, boxes: pose.keypoints(frame, boxes, imgsz=960))
            doors = []
        logger.info("Analytics: %d zones, doors: %s, DB: MySQL %s/%s", len(zones), [n for n, _ in doors] or "-",
                    os.environ.get("RCIS_MYSQL_HOST") or "127.0.0.1", os.environ.get("RCIS_MYSQL_DATABASE") or "rcis")
        analytics = RestaurantAnalytics(cfg, (meta.width, meta.height), zones, doors, storage)
        analytics.gender_lookup = self.gender.pop
        analytics.age_lookup = self.age.pop
        analytics.gender_now, analytics.age_now = self.gender.current, self.age.current  # per table session (#10)
        if self.staff.available:
            analytics.staff_votes, analytics.staff_forget = self.staff.share, self.staff.pop
            analytics.staff_recent, analytics.staff_merge = self.staff.recent_share, self.staff.merge
        self.security = Security(self.config.security, analytics.storage)
        if self.cleaning_windows:
            sender = self.security.send_later if self.security.sender else None  # never stall the video on Telegram
            self.cleaning = CleaningWatch([Window.parse(w) for w in self.cleaning_windows], storage, sender,
                                          self.config.security.alerts_dir,
                                          PoseWrists(self.config.models.pose_path, self.detector.device))
            logger.info("Cek bersih meja (R15): %s", ", ".join(f"{w['name']} {w['start']}-{w['end']}" for w in self.cleaning_windows))
        return analytics

    def _live_row(self) -> dict:
        """Counters for live_status: people/tables, plus kitchen or parking numbers in counts_json."""
        live = self.analytics.live_summary()
        live["fps"] = self.profiler.get_summary().get("fps")
        counts: dict = {}
        if self.count_vehicles:
            counts.update(self._vehicles)
        if self.parking is not None:
            counts.update(self.parking.live())
            live["count_in"], live["count_out"] = self.parking.count_in, self.parking.count_out
        if self.kitchen is not None:
            counts.update(self.kitchen.live())
        if counts or self.count_vehicles:
            live["counts"] = counts
        return live

    def process_frame(
        self,
        frame_data: FrameData,
    ) -> tuple[np.ndarray, sv.Detections]:
        """
        Execute detection, tracking, and annotation on a single frame while profiling latencies.
        """
        frame = cv2.rotate(frame_data.frame, cv2.ROTATE_180) if self._rotate_180 else frame_data.frame

        # 1. Detection
        t_det_start = time.perf_counter()
        raw_detections = self.detector.detect(frame)
        if self.count_vehicles:  # parking: motorised vehicles only
            raw_detections = drop_bicycles(raw_detections, self.detector.names)
        det_ms = (time.perf_counter() - t_det_start) * 1000.0

        # 2. Tracking
        t_track_start = time.perf_counter()
        tracked_detections = self.tracker.update(raw_detections)
        if self.count_vehicles:
            self._vehicles = vehicle_counts(tracked_detections.class_id, self.detector.names)
        track_ms = (time.perf_counter() - t_track_start) * 1000.0

        # 2b. Optional restaurant detector (tables/food/waiters) and gender voting
        food = waiters = tables = None
        if self.restaurant.available and self._processed % self.config.models.restaurant_every_n == 0:
            food, waiters, tables = self.restaurant.detect(frame)
            regions = self.analytics.food_regions(self.config.models.table_crop_max) if self.analytics else []
            if regions:  # far tables: plates too small at full frame
                extra = self.restaurant.detect_food_in(frame, regions)
                if len(extra):
                    food = sv.Detections.merge([food, extra]).with_nms(threshold=0.5, class_agnostic=True)
        self._processed += 1
        self.gender.update(frame, tracked_detections)
        self.age.update(frame, tracked_detections)
        self.staff.update(frame, tracked_detections, skip_crowded=True)

        # 3. Visualization
        t_vis_start = time.perf_counter()
        sec = self.config.security
        annotated_frame = self.visualizer.annotate(  # security.live_blur: live video, display and --save show no faces
            frame=blur_people(frame, tracked_detections, self.detector.names, sec.head_blur_fraction) if sec.live_blur else frame,
            detections=tracked_detections,
            profiler=self.profiler,
            frame_idx=frame_data.frame_index,
        )
        if self.analytics is not None:
            t_now = self._clock(frame_data)
            alerts = []
            if self.kitchen is not None:  # people only; staff are not guests
                alerts = self.kitchen.update(t_now, len(tracked_detections),
                                             self.security is None or not self.security._after_hours(t_now))
                food = waiters = tables = None
            if self.passerby is not None:
                self.passerby.update(frame, tracked_detections, t_now)
            if self.parking is not None:  # slots, gates, full: vehicles only (P10 also tracks people)
                alerts = self.parking.update(tracked_detections[tracked_detections.class_id != self.passerby.person]
                                             if self.passerby is not None and len(tracked_detections) else tracked_detections, t_now,
                                             self.security is None or not self.security._after_hours(t_now))
            self.analytics.update(tracked_detections, t_now, food=food, waiters=waiters, tables=tables)
            if self.cleaning is not None:
                self.cleaning.update(frame, tracked_detections, self.analytics.table_boxes(), t_now)
            if self.security is not None:
                if self.parking is None:  # parked cars at night are not "people after hours"
                    self.security.check(frame, tracked_detections, self.analytics, t_now)
                for kind, text in alerts:
                    self.security.alert(kind, None, t_now, frame, tracked_detections.xyxy, text, 0,
                                        blur_all=self.parking is not None)
            self.analytics.draw(annotated_frame, tracked_detections, roles=self.kitchen is None and self.parking is None)
        if frame_data.notice:  # demo: a DVR gap was cut, say so instead of silently jumping in time
            (tw, th), _ = cv2.getTextSize(frame_data.notice, cv2.FONT_HERSHEY_SIMPLEX, 1.1, 2)
            x = max(0, (annotated_frame.shape[1] - tw) // 2)
            cv2.rectangle(annotated_frame, (x - 14, 20), (x + tw + 14, 40 + th), (30, 30, 30), -1)
            cv2.putText(annotated_frame, frame_data.notice, (x, 30 + th), cv2.FONT_HERSHEY_SIMPLEX, 1.1, (255, 255, 255), 2)
        vis_ms = (time.perf_counter() - t_vis_start) * 1000.0

        self.profiler.record_stage(
            inference_ms=det_ms,
            tracking_ms=track_ms,
            render_ms=vis_ms,
        )

        return annotated_frame, tracked_detections

    def run(
        self,
        display: bool = False,
        output_path: Optional[str | Path] = None,
        max_frames: Optional[int] = None,
        frame_callback: Optional[Callable[[FrameData, sv.Detections], None]] = None,
        realtime: bool = False,
    ) -> dict:
        """
        Run the analytics pipeline over the video source.
        """
        logger.info("Starting RCIS video analytics pipeline...")

        if not self.video_source.open():
            logger.error("Failed to open video source.")
            return {}
        if self.analytics is None:
            self.analytics = self._build_analytics()
        # RTSP already hands over only the newest frame (stale ones are dropped), so skipping more halves the FPS
        stride = 1 if isinstance(self.video_source, RTSPSource) else self.config.analytics.frame_stride
        max_fps = self.config.analytics.max_fps
        # camera, or a --realtime video standing in for one: same frame cap, same heat
        live_cap = 1 / max_fps if max_fps and (realtime or isinstance(self.video_source, RTSPSource)) else 0.0
        last_proc = 0.0
        play_start = last_seen = time.monotonic()
        last_t = self._t0

        writer: Optional[cv2.VideoWriter] = None
        if output_path:
            out_p = Path(output_path)
            out_p.parent.mkdir(parents=True, exist_ok=True)
            meta = self.video_source.metadata
            fourcc = cv2.VideoWriter_fourcc(*"mp4v")
            fps = (meta.fps if meta.fps > 0 else 25.0) / stride
            writer = cv2.VideoWriter(str(out_p.resolve()), fourcc, fps, (meta.width, meta.height))
            logger.info("Writing annotated output video to: %s", out_p)

        frames_processed = 0
        window_name = "Restaurant CCTV Intelligence System (RCIS)"

        try:
            for frame_data in self.video_source.frames():
                if max_frames and frames_processed >= max_frames:
                    logger.info("Reached maximum requested frames: %d", max_frames)
                    break
                if frame_data.frame_index % stride:
                    continue  # --stride: skip frames to keep 5-10 FPS on the Mac
                if realtime:  # video file shown like a live camera: never run ahead of the clip's own clock
                    play_start += pause_gap(last_seen, time.monotonic())  # demo: paused (SIGSTOP) = resume, no catch-up
                    ahead = frame_data.timestamp_sec - (time.monotonic() - play_start)
                    if ahead > 0:
                        time.sleep(ahead)  # incl. a real DVR gap up to 1 min (ClipFolderSource)
                    last_seen = time.monotonic()  # after the sleep: our own wait is not a pause to undo
                now = time.monotonic()
                if live_cap and now - last_proc < live_cap:
                    continue  # max_fps: less heat on the fanless Mac, analytics need only ~10 FPS
                last_proc = now
                last_t = self._clock(frame_data)
                if now - self._last_signal >= 1.0:  # a stat once a second, not per frame
                    self._last_signal = now
                    if take_signal(self._recal_file) and self.analytics is not None:
                        zp = Path(self.config.analytics.zones_path)
                        if zp.exists():
                            zones, doors = load_zones(zp, frame_data.frame.shape[1], frame_data.frame.shape[0])
                            self.analytics.zones, self.analytics.doors = list(zones), list(doors)
                        self.analytics.recalibrate()
                        logger.info("Kenali ulang meja: meja dibangun ulang dari beberapa detik berikutnya.")

                annotated_frame, tracked_detections = self.process_frame(frame_data)

                if writer is not None:
                    writer.write(annotated_frame)

                if self.live is not None and self.live.watched():  # nobody watching = no JPEG work
                    view = annotated_frame
                    if view.shape[1] > LIVE_MAX_WIDTH:
                        view = cv2.resize(view, (LIVE_MAX_WIDTH, round(view.shape[0] * LIVE_MAX_WIDTH / view.shape[1])),
                                          interpolation=cv2.INTER_AREA)
                    ok, jpeg = cv2.imencode(".jpg", view, [cv2.IMWRITE_JPEG_QUALITY, 75])
                    if ok:
                        stats = self.analytics.live_summary() if self.analytics else {}
                        stats["fps"] = self.profiler.get_summary().get("fps", 0.0)
                        self.live.set(jpeg.tobytes(), stats)

                if display:
                    cv2.imshow(window_name, annotated_frame)
                    key = cv2.waitKey(1) & 0xFF
                    if key in (ord("q"), 27):  # 'q' or ESC
                        logger.info("Pipeline stopped by user keypress.")
                        break

                if self.analytics is not None and self.analytics.storage is not None \
                        and time.time() - self._last_live >= self.config.analytics.live_update_seconds:
                    self._last_live = time.time()
                    self.analytics.storage.set_live(self._live_row())  # dashboard "Saat ini"; stale = engine off

                if self.camera == 1:  # one engine per site does backup/retention, not every CCTV into the same file
                    every = self.config.analytics.backup_every_hours * 3600
                    if every and time.time() - self._last_backup >= every:
                        self._backup()
                    if time.time() - self._last_purge >= 86400:  # at start, then once a day
                        self._purge_old()

                if frame_callback is not None:
                    frame_callback(frame_data, tracked_detections)

                frames_processed += 1
                if frames_processed % 30 == 0:
                    summary = self.profiler.get_summary()
                    logger.info(
                        "Frame %d | FPS: %.1f | Inf: %.1f ms | Track: %.1f ms | RAM: %.1f MB",
                        frames_processed,
                        summary["fps"],
                        summary["inference_ms"],
                        summary["tracking_ms"],
                        summary["memory_rss_mb"],
                    )

        except KeyboardInterrupt:  # Ctrl+C is the normal way to stop: save data, no traceback
            logger.info("Dihentikan (Ctrl+C). Menyimpan data...")
        finally:
            if self.analytics is not None:
                self.analytics.finalize(last_t)
                if self.passerby is not None:
                    self.passerby.finalize(last_t)
                if self.analytics.storage is not None:
                    if self.camera == 1:  # backup once per site; every CCTV sends its own waiting rows
                        self._backup()
                    self.analytics.storage.close()
            self.video_source.release()
            if writer is not None:
                writer.release()
            if display:
                cv2.destroyAllWindows()

        final_summary = self.profiler.get_summary()
        logger.info(
            "Pipeline completed. Processed %d frames. Avg FPS: %.1f, Avg Inf: %.1f ms, RAM: %.1f MB",
            frames_processed,
            final_summary.get("fps", 0.0),
            final_summary.get("inference_ms", 0.0),
            final_summary.get("memory_rss_mb", 0.0),
        )
        return final_summary
