"""Pilih frame prioritas per kamera (50 per kamera, A5_06JUL 40) -> data/label_agy/daftar.txt.
Aman dijalankan ulang: kamera yang sudah ada di daftar tidak diubah, kamera baru ditambahkan
hanya bila kandidatnya sudah lengkap. Dipakai Claude, bukan agen pelabel."""
import json
from pathlib import Path
R = Path(__file__).resolve().parents[3]; C = R / "data/label_cek"; D = R / "data/label_agy/daftar.txt"
sudah = {json.loads(l)["f"] for l in (C / "keputusan.jsonl").read_text().splitlines()}
daftar = D.read_text().split() if D.exists() else []
ada = {x.split("/")[0] for x in daftar}
for cam in sorted(p.name for p in C.iterdir() if p.is_dir() and p.name != "review"):
    js = sorted((C / cam).glob("*.json")); nimg = len(list((R / "data/frames" / cam / "images").glob("*.jpg")))
    if cam in ada or len(js) < nimg: continue
    js = [j for j in js if f"{cam}/{j.stem}" not in sudah]
    kuota = 40 if cam == "A5_06JUL_ch05" else 50
    skor = [(sum(c["cls"] != "table" for c in json.loads(j.read_text())["cands"]), j.stem) for j in js]
    # bagi waktu jadi `kuota` potongan, ambil frame paling ramai di tiap potongan
    for i in range(kuota):
        pot = skor[i * len(skor) // kuota:(i + 1) * len(skor) // kuota]
        if pot: daftar.append(f"{cam}/{max(pot)[1]}")
    print("tambah", cam)
D.write_text("\n".join(daftar) + "\n"); print("total daftar", len(daftar))
