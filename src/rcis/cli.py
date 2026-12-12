"""
Command Line Interface (CLI) entry point for RCIS.
"""

from __future__ import annotations

import argparse
import logging
from pathlib import Path
import os
import signal
import sys

from rcis.camera import after_hours_people, apply_features, apply_location, location_max_fps, rtsp_env, video_port, zones_file
from rcis.config.settings import AppConfig, load_dotenv
from rcis.pipeline import VideoAnalyticsPipeline
from rcis.storage import Storage

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
    datefmt="%Y-%m-%d %H:%M:%S",
)
logger = logging.getLogger("rcis.cli")


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description="Restaurant CCTV Intelligence System (RCIS) - CLI Runner",
    )
    # Source options
    source_group = parser.add_mutually_exclusive_group()
    source_group.add_argument(
        "--video",
        type=str,
        help="Path to an input video file (.mp4, .avi, etc.)",
    )
    source_group.add_argument(
        "--webcam",
        type=int,
        help="Device index of local webcam (e.g. 0, 1)",
    )
    source_group.add_argument(
        "--rtsp",
        type=str,
        nargs="?",
        const="",
        help="RTSP network stream URL (no value = RCIS_RTSP_URL from .env)",
    )

    # Configuration overrides
    parser.add_argument(
        "--camera-config",
        type=str,
        default="configs/camera.example.yaml",
        help="Path to camera configuration YAML",
    )
    parser.add_argument(
        "--detection-config",
        type=str,
        default="configs/detection.yaml",
        help="Path to detection/tracking configuration YAML",
    )
    parser.add_argument(
        "--device",
        type=str,
        choices=["mps", "cpu", "cuda"],
        help="Override compute target device (mps, cpu, cuda)",
    )
    parser.add_argument(
        "--conf",
        type=float,
        help="Confidence threshold for person detection [0.0 - 1.0]",
    )
    parser.add_argument(
        "--output",
        type=str,
        help="Path to export annotated video (.mp4)",
    )
    parser.add_argument(
        "--display",
        action="store_true",
        help="Display live annotated GUI window (requires graphical desktop)",
    )
    parser.add_argument(
        "--max-frames",
        type=int,
        help="Stop processing after reaching this number of frames",
    )
    parser.add_argument(
        "--realtime",
        action="store_true",
        help="--video: play at the file's own speed, like a live camera (demo without CCTV)",
    )
    parser.add_argument(
        "--stride",
        type=int,
        help="Process every Nth frame (overrides analytics.frame_stride)",
    )
    parser.add_argument(
        "--zones",
        type=str,
        help="Path to zones YAML (overrides analytics.zones_path)",
    )
    parser.add_argument(
        "--staff-model",
        type=str,
        help="Path to staff classifier model per restaurant/camera (overrides models.staff_path)",
    )
    parser.add_argument(
        "--staff-imgsz",
        type=int,
        help="Input size for --staff-model (e.g. 224 for Social Monkey black-shirt logo)",
    )
    parser.add_argument(
        "--staff-vote-on",
        type=float,
        help="Staff classifier promotion threshold for this camera (e.g. 0.55 for far black-shirt uniforms)",
    )
    parser.add_argument(
        "--staff-marker",
        type=str,
        help="Staff vest/apron colour for this camera: hijau/kuning/oranye/pink/merah/biru or H1,S1,V1,H2,S2,V2 (no training)",
    )
    parser.add_argument(
        "--staff-marker-share",
        type=float,
        help="Share of the torso in --staff-marker colour that counts as a staff vote (default 0.15)",
    )
    parser.add_argument(
        "--staff-marker-weight",
        type=float,
        help="Real uniform colour (seragam_gelap/seragam_navy): log-odds added to the staff model when seen (unset = vest wins)",
    )
    parser.add_argument(
        "--web",
        action="store_true",
        help="Serve live video and alert photos for the Laravel dashboard at http://127.0.0.1:PORT",
    )
    parser.add_argument("--port", type=int, help="Video server port (with --web); default 8000 + camera - 1, as the dashboard expects")
    parser.add_argument(
        "--camera",
        type=int,
        default=1,
        help="CCTV number (dashboard tab): its location and ticked features come from the dashboard; "
             "--rtsp without a URL reads RCIS_RTSP_URL (1) or RCIS_RTSP_URL_N",
    )
    parser.add_argument(
        "--loop",
        action="store_true",
        help="Loop video file continuously",
    )

    return parser.parse_args()


