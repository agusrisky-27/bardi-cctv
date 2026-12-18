"""Cek label frame satu per satu sebelum training (15 Des 2026).

1. kandidat KAMERA  : tiga model mengusulkan kotak -> data/label_cek/KAMERA/<frame>.json
     r = label otomatis lama (restaurant_detector, sudah di labels/), o = person_detector,
     c = YOLO COCO (bowl/cup/wine glass/bottle), w = YOLO-World (plate/bowl/cup/glass/bottle/tray).
2. gambar KAMERA FRAME OUT : gambar bernomor 1600x900 untuk diperiksa.
3. Keputusan per frame ditulis ke data/label_cek/keputusan.jsonl:
     {"f": "KAMERA/frame", "drop": [id], "W": [id], "P": [id], "T": [id],
      "add": [["P", x1, y1, x2, y2]] (koordinat gambar 1600x900), "ragu": true/false}
   Default: kotak r dipertahankan dengan kelasnya, usulan o/c/w dibuang kecuali dipilih.
4. tulis KAMERA : keputusan -> data/frames/KAMERA/labels_cek/*.txt (format YOLO).
Hanya menjalankan model (bukan training). Panas: jeda tiap frame + berhenti 5 menit bila ada peringatan suhu.
"""
import re
import json
import subprocess
import sys
import time
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
CEK = ROOT / "data" / "label_cek"
NAMES = ["waiter", "table", "plate_food"]
# tahap 1 (17 Des): plate_food dipecah, makanan = kelas 2 lama, minuman = kelas 3 baru
CLS = {"W": 0, "T": 1, "P": 2, "M": 2, "N": 3, "waiter": 0, "table": 1, "plate_food": 2, "makanan": 2, "minuman": 3}
VIEW = (1600, 900)


def to_yolo(cands, dec, w, h, view=VIEW):
    """Kandidat + keputusan -> baris label YOLO (kelas cx cy bw bh, ternormalisasi)."""
    pick = {}
    for c in cands:
        if c["src"] == "r":
            pick[c["id"]] = CLS[c["cls"]]
    for k in ("W", "T", "P", "M", "N"):
        for i in dec.get(k, []):
            pick[i] = CLS[k]
    for i in dec.get("drop", []):
        pick.pop(i, None)
    boxes = [(pick[c["id"]], *c["xyxy"]) for c in cands if c["id"] in pick]
    sx, sy = w / view[0], h / view[1]
    boxes += [(CLS[k], x1 * sx, y1 * sy, x2 * sx, y2 * sy) for k, x1, y1, x2, y2 in dec.get("add", [])]
    return [f"{k} {(x1 + x2) / 2 / w:.6f} {(y1 + y2) / 2 / h:.6f} {(x2 - x1) / w:.6f} {(y2 - y1) / h:.6f}"
            for k, x1, y1, x2, y2 in boxes]


def ragu_orang(d):
    """Frame ragu soal orang (pelayan/tamu tidak jelas): dibuang saat ekspor, karena orang tanpa kotak W mengajari model
    hal yang salah. Ragu soal benda kecil di meja gelap tetap dipakai (keputusan Risky 18 Des)."""
    return bool(d.get("ragu")) and re.search(r"staf|tamu|pelayan|waiter|orang", d.get("catatan", "").lower()) is not None


def buang_meja_dobel(lines, batas=0.6):
    """Meja (kelas 1) yang tumpuk IoU > batas dengan meja sebelumnya dibuang (kandidat model urut conf, yang pertama paling yakin)."""
    def xyxy(l):
        _, x, y, w, h = map(float, l.split()); return [x - w / 2, y - h / 2, x + w / 2, y + h / 2]
    meja, out = [], []
    for l in lines:
        if l.split()[0] == "1":
            if any(_iou(xyxy(l), m) > batas for m in meja): continue
            meja.append(xyxy(l))
        out.append(l)
    return out


def _iou(a, b):
    ix = max(0, min(a[2], b[2]) - max(a[0], b[0]))
    iy = max(0, min(a[3], b[3]) - max(a[1], b[1]))
    inter = ix * iy
    return inter / ((a[2] - a[0]) * (a[3] - a[1]) + (b[2] - b[0]) * (b[3] - b[1]) - inter + 1e-9)


def _inside(a, b):
    """Bagian kotak a yang berada di dalam kotak b."""
    ix = max(0, min(a[2], b[2]) - max(a[0], b[0]))
    iy = max(0, min(a[3], b[3]) - max(a[1], b[1]))
    return ix * iy / ((a[2] - a[0]) * (a[3] - a[1]) + 1e-9)


def rapikan_waiter(waiters, persons):
    """Label lama sering memberi 2-3 kotak (setengah badan) untuk satu pelayan:
    ganti dengan kotak orang seluruh badan yang memuatnya, lalu buang yang dobel."""
    area = lambda b: (b[2] - b[0]) * (b[3] - b[1])
    out = []
    for w in waiters:
        full = [p for p in persons if _inside(w, p) >= 0.85 and area(p) > 1.15 * area(w)]
        w = max(full, key=area) if full else w
        if not any(_iou(w, o) > 0.5 for o in out):
            out.append(w)
    return out


def _hot():
    out = subprocess.run(["pmset", "-g", "therm"], capture_output=True, text=True).stdout
    return "No thermal warning level" not in out


