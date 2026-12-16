"""Tambah kotak meja di posisi tetap (kamera diam) ke frame yang belum punya meja itu. Label lama tidak diubah.
Pakai: .venv/bin/python data/label_agy/alat/meja_tetap.py NAMA [NAMA ...]   (contoh: atha)
Backup frame/frame_NAMA.jsonl dulu. Posisi skala 1600x900, dicek di tanggal 6/7/8 Jul (A5, A16) dan 11/12 Nov (SM)."""
import json, sys
from pathlib import Path
R = Path(__file__).resolve().parents[3]; C = R / "data/label_cek"; F = R / "frame"
sys.path.insert(0, str(R / "scripts")); from cek_label import to_yolo
TETAP = {
    "A16_ch16": [[1068, 285, 1599, 575]],  # meja panjang balkon kanan
    "A5_ch05": [[985, 188, 1058, 218], [964, 205, 1045, 244], [1378, 296, 1468, 410]],  # ruang belakang A/B, lorong dekat
    "SM_ch01": [[1375, 835, 1530, 900]],  # meja kanan bawah
    "SM_ch12": [[155, 484, 320, 584], [40, 634, 195, 794]],  # dua meja kiri
}

def iou(a, b):
    x1, y1, x2, y2 = max(a[0], b[0]), max(a[1], b[1]), min(a[2], b[2]), min(a[3], b[3])
    i = max(0, x2 - x1) * max(0, y2 - y1)
    return i / ((a[2] - a[0]) * (a[3] - a[1]) + (b[2] - b[0]) * (b[3] - b[1]) - i + 1e-9)

for nama in sys.argv[1:]:
    k = F / f"frame_{nama}.jsonl"; akhir = {}
    for l in k.read_text().splitlines():
        if l.strip(): x = json.loads(l); akhir[x["f"]] = x
    baru = []
    for f, d in akhir.items():
        cam, s = f.split("/"); key = cam.split("_")[0] + "_" + cam.split("_")[-1]
        if key not in TETAP: continue
        c = json.loads((C / cam / f"{s}.json").read_text()); ada = []
        for line in to_yolo(c["cands"], d, c["w"], c["h"]):
            kl, a, b, w, h = line.split()
            if kl == "1":
                a, b, w, h = float(a) * 1600, float(b) * 900, float(w) * 1600, float(h) * 900
                ada.append([a - w / 2, b - h / 2, a + w / 2, b + h / 2])
        add = [["T", *t] for t in TETAP[key] if not any(iou(t, e) >= 0.3 for e in ada)]
        if add:
            x = dict(d); x["add"] = x.get("add", []) + add
            x["catatan"] = ((x.get("catatan") or "") + "; meja tetap ditambah").lstrip("; ")
            baru.append(x)
    with k.open("a") as o:
        for x in baru: o.write(json.dumps(x) + "\n")
    print(nama, len(baru), "frame ditambah meja tetap")
