"""Perbesar bagian frame: zoom.py CAM STEM x1,y1,x2,y2,f [...]  (koordinat skala 1600x900)
Hasil data/label_agy/tmp/z1.jpg, z2.jpg ... (selalu ditimpa). Rumus balik: x_view = x1 + px/(1.2*f)."""
import cv2, sys
from pathlib import Path
R = Path(__file__).resolve().parents[3]; cam, stem = sys.argv[1], sys.argv[2]
im = cv2.imread(str(R / f"data/frames/{cam}/images/{stem}.jpg")); h, w = im.shape[:2]; sx, sy = w / 1600, h / 900
for i, r in enumerate(sys.argv[3:]):
    x1, y1, x2, y2, f = map(float, r.split(","))
    cv2.imwrite(str(R / f"data/label_agy/tmp/z{i+1}.jpg"), cv2.resize(im[int(y1*sy):int(y2*sy), int(x1*sx):int(x2*sx)], None, fx=f, fy=f))