def main() -> int:
    # kill / launchd stop / uji.sh cleanup send SIGTERM: stop like Ctrl+C so open sessions and queued rows are saved
    signal.signal(signal.SIGTERM, signal.default_int_handler)
    load_dotenv()
    args = parse_args()

    # Load configuration
    config = AppConfig.load(
        camera_config_path=args.camera_config,
        detection_config_path=args.detection_config,
    )

    # Apply CLI argument overrides
    if args.video:
        config.camera.source_type = "file"
        config.camera.file.path = args.video
        if Path(args.video).is_dir():  # DVR event clips: a seated guest can go unrecorded for minutes (README Baba Bistro)
            config.analytics.table_merge_gap_seconds = max(config.analytics.table_merge_gap_seconds, 300)
    elif args.webcam is not None:
        config.camera.source_type = "webcam"
        config.camera.webcam.device_index = args.webcam
    elif args.rtsp is not None:
        config.camera.source_type = "rtsp"
        config.camera.rtsp.url = args.rtsp or os.environ.get(rtsp_env(args.camera), "")

    if args.stride:
        config.analytics.frame_stride = args.stride
    if args.zones:
        config.analytics.zones_path = args.zones
    elif args.camera > 1:  # each CCTV sees another room: its own doors / slots / pass counter
        config.analytics.zones_path = zones_file(args.camera)
    if args.staff_model:
        config.models.staff_path = args.staff_model
    if args.staff_imgsz:
        config.models.staff_input_size = args.staff_imgsz
    if args.staff_marker:
        config.models.staff_marker = args.staff_marker
    if args.staff_marker_share:
        config.models.staff_marker_share = args.staff_marker_share
    if args.staff_marker_weight:
        config.models.staff_marker_weight = args.staff_marker_weight
    if args.staff_vote_on is not None:
        config.analytics.staff_vote_on = args.staff_vote_on
        config.analytics.staff_vote_hold = min(config.analytics.staff_vote_hold, round(max(0.35, args.staff_vote_on - 0.15), 2))

    if args.loop:
        config.camera.file.loop = True

    if args.device:
        config.detection.device = args.device

    if args.conf is not None:
        config.detection.confidence_threshold = args.conf

    if args.camera < 1:
        raise SystemExit("--camera harus 1 atau lebih")
    # Location + ticked features of this CCTV (saved in the dashboard). Also fails fast when MySQL is off.
    db = Storage.from_env()
    settings = db.camera_settings(args.camera)
    cleaning = db.cleaning_windows(args.camera) if settings and "R15" in settings[1] else []
    db.close()
    location, features = settings or (None, None)
    off = apply_features(config.models, features)
    config.security.after_hours_people = after_hours_people(location, features)
    passerby = location == "parkiran" and "P10" in (features or ())
    config.analytics.max_fps = location_max_fps(location, config.analytics.max_fps, passerby)
    if apply_location(config.detection, location, config.models, passerby=passerby):
        logger.info("CCTV %d parkiran: mendeteksi kendaraan (%s, kelas %s)", args.camera,
                    config.detection.model_path, config.detection.target_classes)
    if location is None:
        logger.warning("CCTV %d belum diatur di dashboard: semua fitur aktif.", args.camera)
    else:
        logger.info("CCTV %d · %s · fitur %s%s", args.camera, location, sorted(features) or "-",
                    f" · dimatikan: {', '.join(off)}" if off else "")

    live = None
    if args.web:
        from rcis.web import LiveState, create_app, start_server, web_password

        live = LiveState()
        password = web_password()
        app = create_app(live, password, config.security.alerts_dir)
        start_server(app, args.port or video_port(args.camera), password)

    # Instantiate and run pipeline
    pipeline = VideoAnalyticsPipeline(config=config, live=live, camera=args.camera,
                                      live_only=location not in (None, "ruang_makan"),
                                      count_vehicles=location == "parkiran", location=location, cleaning=cleaning,
                                      passerby=passerby)
    summary = pipeline.run(
        display=args.display,
        output_path=args.output,
        max_frames=args.max_frames,
        realtime=args.realtime,
    )

    print("\n" + "=" * 50)
    print("           RCIS RUN SUMMARY")
    print("=" * 50)
    for k, v in summary.items():
        print(f"  {k:20s}: {v}")
    print("=" * 50 + "\n")

    return 0


if __name__ == "__main__":
    sys.exit(main())
