"""Buat zip frame per orang (tanpa .env, tanpa video, tanpa kode: kode diambil dari git pull).
Pakai: .venv/bin/python data/label_agy/alat/paket.py
Hasil: data/label_agy/paket/paket_<nama>.zip (folder ini gitignored). Isi zip berakar di data/,
jadi diekstrak/ditimpa langsung ke folder repo cctv."""
import zipfile
from pathlib import Path
R = Path(__file__).resolve().parents[3]; G = R / "data/label_agy"
out = G / "paket"; out.mkdir(exist_ok=True)
for b in sorted(G.glob("bagian_*.txt")):
    nama = b.stem.removeprefix("bagian_"); z = out / f"paket_{nama}.zip"
    daftar = b.read_text().split()
    with zipfile.ZipFile(z, "w", zipfile.ZIP_STORED) as f:  # jpg sudah terkompresi
        for x in daftar:
            cam, s = x.split("/")
            f.write(R / f"data/frames/{cam}/images/{s}.jpg", f"data/frames/{cam}/images/{s}.jpg")
            f.write(R / f"data/label_cek/{cam}/{s}.json", f"data/label_cek/{cam}/{s}.json")
        f.write(b, f"data/label_agy/{b.name}")
    print(z.name, f"{z.stat().st_size/1e6:.0f} MB", len(daftar), "frame")
