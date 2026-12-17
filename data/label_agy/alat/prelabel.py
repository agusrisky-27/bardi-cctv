"""Label awal 5.700 frame (data/frames/<KAMERA>/images) dengan model restoran + model orang, plus ciri per frame
untuk memilih frame yang dilabel maksimal (pilih_maks.py). Hanya inferensi (boleh di Mac), tanpa training.

    PYTHONPATH=src .venv/bin/python data/label_agy/alat/prelabel.py [--sleep 0.05]

Hasil: data/label_agy/prelabel/<KAMERA>.jsonl (satu baris per frame, lanjut otomatis bila terputus) dan
<KAMERA>_jempol.npy (gambar mini 32x18 abu-abu, untuk mencari frame kembar).
Kotak skala asli 1920x1080: [kelas, conf, x1, y1, x2, y2]; kelas restoran 0 waiter / 1 table / 2 plate_food, "person".
"""
import argparse
import json
import re
import subprocess
import sys
import time
from pathlib import Path

import cv2
import numpy as np

ROOT = Path(__file__).resolve().parents[3]
sys.path.insert(0, str(ROOT / "src"))
FRAMES = ROOT / "data/frames"
OUT = ROOT / "data/label_agy/prelabel"
CAMS = sorted(p.parent.name for p in FRAMES.glob("*_*_ch*/images"))
UNSURE = (0.20, 0.50)  # kotak di rentang ini = model ragu


def touches(a, b) -> bool:
    """Kaki/badan orang menyentuh kotak meja (sedikit diperlebar)."""
    pad = 0.15 * (b[3] - b[1])
    return a[0] < b[2] and a[2] > b[0] and a[3] > b[1] - pad and a[3] < b[3] + 2 * pad


def features(rest, people):
    tables = [b[2:] for b in rest if b[0] == 1 and b[1] >= 0.35]
    plates = [b for b in rest if b[0] == 2]
    guests = [p for p in people if p[1] >= 0.35 and any(touches(p[2:], t) for t in tables)]
    return {"n_orang": sum(p[1] >= 0.35 for p in people), "orang_meja": len(guests),
            "meja": len(tables), "piring": sum(b[1] >= 0.35 for b in plates),
            "pelayan": sum(b[0] == 0 and b[1] >= 0.35 for b in rest),
            "ragu": sum(UNSURE[0] <= b[1] < UNSURE[1] for b in rest)}


def hot() -> bool:
    out = subprocess.run(["pmset", "-g", "therm"], capture_output=True, text=True).stdout
    m = re.search(r"CPU_Speed_Limit\s*=\s*(\d+)", out)
    return bool(m) and int(m.group(1)) < 100


def main() -> None:
    ap = argparse.ArgumentParser()
    ap.add_argument("--sleep", type=float, default=0.05)
    args = ap.parse_args()
    from rcis.config.settings import AppConfig
    from rcis.detection.yolo_detector import YOLODetector
    from rcis.restaurant import RestaurantDetector
    cfg = AppConfig.load(detection_config_path=ROOT / "configs/detection.yaml")
    cfg.models.restaurant_conf = cfg.models.food_conf = cfg.models.waiter_conf = 0.15  # semua kandidat, saring belakangan
    person = YOLODetector(cfg.detection)
    rest = RestaurantDetector(cfg.models, person.device, 960)
    OUT.mkdir(parents=True, exist_ok=True)
    for cam in CAMS:
        out = OUT / f"{cam}.jsonl"
        done = {json.loads(l)["f"] for l in out.read_text().splitlines()} if out.exists() else set()
        thumbs = dict(np.load(OUT / f"{cam}_jempol.npy", allow_pickle=True).item()) if (OUT / f"{cam}_jempol.npy").exists() else {}
        imgs = sorted((FRAMES / cam / "images").glob("*.jpg"))
        with out.open("a") as fh:
            for i, img in enumerate(imgs):
                if img.stem in done:
                    continue
                fr = cv2.imread(str(img))
                food, waiter, table = rest.detect(fr)
                boxes = [[k, round(float(c), 3), *map(int, b)] for k, det in ((0, waiter), (1, table), (2, food))
                         for b, c in zip(det.xyxy, det.confidence)]
                p = person.detect(fr)
                people = [["person", round(float(c), 3), *map(int, b)] for b, c in zip(p.xyxy, p.confidence)]
                thumbs[img.stem] = cv2.resize(cv2.cvtColor(fr, cv2.COLOR_BGR2GRAY), (32, 18), interpolation=cv2.INTER_AREA)
                fh.write(json.dumps({"f": img.stem, "kotak": boxes, "orang": people, **features(boxes, people)}) + "\n")
                if i % 50 == 0:
                    fh.flush()
                    np.save(OUT / f"{cam}_jempol.npy", thumbs, allow_pickle=True)
                    print(cam, i, len(imgs), flush=True)
                    while hot():  # Mac tanpa kipas: tunggu dingin
                        print("panas, istirahat 60 dtk", flush=True)
                        time.sleep(60)
                time.sleep(args.sleep)
        np.save(OUT / f"{cam}_jempol.npy", thumbs, allow_pickle=True)
    print("SELESAI", flush=True)


if __name__ == "__main__":
    main()
