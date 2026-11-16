# Development Roadmap

This roadmap documents the phased engineering progression of the **Restaurant CCTV Intelligence System (RCIS)**.

---

## Roadmap Phases & Acceptance Criteria

### Phase 0: Discovery, Environment & Architecture (Done)
- [x] Workspace inspection and environment verification on Apple Silicon M4.
- [x] Python 3.12, PyTorch 2.15, OpenCV 5.0, Ultralytics 8.4, and Supervision 0.31 validation.
- [x] Official license and dependency assessment (AGPL vs MIT, privacy boundaries).
- [x] Project architecture and documentation suite (`ARCHITECTURE.md`, `ROADMAP.md`, `TECH_STACK.md`, `PRIVACY.md`, `DECISIONS.md`).
- **Acceptance Criteria**: All baseline docs committed; runtime environment verified with active Apple Silicon MPS acceleration.

### Phase 1: Video Ingestion & Camera Discovery (Done)
- [x] Abstract `BaseVideoSource` interface with context manager support.
- [x] `FileVideoSource` with frame seeking, metadata extraction, and clean EOF handling.
- [x] `WebcamSource` with camera index resolution.
- [x] `RTSPSource` adapter stub with reconnect logic and URL safety.
- [x] `scripts/inspect_camera.py` for hardware probing and camera discovery.
- **Acceptance Criteria**: Seamless frame reading from test video files and webcams without AI dependencies; stable FPS reporting.

### Phase 2: Person Detection Engine (Done)
- [x] Abstract `BaseDetector` interface.
- [x] Ultralytics YOLO detector (`yolo11n.pt` / `yolo11s.pt`) filtering strictly for class `0` (`person`).
- [x] Configurable confidence threshold, IOU threshold, and compute device (`mps`, `cpu`).
- [x] Output standardized to `supervision.Detections`.
- **Acceptance Criteria**: Model detects humans on sample video frames, measures inference latency, and exposes configurable thresholds.

### Phase 3: Temporal Tracking & Trajectory (Done)
- [x] Abstract `BaseTracker` interface.
- [x] ByteTrack integration via `ultralytics.trackers.byte_tracker.BYTETracker`.
- [x] Footpoint anchor calculation (bottom-center of bounding box).
- [x] Trajectory history buffer and visual trail rendering.
- [x] Temporary tracking ID lifecycle management.
- **Acceptance Criteria**: Objects retain consistent integer IDs across frames; occlusion recovery verified on sample videos; FPS & memory profiled.

### Phase 4: People Counting & Visits (Code done, camera test pending)
- [x] Door line crossing (in / out) and one visit row per person.
- [x] Relink of tracker IDs, so one person is not counted as several visits.
- [x] Statistics per hour and per day on the dashboard.
- [ ] Compare with a manual count on the office camera (`CHECKLIST_SENIN.md` section F).
- **Acceptance Criteria**: Comparison between manual counting ground truth and automated counts.

### Phase 5: Zones, Gender & Heatmap (Code done, camera test pending)
- [x] Named door lines and optional zones in `configs/zones.yaml`, drawn with `scripts/draw_zones.py`.
- [x] Gender estimate as an aggregate statistic.
- [x] Spatial heatmap.
- [x] Office features (laptop use, left/right side of the table) removed on 2026-11-16 for the restaurant case.
- [ ] Draw the doors on the mounted camera and check gender results.
- **Acceptance Criteria**: Door counts close to a manual count.

### Phase 6: Dashboard (Done)
- [x] Python writes straight to MySQL `rcis` (XAMPP), with an in-memory queue while MySQL is down.
- [x] Laravel dashboard with roles `admin` and `petugas`, ranges today / yesterday / 7 days / 30 days, CSV export.
- [x] Python `--web` serves only the live video, heatmap and alert photo, embedded with a signed link.
- Replaced the earlier plan (FastAPI + SQLite + React).

### Phase 7: Restaurant Case (Code done 2026-11-16, model training and camera test pending)
- [x] Tables detected by the restaurant model (no drawing), refreshed every 5 minutes, area grid.
- [x] Table sessions with party size (alone / two / 3–4 / 5+) and food wait time.
- [x] One-page restaurant dashboard and CSV.
- [ ] Train `colab/train_restaurant_detector.ipynb` (`table`, `plate_food`, `waiter`).
- [ ] Test in the office room with temporary data, then in a restaurant.
- [ ] POS/KDS timestamp ingestion interface for order correlation.
- **Acceptance Criteria**: Explicit boundary between visual estimates and verified POS order events.

### Phase 8: Security & Operations Alerts (Code done, camera test pending)
- [x] Restricted zone and after-hours alerts with a face-blurred snapshot.
- [x] Telegram notification.
- [x] Loitering alert (off in office mode: `loiter_seconds: 0`).
- [ ] Maximum occupancy threshold alert.
- **Acceptance Criteria**: Objective threshold-based event triggers without subjective behavior profiling.

### Phase 9: Production Hardening
- [x] RTSP reconnect when the stream drops.
- [x] Hourly `mysqldump` backup, 14 daily files kept.
- [x] Automatic retention purge (30 days events, 365 days visits).
- [x] macOS launchd auto-start (`scripts/autostart.sh`) with log rotation.
- [x] Dashboard in production mode (no debug error pages).
- [ ] HTTPS for the dashboard.
- [ ] Multi-camera orchestration.
- [ ] Ultralytics Enterprise license (or replacing detector and tracker) before any commercial use.
