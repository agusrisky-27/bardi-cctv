"""Demo clips for the kitchen (CCTV 3) and parking (CCTV 4) in `bash scripts/uji.sh demo`, cut from real CCTV videos.

    python scripts/buat_klip_demo.py        (Windows: .venv\\Scripts\\python scripts\\buat_klip_demo.py)

The parts are saved as DVR-style clips `chNN_YYYYMMDDhhmmss.mp4`. ClipFolderSource uses today's date + the hh:mm:ss
from the name, so the Laporan shows a day: quiet and busy kitchen hours (D1 / D11 busiest hour), parking traffic at
07, 12 and 18 (P1 / P9) and one night clip at 22:30, after closing time (configs/detection.yaml open_hour/close_hour),
that triggers P7 "vehicle outside opening hours".
SIMULATED HOURS: the clock comes from the file names, not from the original recordings. The kitchen view changes
between quiet hours (uji_13, 1-2 people) and busy hours (uji_19, 6-7 people): no free video of one kitchen has both.
Existing clips are not overwritten.
"""

from pathlib import Path

import cv2
import numpy as np

ROOT = Path(__file__).resolve().parents[1]
V = ROOT / "data/videos"
QUIET, BUSY = V / "uji_13_dapur_restoran.mp4", V / "uji_19_dapur_vietnam.mp4"  # uji_19: YouTube mXDr9x9xDUw (32 s)
PARK = V / "uji_16_parkir_mobil_jepang.mp4"
# folder, channel, output size: clips of one CCTV keep one size
FOLDERS = {"dapur_demo": ("ch03", (1280, 720)), "parkir_demo": ("ch04", (854, 480))}
# (folder, clip time, [(source, from second, to second), ...] played in order, night look); the date in the name is not used.
# 12:00 is the only full busy hour (D11 busiest hour); 11, 13 and 18 are half busy, half quiet.
BUSY_HALF = [(BUSY, 0, 32), (QUIET, 0, 30)]
PLAN = [
    ("dapur_demo", "070000", [(QUIET, 0, 57)], False),
    ("dapur_demo", "090000", [(QUIET, 57, 114)], False),
    ("dapur_demo", "110000", BUSY_HALF, False),
    ("dapur_demo", "120000", [(BUSY, 0, 32), (BUSY, 0, 32)], False),
    ("dapur_demo", "130000", BUSY_HALF, False),
    ("dapur_demo", "150000", [(QUIET, 0, 62)], False),
    ("dapur_demo", "180000", BUSY_HALF, False),
    ("dapur_demo", "210000", [(QUIET, 52, 114)], False),
    ("parkir_demo", "070000", [(PARK, 0, 120)], False),
    ("parkir_demo", "120000", [(PARK, 240, 600)], False),
    ("parkir_demo", "180000", [(PARK, 720, 840)], False),
    ("parkir_demo", "223000", [(PARK, 960, 1050)], True),
]


def night(frame: np.ndarray, rng: np.random.Generator) -> np.ndarray:
    """Infrared night look: grey, darker, a little sensor noise."""
    g = cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY).astype(np.float32)
    g = 255 * (g / 255) ** 1.8 * 0.55 + rng.normal(0, 6, g.shape)
    return cv2.cvtColor(np.clip(g, 0, 255).astype(np.uint8), cv2.COLOR_GRAY2BGR)


def main() -> int:
    missing = sorted({str(src.relative_to(ROOT)) for _, _, parts, _ in PLAN for src, _, _ in parts if not src.exists()})
    if missing:
        print("Video sumber belum ada:", ", ".join(missing), "\nJalankan dulu: python scripts/ambil_data.py")
        return 1
    rng = np.random.default_rng(0)
    for folder, hhmmss, parts, dark in PLAN:
        channel, size = FOLDERS[folder]
        out = V / folder / f"{channel}_20261203{hhmmss}.mp4"
        if out.exists():
            print("Sudah ada:", f"{folder}/{out.name}")
            continue
        out.parent.mkdir(parents=True, exist_ok=True)
        wr = None
        for source, start, end in parts:
            src = cv2.VideoCapture(str(source))
            if wr is None:
                fps = src.get(cv2.CAP_PROP_FPS)
                wr = cv2.VideoWriter(str(out), cv2.VideoWriter_fourcc(*"avc1"), fps, size)
                if not wr.isOpened():  # OpenCV without H.264 (some Windows builds)
                    wr = cv2.VideoWriter(str(out), cv2.VideoWriter_fourcc(*"mp4v"), fps, size)
            src.set(cv2.CAP_PROP_POS_MSEC, start * 1000)
            while src.get(cv2.CAP_PROP_POS_MSEC) < end * 1000:
                ok, frame = src.read()
                if not ok:
                    break
                frame = cv2.resize(frame, size) if frame.shape[1::-1] != size else frame
                wr.write(night(frame, rng) if dark else frame)
        wr.release()
        print("Dibuat:", f"{folder}/{out.name}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
