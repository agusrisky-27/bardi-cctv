"""Tahap 1 label 4 kelas (17 Des): pilih 2.500 frame dari 5.700, buat kandidat, bagi 4 orang. Dipakai Claude.
Pakai: .venv/bin/python data/label_agy/alat/tahap1.py        (butuh data/label_agy/prelabel/ dari prelabel.py)
Hasil:
  data/label_cek/tahap1/<KAMERA>/<frame>.json   kandidat (format sama dengan label_cek, kelas makanan/minuman)
  data/label_agy/tahap1/bagian_<nama>.txt       625 frame per orang, urut penting dulu
  data/label_agy/tahap1/sisa_tahap2.txt         frame yang belum dilabel maksimal (tahap 2, setelah demo)
  data/label_agy/tahap1/kembar.txt              frame hampir sama dengan frame sebelumnya (tidak dipakai)
Kandidat src: r = dipakai kecuali di-drop (model yakin / label tim lama), u = usulan model ragu, o = orang.
Piring ditebak dari bentuk: lebar (w >= 1,2 h) = makanan, selain itu minuman; agen membetulkan lewat M / N."""
import json, sys
from pathlib import Path
import numpy as np
R = Path(__file__).resolve().parents[3]; G = R / "data/label_agy"; P = G / "prelabel"; F = R / "frame"
OUT = R / "data/label_cek/tahap1"; T1 = G / "tahap1"
sys.path.insert(0, str(R / "scripts")); sys.path.insert(0, str(Path(__file__).parent))
from cek_label import to_yolo, _iou
ORANG = ["risky", "ryan", "atha", "fajar"]
TOTAL = 2500
TETAP = {  # = meja_tetap.py, skala 1600x900
    "A16_ch16": [[1068, 285, 1599, 575]], "SM_ch01": [[1375, 835, 1530, 900]],
    "A5_ch05": [[985, 188, 1058, 218], [964, 205, 1045, 244], [1378, 296, 1468, 410]],
    "SM_ch12": [[155, 484, 320, 584], [40, 634, 195, 794]]}
S = 1920 / 1600


def piring(b):
    return "makanan" if b[2] - b[0] >= 1.2 * (b[3] - b[1]) else "minuman"


def kandidat(cam, row, lama):
    c = []
    add = lambda src, cls, b, conf=1.0: c.append({"src": src, "cls": cls, "conf": conf, "xyxy": [float(v) for v in b], "id": len(c) + 1})
    if lama is not None:  # label tim: semua kotak dipakai, piring ditebak makanan/minuman
        for line in lama:
            k, x, y, w, h = map(float, line.split())
            b = [(x - w / 2) * 1920, (y - h / 2) * 1080, (x + w / 2) * 1920, (y + h / 2) * 1080]
            add("r", ["waiter", "table", None][int(k)] or piring(b), b)
        old_food = [x["xyxy"] for x in c if x["cls"] in ("makanan", "minuman")]
        for k, conf, *b in row["kotak"]:
            if k == 2 and conf >= 0.20 and not any(_iou(b, o) > 0.3 for o in old_food):
                add("u", piring(b), b, conf)
        return c
    for k, conf, *b in row["kotak"]:
        if k == 1 and conf >= 0.35:
            add("r", "table", b, conf)
        elif k == 0 and conf >= 0.20:
            add("r" if conf >= 0.60 else "u", "waiter", b, conf)
        elif k == 2 and conf >= 0.20:
            add("r" if conf >= 0.45 else "u", piring(b), b, conf)
    meja = [x["xyxy"] for x in c if x["cls"] == "table"]
    for t in TETAP.get(cam.split("_")[0] + "_" + cam.split("_")[-1], []):
        t = [v * S for v in t]
        if not any(_iou(t, m) >= 0.3 for m in meja):
            add("r", "table", t)
    pel = [x["xyxy"] for x in c if x["cls"] == "waiter"]
    for _, conf, *b in row["orang"]:
        if conf >= 0.35 and not any(_iou(b, w) > 0.5 for w in pel):
            add("o", "person", b, conf)
    return c


