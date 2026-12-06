"""Make the labelling sheets for the gold set (PEKERJAAN.md 3.1): one picture row per tracked person + a YAML template.

    PYTHONPATH=src .venv/bin/python scripts/lembar_label.py data/eval/rekaman_12jul.pkl \
        data/videos/bababistro/Floor_utama_A5_12 --out /tmp/lembar_12jul

The user looks at the sheets and writes staf / tamu / tidak_jelas per track ID in data/eval/gold_12jul.yaml
(template written next to the recording), plus the dark-dress guests under tamu_sulit. Privacy: the sheets hold
crops of guests, so --out must be OUTSIDE the project and is deleted after labelling (CLAUDE.md rule 2).
"""

import argparse
import pickle
import sys
from collections import defaultdict
from pathlib import Path

import cv2
import numpy as np

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "src"))

from rcis.replay import stamp  # noqa: E402
from rcis.video.file_source import ClipFolderSource, FileVideoSource  # noqa: E402

PER_TRACK, MIN_SECONDS, ROW_H, PER_SHEET = 4, 2.0, 160, 15


def wanted(frames) -> dict:
    """track id -> up to PER_TRACK frame times spread over its life (tracks shorter than MIN_SECONDS skipped)."""
    seen = defaultdict(list)
    for fr in frames:
        for tid in fr.tracked[2]:
            seen[int(tid)].append(fr.t)
    out = {}
    for tid, ts in seen.items():
        if ts[-1] - ts[0] >= MIN_SECONDS:
            out[tid] = [ts[int(i)] for i in np.linspace(0, len(ts) - 1, PER_TRACK)]
    return out


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("recording")
    ap.add_argument("source")
    ap.add_argument("--out", required=True)
    args = ap.parse_args()
    out = Path(args.out).resolve()
    if ROOT in out.parents or out == ROOT:
        raise SystemExit("--out harus di luar folder project (potongan wajah tamu tidak boleh di repo)")
    rec = pickle.load(open(args.recording, "rb"))
    frames = rec["frames"]
    want = wanted(frames)
    by_t = {round(fr.t, 3): fr for fr in frames}
    need = defaultdict(list)  # time -> track ids to crop
    for tid, ts in want.items():
        for t in ts:
            need[round(t, 3)].append(tid)
    src = ClipFolderSource(args.source) if Path(args.source).is_dir() else FileVideoSource(args.source)
    crops = defaultdict(list)
    src.open()
    t0 = None
    for fd in src.frames():
        t = fd.wall_time if fd.wall_time is not None else (t0 := t0 or frames[0].t) + fd.timestamp_sec
        key = round(t, 3)
        if key not in need:
            continue
        fr = by_t[key]
        for tid in need.pop(key):
            i = list(fr.tracked[2]).index(tid)
            x1, y1, x2, y2 = (int(v) for v in fr.tracked[0][i])
            c = fd.frame[max(y1, 0):y2, max(x1, 0):x2]
            if c.size:
                crops[tid].append((t, cv2.resize(c, (max(1, int(c.shape[1] * ROW_H / c.shape[0])), ROW_H))))
        if not need:
            break
    src.release()
    out.mkdir(parents=True, exist_ok=True)
    tids = sorted(crops)
    for s in range(0, len(tids), PER_SHEET):
        rows = []
        for tid in tids[s:s + PER_SHEET]:
            row = np.hstack([c for _, c in crops[tid]])
            label = np.full((ROW_H, 220, 3), 255, np.uint8)
            cv2.putText(label, f"ID {tid}", (10, 60), cv2.FONT_HERSHEY_SIMPLEX, 1.2, (0, 0, 0), 2)
            cv2.putText(label, stamp(crops[tid][0][0]), (10, 110), cv2.FONT_HERSHEY_SIMPLEX, 0.8, (80, 80, 80), 2)
            rows.append(np.hstack([label, row]))
        width = max(r.shape[1] for r in rows)
        sheet = np.vstack([np.pad(r, ((0, 0), (0, width - r.shape[1]), (0, 0)), constant_values=255) for r in rows])
        cv2.imwrite(str(out / f"lembar_{s // PER_SHEET + 1:02d}.jpg"), sheet, [cv2.IMWRITE_JPEG_QUALITY, 80])
    template = Path(args.recording).with_name(Path(args.recording).stem.replace("rekaman", "gold") + "_template.yaml")
    template.write_text(
        "# Isi lalu simpan sebagai gold_<hari>.yaml (PEKERJAAN.md 3.1). staf / tamu / tidak_jelas per ID.\n"
        "tracks:\n" + "".join(f"  {tid}: ?   # mulai {stamp(crops[tid][0][0])}\n" for tid in tids)
        + "tamu_sulit: []   # ID tamu berbaju gelap/bergaun (M3)\n"
        "orang_unik: 0    # jumlah orang berbeda yang terlihat di klip (M6)\n"
        "sesi:            # satu baris per kelompok yang duduk\n"
        "  # - {meja: meja_3, duduk: '12:03:10', orang: 2, makanan: '12:15:40'}\n")
    print(f"{len(tids)} track -> {out} ({(len(tids) + PER_SHEET - 1) // PER_SHEET} lembar). Template: {template}")
    print("Hapus folder lembar setelah selesai memberi label (privasi).")
    return 0


if __name__ == "__main__":
    sys.exit(main())
