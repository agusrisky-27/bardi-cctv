"""Unggah frame hasil scripts/sample_frames.py (images/ + labels/ + data.yaml) ke project Roboflow PRIVATE tim.

    PYTHONPATH=src python scripts/unggah_roboflow.py data/frames/A5_06JUL_ch05 --project baba-bistro --batch A5_06JUL_ch05 [--split valid]

- Kunci: ROBOFLOW_API_KEY_TIM di .env (tidak pernah dicetak).
- Kotak pre-label ikut diunggah sebagai usulan yang masih harus dicek: gambar belum masuk dataset (addToDataset=false)
  sampai dibetulkan/disetujui di Roboflow. Frame tanpa kotak diunggah tanpa label.
- Nama file yang sudah terkirim dicatat di data/unggahan_roboflow/<project>.txt: kalau koneksi putus, jalankan lagi,
  hanya sisanya yang dikirim.
- --split: pisah menurut HARI (misalnya satu hari penuh = valid), jangan acak; default train.
- JANGAN pernah mengunggah folder set uji (A5 A14 A16_20JUL).
"""

import argparse
import json
import os
import sys
import time
import urllib.parse
import urllib.request
import uuid
from pathlib import Path

import yaml

ROOT = Path(__file__).resolve().parents[1]
API = "https://api.roboflow.com/dataset"


def pending(folder: Path, done_file: Path) -> list:
    done = set(done_file.read_text().split()) if done_file.exists() else set()
    return [p for p in sorted((folder / "images").glob("*.jpg")) if p.name not in done]


def labelmap(folder: Path) -> dict:
    names = yaml.safe_load((folder / "data.yaml").read_text())["names"]
    return {str(i): n for i, n in enumerate(names)}


def _post(url: str, body: bytes, ctype: str) -> dict:
    req = urllib.request.Request(url, data=body, headers={"Content-Type": ctype}, method="POST")
    with urllib.request.urlopen(req, timeout=300) as r:
        return json.load(r)


def upload_image(key: str, project: str, img: Path, batch: str, split: str) -> str:
    q = urllib.parse.urlencode({"api_key": key, "batch": batch})
    b = uuid.uuid4().hex
    body = (
        f"--{b}\r\nContent-Disposition: form-data; name=\"name\"\r\n\r\n{img.name}\r\n"
        f"--{b}\r\nContent-Disposition: form-data; name=\"split\"\r\n\r\n{split}\r\n"
        f"--{b}\r\nContent-Disposition: form-data; name=\"file\"; filename=\"{img.name}\"\r\nContent-Type: image/jpeg\r\n\r\n"
    ).encode() + img.read_bytes() + f"\r\n--{b}--\r\n".encode()
    r = _post(f"{API}/{project}/upload?{q}", body, f"multipart/form-data; boundary={b}")
    if not (r.get("success") or r.get("duplicate")) or not r.get("id"):
        raise RuntimeError(f"unggah gagal: {r}")
    return r["id"]


def upload_boxes(key: str, project: str, image_id: str, txt: Path, lmap: dict) -> None:
    q = urllib.parse.urlencode({"api_key": key, "name": txt.name, "addToDataset": "false"})
    body = json.dumps({"annotationFile": txt.read_text(), "labelmap": lmap}).encode()
    r = _post(f"{API}/{project}/annotate/{image_id}?{q}", body, "application/json")
    if r.get("success") is not True:
        raise RuntimeError(f"label gagal: {r}")


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__.split("\n\n")[0])
    ap.add_argument("folder", type=Path)
    ap.add_argument("--project", required=True, help="nama project di URL Roboflow, mis. baba-bistro")
    ap.add_argument("--batch", required=True)
    ap.add_argument("--split", default="train", choices=["train", "valid", "test"])
    args = ap.parse_args()
    if "20JUL" in str(args.folder):
        sys.exit("Folder 20 Juli = set uji, tidak boleh diunggah.")
    from rcis.config.settings import load_dotenv
    load_dotenv(str(ROOT / ".env"))
    key = os.environ.get("ROBOFLOW_API_KEY_TIM", "")
    if not key:
        sys.exit("ROBOFLOW_API_KEY_TIM di .env (KOSONG).")
    done_file = ROOT / "data" / "unggahan_roboflow" / f"{args.project}.txt"
    done_file.parent.mkdir(parents=True, exist_ok=True)
    todo = pending(args.folder, done_file)
    lmap = labelmap(args.folder) if (args.folder / "data.yaml").exists() else None
    print(f"{len(todo)} frame belum terkirim -> rcis/{args.project} (batch {args.batch}, split {args.split})")
    for i, img in enumerate(todo, 1):
        for attempt in range(3):
            try:
                image_id = upload_image(key, args.project, img, args.batch, args.split)
                txt = args.folder / "labels" / f"{img.stem}.txt"
                if lmap and txt.exists() and txt.read_text().strip():
                    upload_boxes(key, args.project, image_id, txt, lmap)
                break
            except Exception as e:  # koneksi putus / server sibuk: coba lagi, lalu berhenti tanpa mencatat
                if attempt == 2:
                    sys.exit(f"berhenti di {img.name} ({e}); jalankan lagi untuk melanjutkan")
                time.sleep(10 * (attempt + 1))
        with done_file.open("a") as f:
            f.write(img.name + "\n")
        if i % 50 == 0 or i == len(todo):
            print(f"  {i}/{len(todo)}", flush=True)
    return 0


if __name__ == "__main__":
    sys.exit(main())
