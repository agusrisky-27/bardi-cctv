#!/usr/bin/env python3
"""
Frames for labelling (Roboflow, private project) from a folder of DVR clips (ch16_YYYYMMDDhhmmss.mp4).

    python scripts/sample_frames.py data/videos/bababistro/Floor_belakang_A16_11 --per-clip 2 [--prelabel]
    python scripts/sample_frames.py FOLDER --every 30 --prelabel     # one frame per 30 s of every clip

- Spreads frames over all clips (= over the whole day), so busy and quiet hours are both in.
- Skips a frame that looks almost the same as the last one kept (empty room, nobody moved).
- --prelabel: YOLO boxes from models/restaurant_detector.pt (table / plate_food / waiter) as a starting point,
  so labelling is correcting, not drawing from zero. Upload the whole output folder to Roboflow (YOLO format).
Output: data/frames/<folder name>/images/*.jpg (+ labels/*.txt + data.yaml). data/frames is gitignored:
the faces in these frames must never reach git or a public dataset.
"""

from __future__ import annotations

import argparse
from pathlib import Path
import sys

import cv2
import numpy as np

SAME_SCENE = 6.0  # mean grey difference (0-255) below this = same picture as the last kept frame


def sharpness(frame: np.ndarray) -> float:
    return float(cv2.Laplacian(cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY), cv2.CV_64F).var())


def sample(folder: Path, out: Path, per_clip: int = 2, every: float | None = None, channel: str = "ch*") -> list[Path]:
    """per_clip frames spread over each clip, or (every=N) one frame per N seconds of every clip.
    Each spot tries 3 frames 0.5 s apart and keeps the sharpest (a walking guest is a smear in one of them)."""
    clips = sorted(folder.glob(f"{channel}_*.mp4"))  # one camera of a folder that mixes ch05_/ch14_/ch16_
    (out / "images").mkdir(parents=True, exist_ok=True)
    kept: list[Path] = []
    last = None
    for clip in clips:
        cap = cv2.VideoCapture(str(clip))
        n = int(cap.get(cv2.CAP_PROP_FRAME_COUNT))
        fps = cap.get(cv2.CAP_PROP_FPS) or 15.0
        if every:
            spots = [int(fps * every * (k + 0.5)) for k in range(int(n / (fps * every) + 0.5))]
        else:
            spots = [int(n * (k + 1) / (per_clip + 1)) for k in range(per_clip)]  # never the corrupt first frames
        for spot in spots:
            best = None
            for idx in (spot, spot + int(fps * 0.5), spot + int(fps)):
                if idx >= n:
                    break
                cap.set(cv2.CAP_PROP_POS_FRAMES, idx)
                ok, frame = cap.read()
                if ok and (best is None or sharpness(frame) > best[0]):
                    best = (sharpness(frame), idx, frame)
            if best is None:
                continue
            _, idx, frame = best
            small = cv2.cvtColor(cv2.resize(frame, (160, 90)), cv2.COLOR_BGR2GRAY).astype(np.float32)
            if last is not None and float(np.abs(small - last).mean()) < SAME_SCENE:
                continue
            last = small
            path = out / "images" / f"{clip.stem}_f{idx:05d}.jpg"
            cv2.imwrite(str(path), frame, [cv2.IMWRITE_JPEG_QUALITY, 92])
            kept.append(path)
        cap.release()
    return kept


def prelabel(images: list[Path], out: Path, model_path: str = "models/restaurant_detector.pt") -> None:
    from ultralytics import YOLO

    model = YOLO(model_path)
    names = [model.names[i] for i in sorted(model.names)]
    (out / "labels").mkdir(exist_ok=True)
    for img in images:
        r = model.predict(str(img), imgsz=960, conf=0.25, verbose=False)[0]
        lines = [f"{int(c)} " + " ".join(f"{v:.5f}" for v in box) for c, box in zip(r.boxes.cls.tolist(), r.boxes.xywhn.tolist())]
        (out / "labels" / f"{img.stem}.txt").write_text("\n".join(lines) + ("\n" if lines else ""))
    (out / "data.yaml").write_text(f"names: {names}\nnc: {len(names)}\ntrain: images\nval: images\n")


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__.split("\n\n")[0])
    ap.add_argument("folder", type=Path)
    ap.add_argument("--per-clip", type=int, default=2)
    ap.add_argument("--channel", default="ch*", help="only this camera, e.g. ch05 (folder holding several cameras)")
    ap.add_argument("--every", type=float, default=None, help="one frame per N seconds of every clip (overrides --per-clip)")
    ap.add_argument("--out", type=Path, default=None, help="default: data/frames/<folder name>")
    ap.add_argument("--prelabel", action="store_true")
    args = ap.parse_args()
    out = args.out or Path("data/frames") / args.folder.name
    images = sample(args.folder, out, args.per_clip, args.every, args.channel)
    print(f"{len(images)} frame -> {out / 'images'}")
    if args.prelabel and images:
        prelabel(images, out)
        print(f"label awal (YOLO) -> {out / 'labels'}; upload folder {out} ke Roboflow (project private)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
