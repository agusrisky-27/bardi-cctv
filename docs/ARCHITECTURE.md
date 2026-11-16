# Architecture Specification

## 1. Overview & Architectural Philosophy

The **Restaurant CCTV Intelligence System (RCIS)** transforms passive CCTV video feeds into structured operational analytics for a restaurant: people in/out per door, where guests sit, how long they stay, how long food takes, and group size per table. It is tested in an office room with the restaurant pipeline before going to a restaurant.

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
        VSA -->|"BGR frame"| DE["YOLO11s CoreML: person"]
        VSA -->|"every 3rd frame"| RD["restaurant_detector.pt: table, plate_food, waiter"]
        DE --> TE["ByteTrack (Ultralytics BYTETracker)"]
        TE -->|"track_id, box, footpoint"| OBJ["Tracked people"]
    end

    subgraph Analytics ["3. Analytics"]
        OBJ --> PC["Visits and named doors"]
        RD --> TB["Detected tables (refreshed every 5 min) + area grid"]
        OBJ --> TB
        TB --> LP["Table sessions: party size, food wait"]
        OBJ --> GE["Gender estimate (vote per track)"]
        OBJ --> AL["Alerts (face-blurred snapshot)"]
    end

    subgraph Storage ["4. Storage and presentation"]
        PC --> DB[("MySQL rcis (XAMPP)")]
        TB --> DB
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
- **`YOLODetector`**: Ultralytics YOLO11s, COCO class `0` (person).
- **`RestaurantDetector`** (`src/rcis/restaurant.py`): optional second model trained in Colab with classes `table`, `plate_food`, `waiter`. Missing file = tables, food wait and waiter detection off.
- Default model is `models/yolo11s.mlpackage` (CoreML, runs on the Apple Neural Engine). If that file is missing, the detector falls back to `models/yolo11s.pt`.

### 3.3 Tracking (`src/rcis/tracking/`)
- **`ByteTrackTracker`** wraps `ultralytics.trackers.byte_tracker.BYTETracker` (AGPL-3.0) and returns `sv.Detections` with a temporary `tracker_id`.
- The tracker sometimes gives one person a new ID. `analytics.relink_max_distance` treats a new ID that appears next to a just-lost one as the same person, so one visit is not counted twice.

### 3.4 Analytics (`src/rcis/analytics.py`, `gender.py`, `security.py`)
- **Visits**: one row per person from first seen to gone for `visit_timeout_seconds`. A person who leaves and comes back is a new visit.
- **Doors** (`configs/zones.yaml`, `doors:`): named lines; crossing one writes `line_crossings` with the door name. No doors = entry side from the image edge.
- **Tables**: table boxes from the restaurant model are clustered over a window (`table_refresh_seconds`, first list after 5 rounds); a box seen in ≥ `table_min_presence` of the rounds is a table. Tables keep their name by IoU; an occupied table is never dropped. Each table becomes a zone of kind `table` (box widened by `table_margin`), so the sitting, session, food and staff logic works on it unchanged.
- **Areas**: `area_name()` maps the table center to `area_grid` rows (belakang/tengah/depan) × columns (kiri/tengah/kanan).
- **Zones** (optional, hand-drawn): `restricted`, `staff` and other areas; time per zone.
- **Sitting / sessions**: feet inside a table zone and nearly still for `sitting_min_seconds` (30 s). A session ends after `table_merge_gap_seconds` (120 s) empty; `party_size` = most people seated at once (staff excluded).
- **Gender estimate**: optional classifier, majority vote per track, stored only as a label on the visit.
- **Alerts**: restricted zone and after-hours; the snapshot is saved with faces blurred and can be sent to Telegram.
- **Current config**: `area_grid: [1, 1]` for the office test, loitering alert off (`loiter_seconds: 0`), after-hours alert 08–17.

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
