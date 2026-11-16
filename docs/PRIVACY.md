# Privacy & Data Protection Guidelines

The **Restaurant CCTV Intelligence System (RCIS)** processes video streams that depict individuals in public and semi-public spaces. Privacy is not a secondary consideration—it is baked into the system architecture from the foundational design.

---

## 1. Core Architectural Privacy Mandates

1. **No Facial Recognition**:
   - The system strictly detects human bodies (`person` class).
   - No face detection, facial landmark extraction, or face embedding algorithms are permitted in the pipeline.
2. **Limited Demographic Inference**:
   - The only demographic output is a **gender estimate** (male / female / unknown) from the whole body crop, used for aggregate statistics. It is a guess, not a fact about the person, and it is never linked to an identity.
   - **Group type** (alone / two / 3–4 / 5+) is only the number of people seated at one table at the same time. The system never guesses age, family ties, couples or friendships.
   - The system does not classify age, race, ethnicity, emotion, or physical appearance. The crop used for the estimate stays in memory and is never saved.
3. **No Permanent Identity Tracking**:
   - Tracking IDs (e.g., `track_id: 14`) are strictly temporary, session-scoped integers assigned by the Kalman filter.
   - When a person exits the field of view and the tracker's buffer expires, the ID is retired. Tracking IDs are never linked to customer names, loyalty accounts, or phone numbers.
4. **Local / On-Premise Processing**:
   - All computer vision inference and database storage occur on the local host machine.
   - Video frames, crops, or raw imagery are never uploaded to third-party cloud services or external APIs.
5. **No Default Video Archiving**:
   - Raw video streams are processed in memory and discarded frame-by-frame.
   - Only structured, anonymous analytics events (e.g., "zone_occupancy: 4 persons at 12:30") are persisted to the database.
   - The live video on the dashboard is a stream, not a recording.
   - Exception: a security alert saves one snapshot with **faces blurred** to `data/alerts/`.

---

## 2. Data Minimization & Retention Policy

| Data Category | Processed In Memory | Stored to Disk | Retention Period |
| :--- | :--- | :--- | :--- |
| **Raw Video Frames** | Yes (Transient buffer) | No (Discarded immediately) | 0 seconds (real-time only) |
| **Track Coordinates (x, y)** | Yes (In-flight trajectory) | No | Duration of the track |
| **Zone and Door Events, Table Sessions (area, party size, food wait), Alerts** | Yes | Yes (MySQL `rcis`) | 30 days (`analytics.retention_event_days`) |
| **Alert Snapshots (faces blurred)** | Yes | Yes (`data/alerts/*.jpg`) | 30 days (same setting) |
| **Visits (time in, time out, gender estimate)** | Yes | Yes (MySQL `rcis`) | 365 days (`analytics.retention_visit_days`) |
| **Database Backups (`.sql`)** | No | Yes (`RCIS_BACKUP_DIR`) | 14 daily files |
| **Camera Access Credentials** | In memory | In `.env` only (never logged) | N/A |

The limits are enforced by code: when the analytics engine starts and once a day after that, rows and alert snapshots older than the limit are deleted. A value of `0` in `configs/detection.yaml` keeps that group forever. Deleted rows can still be inside a backup file for up to 14 days.

---

## 3. Operational Notice & Regulatory Compliance

- **Notice Requirement**: Venues deploying RCIS should post clear signage at venue entrances informing patrons that CCTV analytics are in use for occupancy management and safety.
- **Access Control**: The dashboard requires a login (roles `admin` and `petugas`); only an admin manages accounts. The live video needs a signed link from the dashboard or the engine password. The dashboard runs over plain HTTP, so it is for the internal office network only.
