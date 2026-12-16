"""Tambah kotak yang terlewat di frame yang SUDAH dilabel (label lama tidak diubah). Pakai:
  .venv/bin/python data/label_agy/alat/tambah.py                 -> gambar frame berikut dari daftar
  .venv/bin/python data/label_agy/alat/tambah.py STEM 'JSON'     -> simpan tambahan, lalu gambar frame berikut
JSON: {"add":[["T"|"P"|"W",x1,y1,x2,y2],...],"ragu":false,"catatan":""}  (skala 1600x900; add kosong [] = tidak ada yang kurang)
Daftar: data/label_agy/tambah_a5.txt (baris "nama CAM/STEM"). Gambar: data/label_agy/tmp/v.jpg
berisi label sekarang (biru meja, hijau pelayan, ungu makanan) + kotak kuning = daerah yang wajib dicek."""
import json, sys
from pathlib import Path
import cv2
R = Path(__file__).resolve().parents[3]; G = R / "data/label_agy"; C = R / "data/label_cek"; F = R / "frame"
sys.path.insert(0, str(R / "scripts")); from cek_label import to_yolo
TANDA = "agy-tambah-a5"
DAERAH = [(900, 80, 1230, 340), (1290, 80, 1600, 650)]  # ruang belakang (lewat lengkungan) + lorong kanan, skala 1600x900
daftar = [l.split() for l in (G / "tambah_a5.txt").read_text().splitlines() if l.strip()]

def terakhir(nama):
    k = F / f"frame_{nama}.jsonl"; d = {}
    for l in k.read_text().splitlines():
        if l.strip(): x = json.loads(l); d[x["f"]] = x
    return d

if len(sys.argv) > 2:
    stem, baru = sys.argv[1], json.loads(sys.argv[2])
    assert set(baru) <= {"add", "ragu", "catatan"}, f"kunci tidak dikenal: {set(baru)}"
    for a in baru.get("add", []): assert a[0] in "WPT" and len(a) == 5 and a[1] < a[3] and a[2] < a[4], f"add salah: {a}"
    nama, f = next((n, f) for n, f in daftar if f.endswith("/" + stem))
    d = dict(terakhir(nama)[f])
    d["add"] = d.get("add", []) + baru.get("add", [])
    d["ragu"] = bool(d.get("ragu")) or bool(baru.get("ragu"))
    if baru.get("catatan"): d["catatan"] = (d.get("catatan", "") + "; " if d.get("catatan") else "") + "tambah: " + baru["catatan"]
    d["oleh"] = TANDA
    with (F / f"frame_{nama}.jsonl").open("a") as k: k.write(json.dumps(d) + "\n")

akhir = {n: terakhir(n) for n in {n for n, _ in daftar}}
todo = [(n, f) for n, f in daftar if akhir[n][f].get("oleh") != TANDA]
print(f"tambah A5: selesai {len(daftar) - len(todo)}/{len(daftar)}, sisa {len(todo)}")
batas = G / "BATAS.txt"  # opsional: berhenti saat jumlah selesai >= angka ini
if batas.exists() and batas.read_text().strip() and len(daftar) - len(todo) >= int(batas.read_text()):
    print(f"BATAS {batas.read_text().strip()} TERCAPAI: BERHENTI SEKARANG, jangan lanjut"); sys.exit()
if not todo: print("SEMUA SELESAI"); sys.exit()
nama, f = todo[0]; cam, s = f.split("/")
d = json.loads((C / cam / f"{s}.json").read_text())
im = cv2.resize(cv2.imread(str(R / f"data/frames/{cam}/images/{s}.jpg")), (1600, 900))
warna = {"0": (0, 200, 0), "1": (255, 120, 0), "2": (255, 0, 255)}
for line in to_yolo(d["cands"], akhir[nama][f], d["w"], d["h"]):
    c, a, b, w, h = line.split(); a, b, w, h = float(a) * 1600, float(b) * 900, float(w) * 1600, float(h) * 900
    cv2.rectangle(im, (int(a - w / 2), int(b - h / 2)), (int(a + w / 2), int(b + h / 2)), warna[c], 2)
for x1, y1, x2, y2 in DAERAH: cv2.rectangle(im, (x1, y1), (x2, y2), (0, 255, 255), 1)
(G / "tmp").mkdir(exist_ok=True); cv2.imwrite(str(G / "tmp/v.jpg"), im)
print("FRAME", nama, cam, s)
