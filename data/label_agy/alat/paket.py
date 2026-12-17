"""Buat zip tahap 1 per orang (tanpa .env, tanpa video). Kode alat ikut di zip karena belum tentu sudah di git.
Pakai: .venv/bin/python data/label_agy/alat/paket.py
Hasil: data/label_agy/paket/tahap1_<nama>.zip (folder ini gitignored). Isi zip berakar di folder repo,
jadi diekstrak/ditimpa langsung ke folder repo cctv. Berisi foto tamu: hanya lewat Drive tim."""
import zipfile
from pathlib import Path
R = Path(__file__).resolve().parents[3]; G = R / "data/label_agy"; T = G / "tahap1"
KODE = ["data/label_agy/FRAME.md", "data/label_agy/PANDUAN_TIM.md", "scripts/cek_label.py",
        *[str(p.relative_to(R)) for p in (G / "alat").glob("*.py")], "data/label_agy/alat/jalan_agy.sh"]
out = G / "paket"; out.mkdir(exist_ok=True)
for b in sorted(T.glob("bagian_*.txt")):
    nama = b.stem.removeprefix("bagian_"); z = out / f"tahap1_{nama}.zip"
    daftar = b.read_text().split()
    with zipfile.ZipFile(z, "w", zipfile.ZIP_STORED) as f:  # jpg sudah terkompresi
        for x in daftar:
            cam, s = x.split("/")
            f.write(R / f"data/frames/{cam}/images/{s}.jpg", f"data/frames/{cam}/images/{s}.jpg")
            f.write(R / f"data/label_cek/tahap1/{cam}/{s}.json", f"data/label_cek/tahap1/{cam}/{s}.json")
        f.write(b, f"data/label_agy/tahap1/{b.name}")
        for k in KODE:
            f.write(R / k, k)
    print(z.name, f"{z.stat().st_size/1e6:.0f} MB", len(daftar), "frame")
