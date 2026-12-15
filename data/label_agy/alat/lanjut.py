"""Alat agen pelabel. Pakai:
  .venv/bin/python data/label_agy/alat/lanjut.py                 -> gambar frame berikut
  .venv/bin/python data/label_agy/alat/lanjut.py STEM 'JSON'     -> simpan keputusan, lalu gambar frame berikut
Gambar: data/label_agy/tmp/v.jpg (1600x900, angka koordinat dalam skala ini).
Estafet: semua orang memakai daftar.txt yang sama. Frame dianggap selesai bila ada di file hasil siapa pun:
data/label_agy/keputusan_*.jsonl (milik sendiri) dan data/label_agy/masuk/*.jsonl (unduhan dari Drive).
Nama pemilik: env LABEL_ORANG atau data/label_agy/SAYA.txt; risky -> keputusan_agy.jsonl, lain -> keputusan_<nama>.jsonl.
LABEL_OLEH=nama model/agen yang mengisi (dicatat di tiap baris)."""
import json, os, subprocess, sys, datetime
from pathlib import Path
R = Path(__file__).resolve().parents[3]; G = R / "data/label_agy"; C = R / "data/label_cek"
saya = G / "SAYA.txt"  # nama pemilik laptop (paket tim); env LABEL_ORANG menang
orang = os.environ.get("LABEL_ORANG") or (saya.read_text().strip() if saya.exists() else "risky")
orang = orang.lower()
K = G / ("keputusan_agy.jsonl" if orang == "risky" else f"keputusan_{orang}.jsonl")
daftar = (G / "daftar.txt").read_text().split()
def selesai():
    s, per = set(), {}
    for f in [C / "keputusan.jsonl", *G.glob("keputusan_*.jsonl"), *(G / "masuk").glob("*.jsonl")]:
        if f.exists():
            fs = {json.loads(l)["f"] for l in f.read_text().splitlines() if l.strip()} & set(daftar)
            s |= fs; per.setdefault(f.stem.replace("keputusan_", ""), set()).update(fs)
    return s, per
if len(sys.argv) > 2:
    stem = sys.argv[1]; cam = next(x.split("/")[0] for x in daftar if x.endswith("/" + stem))
    d = json.loads(sys.argv[2])
    assert set(d) <= {"drop", "W", "P", "T", "add", "ragu", "catatan"}, f"kunci tidak dikenal: {set(d)}"
    for a in d.get("add", []): assert a[0] in "WPT" and len(a) == 5 and a[1] < a[3] and a[2] < a[4], f"add salah: {a}"
    d["f"] = f"{cam}/{stem}"; d["oleh"] = os.environ.get("LABEL_OLEH", "agy"); d["orang"] = orang
    with K.open("a") as f: f.write(json.dumps(d) + "\n")
(done, per) = selesai(); todo = [x for x in daftar if x not in done]
n_baris = len(K.read_text().splitlines()) if K.exists() else 0
(G / ("PROGRES_OTOMATIS.txt" if orang == "risky" else f"PROGRES_OTOMATIS_{orang}.txt")).write_text(
    f"{datetime.datetime.now():%Y-%m-%d %H:%M} | {orang} | daftar {len(daftar)} | selesai {len(daftar)-len(todo)} | "
    f"sisa {len(todo)} | baris {K.name} {n_baris} | berikut {todo[0] if todo else '-'}\n")
print(f"selesai {len(daftar)-len(todo)}/{len(daftar)}, sisa {len(todo)} | per file: " + ", ".join(f"{k} {len(v)}" for k, v in per.items() if v))
if not todo: print("SEMUA SELESAI"); sys.exit()
cam, s = todo[0].split("/")
(G / "tmp").mkdir(exist_ok=True)
subprocess.run([sys.executable, str(R / "scripts/cek_label.py"), "gambar", cam, s, str(G / "tmp/v.jpg")], check=True)
d = json.loads((C / cam / f"{s}.json").read_text()); sx, sy = 1600 / d["w"], 900 / d["h"]
print("FRAME", cam, s)
for c in d["cands"]:
    if c["cls"] != "table":
        x = c["xyxy"]; print(f" {c['id']}{c['src']}{c['cls'][:3]} {int(x[0]*sx)},{int(x[1]*sy)},{int(x[2]*sx)},{int(x[3]*sy)}", end="")
print()
