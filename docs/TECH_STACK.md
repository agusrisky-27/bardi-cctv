# Technology Stack & License Evaluation

This document outlines the software stack selected for the **Restaurant CCTV Intelligence System (RCIS)**, detailing technical suitability, licenses, and Apple Silicon compatibility.

---

## 1. Core Stack Summary

| Component | Library / Tool | Version | License | Target Role in RCIS |
| :--- | :--- | :--- | :--- | :--- |
| **Runtime** | Python | 3.12.10 | PSF License | Core application runtime |
| **Compute Framework** | PyTorch (`torch`) | 2.15.0 | Modified BSD | Tensor operations & Apple Silicon MPS backend |
| **Vision Utilities** | OpenCV (`opencv-python`) | 5.0.0 | Apache 2.0 | Video I/O, image decoding, frame operations |
| **Object Detection** | Ultralytics YOLO (`ultralytics`) | 8.4.203 | AGPL-3.0 / Enterprise | Real-time person detection; restaurant model (table, plate_food, waiter) trained in Colab |
| **Model Runtime** | CoreML (`coremltools`) | 9.0 | BSD-3-Clause | Runs `yolo11s.mlpackage` on the Apple Neural Engine |
| **Object Tracking** | `ultralytics.trackers.byte_tracker.BYTETracker` | 8.4.203 | AGPL-3.0 / Enterprise | Temporary track ID association across frames |
| **Vision Utilities** | Roboflow Supervision | 0.31.5 | MIT License | `sv.Detections` data structure, annotators |
| **Database** | MariaDB (XAMPP) + `PyMySQL` | 10.4.28 / 1.1.1 | GPL-2.0 / MIT | Analytics rows, shared with the dashboard |
| **Dashboard** | Laravel on PHP (Homebrew) | 13.40 / 8.5 | MIT / PHP License | Multi-user web dashboard (admin, petugas) |
| **Video Server** | FastAPI | 0.162.0 | MIT License | Live video, heatmap and alert photo for the dashboard |
| **Config & Schema** | Pydantic & PyYAML | 2.14 / 6.0 | MIT License | Strict type validation, YAML configuration parsing |
| **Benchmarking** | `psutil` | 7.2.2 | BSD-3-Clause | Memory, CPU, and execution latency telemetry |
| **Testing** | `pytest` | 9.2.0 | MIT License | Automated unit and integration testing |

---

## 2. Component Evaluation & License Analysis

### A. Ultralytics YOLO (`yolo11n.pt` / `yolo11s.pt`)
- **License**: AGPL-3.0 (with commercial licensing available). Pretrained models are trained on the COCO dataset (Creative Commons Attribution 4.0 International).
- **Technical Justification**:
  - State-of-the-art inference efficiency on edge and desktop environments.
  - Native support for Apple Silicon MPS (Metal Performance Shaders) device targets.
  - Standard COCO class `0` corresponds to `person`, allowing zero-shot pretrained deployment for pedestrian monitoring without custom dataset annotation.
  - Lightweight model (`yolo11n.pt` ~5.4 MB, ~2.6M parameters) enables 60+ FPS on Apple M4 hardware.
- **Model in use**: `models/yolo11s.mlpackage` (CoreML export of `yolo11s.pt`). The `.pt` file stays as a fallback: delete the `.mlpackage` and the detector uses the `.pt` again.
- **Commercial use**: AGPL-3.0 covers both the detector and the tracker (section C). Selling this system needs an Ultralytics Enterprise license, or both parts replaced.
- **Architectural Boundary**: Detection is encapsulated behind an abstract `BaseDetector` protocol. If AGPL-3.0 licensing constraints necessitate an MIT/Apache alternative in commercial deployment, the engine can be swapped with ONNX Runtime, RT-DETR, or a CoreML model without rewriting upstream analytics.

### B. Roboflow Supervision (`supervision`)
- **License**: MIT License.
- **Technical Justification**:
  - Decouples raw model outputs from analytics structures (`sv.Detections`).
  - Not used for tracking: the tracker comes from Ultralytics (section C).
  - Clean modular annotators (`sv.BoxAnnotator`, `sv.LabelAnnotator`, `sv.TraceAnnotator`).

### C. ByteTrack Tracker
- **Implementation**: `ultralytics.trackers.byte_tracker.BYTETracker`, wrapped in `src/rcis/tracking/byte_tracker.py`.
- **License**: AGPL-3.0 (Ultralytics code). The original ByteTrack paper code is MIT, but that is not the code used here.
- **Technical Justification**:
  - High association accuracy by retaining both high-score and low-score detection candidates through two-stage association.
  - Does not require a heavy ReID appearance feature extractor (which would significantly degrade FPS on edge devices).
  - Kalman filter state handles brief camera occlusions and walking trajectories.

### D. OpenCV (`opencv-python`)
- **License**: Apache 2.0.
- **Technical Justification**:
  - Industry standard for cross-platform video capture (`cv2.VideoCapture`), RTSP network buffering, and video encoding (`cv2.VideoWriter`).
  - Supports hardware-accelerated video decoding on macOS when built with AVFoundation.

---

## 3. Hardware & Platform Compatibility (Apple Silicon M4)

- **Architecture**: Apple Silicon arm64 (MacBook Air M4, 16 GB Unified Memory).
- **Acceleration**:
  - Default: CoreML model on the Apple Neural Engine. Measured on this Mac with `yolo11s` at input size 960: GPU load 92% with the `.pt` on MPS, 16% with CoreML; the full pipeline ran at 26.9 FPS.
  - Fallback: the `.pt` model on Apple Metal (`torch.device("mps")`).
- **Thermal & Power Footprint**:
  - MacBook Air is fanless. Temperature during a full working day with the camera has not been measured yet.
