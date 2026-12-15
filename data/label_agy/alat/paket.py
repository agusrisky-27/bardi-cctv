"""Buat zip paket label untuk tim (tanpa .env, tanpa video, hanya frame di daftar.txt).
Pakai: .venv/bin/python data/label_agy/alat/paket.py
Hasil: data/label_agy/paket/paket_label_rcis.zip (folder ini gitignored)."""
import re, zipfile
from pathlib import Path
R = Path(__file__).resolve().parents[3]; G = R / "data/label_agy"
daftar = (G / "daftar.txt").read_text().split()
out = G / "paket"; out.mkdir(exist_ok=True); z = out / "paket_label_rcis.zip"
agy = (R / "AGY.md").read_text()
ssd = re.search(r"## Proteksi SSD.*?(?=\n## )", agy, re.S).group(0)
with zipfile.ZipFile(z, "w", zipfile.ZIP_STORED) as f:  # jpg sudah terkompresi
    A = "rcis_label/"
    bag = [x for q in sorted(G.glob("bagian_*.txt")) for x in q.read_text().split()]
    for x in (bag or daftar):
        cam, s = x.split("/")
        f.write(R / f"data/frames/{cam}/images/{s}.jpg", A + f"data/frames/{cam}/images/{s}.jpg")
        f.write(R / f"data/label_cek/{cam}/{s}.json", A + f"data/label_cek/{cam}/{s}.json")
    f.write(R / "scripts/cek_label.py", A + "scripts/cek_label.py")
    for p in ["alat/lanjut.py", "alat/zoom.py", "FRAME.md", "daftar.txt", "PANDUAN_TIM.md", *[q.name for q in G.glob("bagian_*.txt")]]:
        f.write(G / p, A + "data/label_agy/" + p)
    f.writestr(A + "AGY.md", "# AGY.md (paket tim): hanya bagian yang berlaku untuk labeling\n\n" + ssd + "\n")
    f.writestr(A + "data/label_agy/PROGRES.md", "# Catatan progres (isi oleh agen)\n\n")
    f.writestr(A + "data/label_cek/keputusan.jsonl", "")
    f.writestr(A + "data/label_agy/tmp/.keep", "")
    f.writestr(A + "data/label_agy/frame/.keep", "")
print(z, f"{z.stat().st_size/1e6:.0f} MB", len(bag or daftar), "frame")
