"""Ekspor label tim (frame/frame_*.jsonl) jadi dataset YOLO untuk training di Kaggle. Hanya membaca, tidak mengubah label.
Pakai: .venv/bin/python data/label_agy/alat/ekspor.py [OUT_DIR]   (bawaan ~/Documents/RANCANGAN_RCIS/dataset_rcis)
       .venv/bin/python data/label_agy/alat/ekspor.py tahap1 [OUT_DIR]   -> frame/tahap1_*.jsonl, 4 kelas, rcis_tahap1.zip
Hasil: OUT_DIR/rcis_label.zip berisi train/ dan valid/ (images + labels), data.yaml, RINGKASAN.txt.
- Frame "buang": true dilewati. Tahap 1: frame ragu soal orang (pelayan/tamu) juga dilewati, ragu lain dipakai; meja dobel (IoU > 0,6) disisakan satu. Baris terakhir per frame yang berlaku.
- Split per klip video (frame satu klip tidak terbelah ke train dan valid), ~15% klip ke valid, tetap sama tiap ekspor.
- Berisi foto tamu: JANGAN taruh di repo / folder publik."""
import hashlib, json, shutil, sys, zipfile
from pathlib import Path
R = Path(__file__).resolve().parents[3]; C = R / "data/label_cek"; F = R / "frame"
sys.path.insert(0, str(R / "scripts")); from cek_label import to_yolo, buang_meja_dobel, ragu_orang
T1 = sys.argv[1:2] == ["tahap1"]; ARG = sys.argv[2:] if T1 else sys.argv[1:]
NAMES = ["waiter", "table", "makanan", "minuman"] if T1 else ["waiter", "table", "plate_food"]
PRE, NAMA_ZIP = ("tahap1_", "rcis_tahap1") if T1 else ("frame_", "rcis_label")
if T1: C = C / "tahap1"
OUT = Path(ARG[0]) if ARG else Path.home() / "Documents/RANCANGAN_RCIS/dataset_rcis"

def valid(f):  # klip = kamera + nama file video tanpa nomor frame
    cam, s = f.split("/"); klip = cam + "/" + s.rsplit("_f", 1)[0]
    return int(hashlib.md5(klip.encode()).hexdigest(), 16) % 100 < 15

akhir = {}
for k in sorted(F.glob(f"{PRE}*.jsonl")):
    for l in k.read_text().splitlines():
        if l.strip(): x = json.loads(l); akhir[x["f"]] = (k.stem.removeprefix(PRE), x)
tmp = OUT / NAMA_ZIP; shutil.rmtree(tmp, ignore_errors=True)
hit = {"train": [0] * 5, "valid": [0] * 5}; orang = {}; buang = 0
for f, (nama, d) in sorted(akhir.items()):
    if d.get("buang") or (T1 and ragu_orang(d)): buang += 1; continue
    cam, s = f.split("/"); c = json.loads((C / cam / f"{s}.json").read_text())
    sp = "valid" if valid(f) else "train"; nm = f"{cam}__{s}"
    for sub in ("images", "labels"): (tmp / sp / sub).mkdir(parents=True, exist_ok=True)
    shutil.copy(R / f"data/frames/{cam}/images/{s}.jpg", tmp / sp / "images" / f"{nm}.jpg")
    lines = to_yolo(c["cands"], d, c["w"], c["h"])
    if T1: lines = buang_meja_dobel(lines)
    (tmp / sp / "labels" / f"{nm}.txt").write_text("\n".join(lines) + ("\n" if lines else ""))
    hit[sp][4] += 1; orang[nama] = orang.get(nama, 0) + 1
    for l in lines: hit[sp][int(l.split()[0])] += 1
(tmp / "data.yaml").write_text("path: .\ntrain: train/images\nval: valid/images\nnames:\n" + "".join(f"  {i}: {n}\n" for i, n in enumerate(NAMES)))
ring = [f"frame per orang: {orang} | dibuang: {buang}"] + [
    f"{sp}: {v[4]} gambar | " + " | ".join(f"{n} {v[i]}" for i, n in enumerate(NAMES)) for sp, v in hit.items()]
(tmp / "RINGKASAN.txt").write_text("\n".join(ring) + "\n")
z = OUT / f"{NAMA_ZIP}.zip"
with zipfile.ZipFile(z, "w", zipfile.ZIP_STORED) as o:
    for p in sorted(tmp.rglob("*")):
        if p.is_file(): o.write(p, p.relative_to(tmp))
shutil.rmtree(tmp)
print("\n".join(ring)); print(z, f"{z.stat().st_size/1e6:.0f} MB")