def kandidat(cam):
    from ultralytics import YOLO
    import cv2
    P = YOLO(str(ROOT / "models/person_detector.pt"))
    C = YOLO(str(ROOT / "models/yolo11s.pt"))
    Wd = YOLO(str(ROOT / "yolov8s-worldv2.pt"))
    Wd.set_classes(["plate", "bowl", "cup", "glass", "bottle", "tray"])
    src = ROOT / "data/frames" / cam
    out = CEK / cam
    out.mkdir(parents=True, exist_ok=True)
    imgs = sorted((src / "images").glob("*.jpg"))
    for n, im in enumerate(imgs):
        dst = out / (im.stem + ".json")
        if dst.exists():
            continue
        while _hot():
            print("PANAS, jeda 5 menit", flush=True)
            time.sleep(300)
        h, w = cv2.imread(str(im)).shape[:2]
        cands = []
        lab = src / "labels" / (im.stem + ".txt")
        persons = [[float(v) for v in b.xyxy[0]] + [round(float(b.conf), 2)]
                   for b in P(str(im), imgsz=960, conf=0.2, verbose=False)[0].boxes]
        waiters = []
        for line in (lab.read_text().splitlines() if lab.exists() else []):
            k, cx, cy, bw, bh = line.split()[:5]
            cx, cy, bw, bh = float(cx) * w, float(cy) * h, float(bw) * w, float(bh) * h
            xy = [cx - bw / 2, cy - bh / 2, cx + bw / 2, cy + bh / 2]
            if NAMES[int(k)] == "waiter":
                waiters.append(xy)
            else:
                cands.append({"src": "r", "cls": NAMES[int(k)], "conf": 1.0, "xyxy": xy})
        r_waiter = rapikan_waiter(waiters, [p[:4] for p in persons])
        cands += [{"src": "r", "cls": "waiter", "conf": 1.0, "xyxy": xy} for xy in r_waiter]
        r_plate = [c["xyxy"] for c in cands if c["cls"] == "plate_food"]
        for p in persons:
            if not any(_iou(p[:4], o) > 0.6 for o in r_waiter):
                cands.append({"src": "o", "cls": "person", "conf": p[4], "xyxy": p[:4]})
        extra = []
        for model, src_tag, keep in ((C, "c", {39, 40, 41, 45}), (Wd, "w", None)):
            for b in model(str(im), imgsz=960, conf=0.15, verbose=False)[0].boxes:
                k = int(b.cls)
                if keep is not None and k not in keep:
                    continue
                xy = [float(v) for v in b.xyxy[0]]
                if (xy[2] - xy[0]) * (xy[3] - xy[1]) > 0.15 * w * h:
                    continue
                if any(_iou(xy, o) > 0.5 for o in r_plate + [e["xyxy"] for e in extra]):
                    continue
                extra.append({"src": src_tag, "cls": model.names[k], "conf": round(float(b.conf), 2), "xyxy": xy})
        cands += extra
        for i, c in enumerate(cands, 1):
            c["id"] = i
        dst.write_text(json.dumps({"w": w, "h": h, "cands": cands}))
        time.sleep(0.2)
        if n % 50 == 0:
            print(cam, n, "/", len(imgs), flush=True)
    print("KANDIDAT SELESAI", cam, len(imgs), flush=True)


COLOR = {"table": (0, 0, 255), "waiter": (0, 255, 255), "plate_food": (255, 128, 0), "person": (0, 255, 0),
         "makanan": (255, 128, 0), "minuman": (255, 0, 255)}


def gambar(cam, stem, out, cek=CEK):
    import cv2
    d = json.loads((Path(cek) / cam / f"{stem}.json").read_text())
    im = cv2.resize(cv2.imread(str(ROOT / "data/frames" / cam / "images" / f"{stem}.jpg")), VIEW)
    sx, sy = VIEW[0] / d["w"], VIEW[1] / d["h"]
    for c in d["cands"]:
        x1, y1, x2, y2 = (int(c["xyxy"][0] * sx), int(c["xyxy"][1] * sy), int(c["xyxy"][2] * sx), int(c["xyxy"][3] * sy))
        col = COLOR.get(c["cls"], (255, 0, 255))
        thick = 1 if c["cls"] == "table" else (3 if c["src"] == "r" else 1)  # tebal = dipakai, tipis = usulan
        cv2.rectangle(im, (x1, y1), (x2, y2), col, thick)
        cv2.putText(im, str(c["id"]), (x1 + 2, y1 + 16), 0, 0.55, (0, 0, 0), 4)
        cv2.putText(im, str(c["id"]), (x1 + 2, y1 + 16), 0, 0.55, col, 1)
    cv2.imwrite(out, im, [cv2.IMWRITE_JPEG_QUALITY, 85])


def keputusan():
    dec = {}
    f = CEK / "keputusan.jsonl"
    for line in (f.read_text().splitlines() if f.exists() else []):
        if line.strip():
            d = json.loads(line)
            dec[d["f"]] = d
    return dec


def tulis(cam):
    dec = keputusan()
    out = ROOT / "data/frames" / cam / "labels_cek"
    out.mkdir(exist_ok=True)
    n = 0
    for j in sorted((CEK / cam).glob("*.json")):
        key = f"{cam}/{j.stem}"
        if key not in dec:
            continue
        d = json.loads(j.read_text())
        (out / f"{j.stem}.txt").write_text("\n".join(to_yolo(d["cands"], dec[key], d["w"], d["h"])) + "\n")
        n += 1
    print("ditulis", n, "label ke", out)


if __name__ == "__main__":
    cmd = sys.argv[1]
    if cmd == "kandidat":
        for cam in sys.argv[2:]:
            kandidat(cam)
    elif cmd == "gambar":
        gambar(*sys.argv[2:6])
    elif cmd == "tulis":
        for cam in sys.argv[2:]:
            tulis(cam)
