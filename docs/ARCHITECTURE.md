# Architecture Specification

## 1. Overview & Architectural Philosophy

The **Restaurant CCTV Intelligence System (RCIS)** transforms passive CCTV video feeds into structured operational analytics. The first deployment is one office room (people count, time in the room, laptop use, left/right side of the table, gender estimate); the restaurant case comes later.

### Core Architectural Principles:
1. **Separation of Concerns**: Video acquisition, object detection, state tracking, and business analytics are strictly decoupled behind abstract interfaces.
2. **Stateless Detection vs Stateful Tracking**: Object detectors remain pure stateless inference routines. Trajectory maintenance and temporal continuity reside solely within the tracker module.
3. **Decoupled Analytics & Visualization**: Business logic (people counts, dwell duration, zone occupancy) operates purely on tracking coordinates and geometry. Rendering bounding boxes and heatmaps is an optional presentation layer.
4. **Privacy-Preserving by Design**: No facial recognition, biometric identity profiles, or permanent person identifiers are ever constructed or persisted. See `PRIVACY.md`.

---

## 2. Pipeline Flow Diagram

```mermaid
flowchart TD
    subgraph Ingestion ["1. Video ingestion"]
        V1["Video file"] --> VSA["Video source"]
        V2["Webcam"] --> VSA
        V3["RTSP camera (BARDI)"] --> VSA
    end

    subgraph Perception ["2. Perception"]
        VSA -->|"BGR frame"| DE["YOLO11s CoreML: person + laptop"]
        DE --> TE["ByteTrack (Ultralytics BYTETracker)"]
        TE -->|"track_id, box, footpoint"| OBJ["Tracked people"]
    end

    subgraph Analytics ["3. Analytics"]
        OBJ --> PC["Visits and door line"]
        OBJ --> ZA["Zones: left / right side, dwell time"]
        OBJ --> LP["Laptop use"]
        OBJ --> GE["Gender estimate (vote per track)"]
        OBJ --> AL["Alerts (face-blurred snapshot)"]
    end

    subgraph Storage ["4. Storage and presentation"]
        PC --> DB[("MySQL rcis (XAMPP)")]
        ZA --> DB
        LP --> DB
        GE --> DB
        AL --> DB
        DB --> LV["Laravel dashboard (admin / petugas)"]
        OBJ --> WEB["Python --web: live video, heatmap, alert photo"]
        WEB --> LV
        DB --> BK["mysqldump backup, hourly"]
    end
```

---

## 3. Component Breakdown

### 3.1 Video Source (`src/rcis/video/`)
- **`BaseVideoSource`**: abstract `open()`, `read()`, `release()` and metadata.
- **`FileVideoSource`**, **`WebcamSource`**, **`RTSPSource`** (reconnects when the stream drops).

### 3.2 Detection (`src/rcis/detection/`)
- **`YOLODetector`**: Ultralytics YOLO11s, COCO class `0` (person) and `63` (laptop) in one model call.
- Default model is `models/yolo11s.mlpackage` (CoreML, runs on the Apple Neural Engine). If that file is missing, the detector falls back to `models/yolo11s.pt`.
- Laptops use their own lower threshold (`analytics.laptop_min_confidence`); people keep `detection.confidence_threshold`.

### 3.3 Tracking (`src/rcis/tracking/`)
- **`ByteTrackTracker`** wraps `ultralytics.trackers.byte_tracker.BYTETracker` (AGPL-3.0) and returns `sv.Detections` with a temporary `tracker_id`.
- The tracker sometimes gives one person a new ID. `analytics.relink_max_distance` treats a new ID that appears next to a just-lost one as the same person, so one visit is not counted twice.

### 3.4 Analytics (`src/rcis/analytics.py`, `gender.py`, `security.py`)
- **Visits**: one row per person from first seen to gone for `visit_timeout_seconds`. A person who leaves and comes back is a new visit.
- **Zones** (`configs/zones.yaml`): point-in-polygon on the footpoint, time per zone (office: `sisi_kiri`, `sisi_kanan`).
- **Laptop use**: a laptop inside the person's expanded box for at least `laptop_min_seconds`.
- **Gender estimate**: optional classifier, majority vote per track, stored only as a label on the visit.
- **Alerts**: restricted zone and after-hours; the snapshot is saved with faces blurred and can be sent to Telegram.
- **Office mode** (current config): no sitting status, loitering alert off (`loiter_seconds: 0`), no restaurant models.

### 3.5 Storage (`src/rcis/storage.py`)
- Python writes rows straight to the MySQL database `rcis` (XAMPP), the same database the dashboard reads. The tables come from `dashboard/database/rcis.sql`.
- If MySQL drops out, rows wait in memory (up to 50,000) and are sent when it is back. Rows still waiting when the program stops are lost.
- `mysqldump` of the analytics tables every hour and at shutdown (`RCIS_BACKUP_DIR`), 14 daily files kept.
- Retention: rows and alert photos older than `retention_event_days` / `retention_visit_days` are deleted at start and once a day.
- No images, crops, embeddings or identities are stored in the database.

### 3.6 Presentation
- **Laravel dashboard (`dashboard/`)**: login with roles `admin` (also manages accounts) and `petugas`, statistics per range, CSV export. Reads MySQL only.
- **Python video server (`src/rcis/web/`, flag `--web`, port 8000)**: only `/video` (MJPEG), `/heatmap.png` and `/alert-snapshot`. The dashboard embeds them with a signed link valid for one hour. Frames are encoded only while someone is watching.
- **Auto-start**: `scripts/autostart.sh` installs two macOS launchd jobs (engine and dashboard).
