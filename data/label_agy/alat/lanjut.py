"""Alat agen pelabel. Pakai:
  .venv/bin/python data/label_agy/alat/lanjut.py saya NAMA           -> sekali di awal: risky/ryan/atha/fajar
  .venv/bin/python data/label_agy/alat/lanjut.py                     -> gambar frame berikut dari bagianmu
  .venv/bin/python data/label_agy/alat/lanjut.py STEM 'JSON'         -> simpan keputusan, lalu gambar frame berikut
Gambar: data/label_agy/tmp/v.jpg (1600x900, angka koordinat dalam skala ini).
Tiap orang punya bagian sendiri: data/label_agy/bagian_<nama>.txt (185 frame).
Hasil: frame/frame_<nama>.jsonl + frame/progres_<nama>.txt di akar repo (gitignored, diunggah manual ke Drive).
Nama: env LABEL_ORANG atau data/label_agy/SAYA.txt (default risky). LABEL_OLEH = model/agen pengisi."""
import json, os, subprocess, sys, datetime
from pathlib import Path
R = Path(__file__).resolve().parents[3]; G = R / "data/label_agy"; C = R / "data/label_cek"; F = R / "frame"
ALIAS = {"rian": "ryan", "atta": "atha", "rizky": "risky"}
if len(sys.argv) == 3 and sys.argv[1] == "saya":
    (G / "SAYA.txt").write_text(ALIAS.get(sys.argv[2].lower(), sys.argv[2].lower()) + "\n"); sys.argv = sys.argv[:1]
saya = G / "SAYA.txt"
orang = (os.environ.get("LABEL_ORANG") or (saya.read_text().strip() if saya.exists() else "risky")).lower()
orang = ALIAS.get(orang, orang)
B = G / f"bagian_{orang}.txt"
if not B.exists(): sys.exit(f"bagian untuk '{orang}' tidak ada ({B.name}). Nama yang sah: risky, ryan, atha, fajar")
daftar = B.read_text().split()
F.mkdir(exist_ok=True); K = F / f"frame_{orang}.jsonl"
def selesai():
    s = set()
    for f in [C / "keputusan.jsonl", *F.glob("*.jsonl")]:
        if f.exists():
            s |= {json.loads(l)["f"] for l in f.read_text().splitlines() if l.strip()}
    return s & set(daftar)
if len(sys.argv) > 2:
    stem = sys.argv[1]; cam = next(x.split("/")[0] for x in daftar if x.endswith("/" + stem))
    d = json.loads(sys.argv[2])
    assert set(d) <= {"drop", "W", "P", "T", "add", "ragu", "catatan"}, f"kunci tidak dikenal: {set(d)}"
    for a in d.get("add", []): assert a[0] in "WPT" and len(a) == 5 and a[1] < a[3] and a[2] < a[4], f"add salah: {a}"
    d["f"] = f"{cam}/{stem}"; d["oleh"] = os.environ.get("LABEL_OLEH", "agy"); d["orang"] = orang
    with K.open("a") as f: f.write(json.dumps(d) + "\n")
done = selesai(); todo = [x for x in daftar if x not in done]
n_baris = len(K.read_text().splitlines()) if K.exists() else 0
(F / f"progres_{orang}.txt").write_text(
    f"{datetime.datetime.now():%Y-%m-%d %H:%M} | {orang} | bagian {len(daftar)} | selesai {len(daftar)-len(todo)} | "
    f"sisa {len(todo)} | baris {K.name} {n_baris} | berikut {todo[0] if todo else '-'}\n")
print(f"{orang}: selesai {len(daftar)-len(todo)}/{len(daftar)}, sisa {len(todo)} | hasil {K.relative_to(R)}")
batas = G / "BATAS.txt"  # opsional: berhenti saat jumlah selesai >= angka ini (dipakai saat agy dijalankan per batch)
if batas.exists() and batas.read_text().strip() and len(daftar) - len(todo) >= int(batas.read_text()):
    print(f"BATAS {batas.read_text().strip()} TERCAPAI: BERHENTI SEKARANG, jangan lanjut"); sys.exit()
if not todo: print("SEMUA SELESAI: unggah isi folder frame/ (akar repo) ke link Drive dari Risky"); sys.exit()
cam, s = todo[0].split("/")
(G / "tmp").mkdir(exist_ok=True)
subprocess.run([sys.executable, str(R / "scripts/cek_label.py"), "gambar", cam, s, str(G / "tmp/v.jpg")], check=True)
d = json.loads((C / cam / f"{s}.json").read_text()); sx, sy = 1600 / d["w"], 900 / d["h"]
print("FRAME", cam, s)
for c in d["cands"]:
    if c["cls"] != "table":
        x = c["xyxy"]; print(f" {c['id']}{c['src']}{c['cls'][:3]} {int(x[0]*sx)},{int(x[1]*sy)},{int(x[2]*sx)},{int(x[3]*sy)}", end="")
print()