def main():
    lama = {}  # label tim 16 Des: baris terakhir per frame, tanpa yang dibuang
    for k in sorted(F.glob("frame_*.jsonl")):
        for l in k.read_text().splitlines():
            if l.strip():
                x = json.loads(l); lama[x["f"]] = x
    buang = {f for f, d in lama.items() if d.get("buang")}
    lama = {f: d for f, d in lama.items() if f not in buang}
    rows, kembar, skor = {}, [], {}
    for f in sorted(P.glob("*.jsonl")):
        cam = f.stem; th = np.load(P / f"{cam}_jempol.npy", allow_pickle=True).item()
        rs = [json.loads(l) for l in f.read_text().splitlines()]
        for i, r in enumerate(rs):
            key = f"{cam}/{r['f']}"; rows[key] = (cam, r)
            if key in lama or key in buang:
                continue
            a = th[r["f"]].astype(float)
            if any(np.abs(a - th[rs[j]["f"]].astype(float)).mean() < 2 for j in range(max(0, i - 5), i)):
                kembar.append(key); continue
            skor[key] = r["orang_meja"] + 1.5 * r["pelayan"] + r["ragu"] + 0.3 * r["piring"]
    kuota_baru = TOTAL - len(lama)
    cams = sorted({k.split("/")[0] for k in skor})
    # bobot kamera: frame bertamu di meja dihitung penuh, frame lain (pelayan saja / kosong) sepertiga
    bobot = {cm: sum(rows[k][1]["orang_meja"] > 0 or 0.3 for k in skor if k.startswith(cm + "/")) for cm in cams}
    kuota = {cm: int(kuota_baru * bobot[cm] / sum(bobot.values())) for cm in cams}
    for cm in sorted(cams, key=lambda x: -bobot[x])[:kuota_baru - sum(kuota.values())]:
        kuota[cm] += 1
    pilih = []
    for cm in cams:
        ks = sorted(k for k in skor if k.startswith(cm + "/")); n = min(kuota[cm], len(ks))
        for i in range(n):  # sebar sepanjang hari: ambil frame terpenting di tiap potongan waktu
            pot = ks[i * len(ks) // n:(i + 1) * len(ks) // n]
            pilih.append(max(pot, key=lambda k: skor[k]))
    # kandidat
    for key in pilih + list(lama):
        cam, r = rows[key]; s = key.split("/")[1]
        old = None
        if key in lama:
            oc = json.loads((R / "data/label_cek" / cam / f"{s}.json").read_text())
            old = to_yolo(oc["cands"], lama[key], oc["w"], oc["h"])
        (OUT / cam).mkdir(parents=True, exist_ok=True)
        (OUT / cam / f"{s}.json").write_text(json.dumps({"w": 1920, "h": 1080, "lama": key in lama, "cands": kandidat(cam, r, old)}))
    # bagi 4: urut skor, dibagikan bergiliran (seimbang, campur kamera); frame baru dulu, label lama di belakang
    T1.mkdir(exist_ok=True); bag = {o: [] for o in ORANG}
    for i, k in enumerate(sorted(pilih, key=lambda k: -skor[k])):
        bag[ORANG[i % 4]].append(k)
    for i, k in enumerate(sorted(lama, key=lambda k: -(rows[k][1]["orang_meja"] + rows[k][1]["piring"]))):
        bag[ORANG[i % 4]].append(k)
    for o, ks in bag.items():
        (T1 / f"bagian_{o}.txt").write_text("\n".join(ks) + "\n")
    terpakai = set(pilih) | set(lama) | set(kembar) | buang
    (T1 / "sisa_tahap2.txt").write_text("\n".join(sorted(k for k in rows if k not in terpakai)) + "\n")
    (T1 / "kembar.txt").write_text("\n".join(kembar) + "\n")
    print(f"label lama {len(lama)} | baru dipilih {len(pilih)} | kembar {len(kembar)} | buang {len(buang)} | "
          f"sisa tahap 2 {len(rows) - len(terpakai)}")
    for cm in cams:
        print(f"  {cm:16} baru {sum(k.startswith(cm + '/') for k in pilih):4} lama {sum(k.startswith(cm + '/') for k in lama):3}")
    print({o: len(v) for o, v in bag.items()})


if __name__ == "__main__":
    main()
