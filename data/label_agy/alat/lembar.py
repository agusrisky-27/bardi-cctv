"""Lembar periksa batch untuk Claude (tidak dipakai agy). Gambar label akhir beberapa frame jadi satu JPG.
  lembar.py bagian NAMA DARI SAMPAI OUT.jpg   -> frame ke-DARI..SAMPAI dari bagian_NAMA.txt, 4 per lembar (OUT_1.jpg, OUT_2.jpg, ...)
  lembar.py tahap1 NAMA DARI SAMPAI OUT.jpg   -> sama, untuk tahap 1 (frame/tahap1_NAMA.jsonl, 4 kelas)
  lembar.py tambah DARI SAMPAI OUT.jpg        -> frame tambah_a5.txt, potongan daerah lorong/ruang belakang, kotak tambahan agy kuning
Warna: hijau pelayan, biru meja, ungu makanan, kuning minuman (tahap 1). Hasil berisi foto tamu: simpan di scratchpad, jangan di repo."""
import json, sys
from pathlib import Path
import cv2, numpy as np
R = Path(__file__).resolve().parents[3]; G = R / "data/label_agy"; C = R / "data/label_cek"; F = R / "frame"
sys.path.insert(0, str(R / "scripts")); from cek_label import to_yolo
WARNA = {"0": (0, 200, 0), "1": (255, 120, 0), "2": (255, 0, 255), "3": (0, 255, 255)}

def keputusan(nama, berkas="frame"):
    akhir, sebelum = {}, {}
    for l in (F / f"{berkas}_{nama}.jsonl").read_text().splitlines():
        if l.strip():
            x = json.loads(l); akhir[x["f"]] = x
            if x.get("oleh") != "agy-tambah-a5": sebelum[x["f"]] = x
    return akhir, sebelum

def gambar(f, dec, tebal=1, cek=C):
    cam, s = f.split("/"); c = json.loads((cek / cam / f"{s}.json").read_text())
    im = cv2.resize(cv2.imread(str(R / f"data/frames/{cam}/images/{s}.jpg")), (1600, 900))
    for line in to_yolo(c["cands"], dec, c["w"], c["h"]):
        k, a, b, w, h = line.split(); a, b, w, h = float(a) * 1600, float(b) * 900, float(w) * 1600, float(h) * 900
        cv2.rectangle(im, (int(a - w / 2), int(b - h / 2)), (int(a + w / 2), int(b + h / 2)), WARNA[k], tebal)
    return im

def simpan(tiles, out, per):
    out = Path(out); n = 0
    for j in range(0, len(tiles), per):
        t = tiles[j:j + per]
        while len(t) < per: t.append(np.zeros_like(tiles[0]))
        kol = 2 if per == 4 else 3
        n += 1; cv2.imwrite(str(out.with_name(f"{out.stem}_{n}.jpg")),
                            np.vstack([np.hstack(t[i:i + kol]) for i in range(0, per, kol)]), [cv2.IMWRITE_JPEG_QUALITY, 80])
    print(n, "lembar ->", out.parent)

mode = sys.argv[1]; tiles = []
if mode in ("bagian", "tahap1"):
    nama, dari, sampai, out = sys.argv[2], int(sys.argv[3]), int(sys.argv[4]), sys.argv[5]
    t1 = mode == "tahap1"
    akhir, _ = keputusan(nama, "tahap1" if t1 else "frame")
    daftar = (G / ("tahap1" if t1 else "") / f"bagian_{nama}.txt").read_text().split()
    for i, f in enumerate(daftar, 1):
        if dari <= i <= sampai and f in akhir:
            d = akhir[f]; t = cv2.resize(gambar(f, d, 2, C / "tahap1" if t1 else C), (800, 450))
            cv2.putText(t, f"{i} {f}{' RAGU' if d.get('ragu') else ''}", (5, 440), 0, 0.45, (0, 255, 255), 1)
            tiles.append(t); print(i, f, "ragu" if d.get("ragu") else "", d.get("catatan", "")[:90])
    simpan(tiles, out, 4)
else:
    dari, sampai, out = int(sys.argv[2]), int(sys.argv[3]), sys.argv[4]
    daftar = [l.split() for l in (G / "tambah_a5.txt").read_text().splitlines() if l.strip()]
    kep = {n: keputusan(n) for n in {n for n, _ in daftar}}
    for i, (n, f) in enumerate(daftar, 1):
        akhir, sebelum = kep[n]; d = akhir[f]
        if not (dari <= i <= sampai) or d.get("oleh") != "agy-tambah-a5": continue
        im = gambar(f, d); baru = d["add"][len(sebelum[f].get("add", [])):]
        for k, x1, y1, x2, y2 in baru: cv2.rectangle(im, (int(x1), int(y1)), (int(x2), int(y2)), (0, 255, 255), 2)
        t = cv2.resize(im[80:650, 880:1600], (540, 428)); cv2.putText(t, f"{i} +{len(baru)}", (5, 20), 0, 0.6, (0, 255, 255), 2)
        tiles.append(t); print(i, n, f, "tambah", [b[0] for b in baru], "ragu" if d.get("ragu") else "", d.get("catatan", "")[-60:])
    simpan(tiles, out, 6)
