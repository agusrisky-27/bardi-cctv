"""Tune the gender / age thresholds offline against hand labels (issue #2): how many guests get a guess, and how many
guesses are right, for each min box height / min votes / min confidence.

    PYTHONPATH=src .venv/bin/python scripts/uji_gender.py data/eval/rekaman_12jul_demografi.pkl \
        --gold data/eval/gold_12jul_demografi.yaml

The recording comes from rekam_deteksi.py --demografi; the gold file from the lembar_label.py checklist
(jk: {id: laki-laki|perempuan}, usia: {id: anak|dewasa}). Pick the row with the most guesses while right >= 80%
(CLAUDE.md decision 7), then set models.gender_* in configs/detection.yaml.
"""

import argparse
import itertools
import pickle
import sys
from pathlib import Path

import yaml

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "src"))

from rcis.replay import demographics, wilson  # noqa: E402

HEIGHTS, VOTES, CONFS = (0.04, 0.06, 0.08, 0.10, 0.12), (2, 3, 5), (0.55, 0.65, 0.75)


def pct(kn) -> str:
    k, n = kn
    lo, hi = wilson(k, n)
    return f"{k}/{n} = {k / n:.0%} ({lo:.0%}-{hi:.0%})" if n else "0/0"


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("recording")
    ap.add_argument("--gold", required=True)
    args = ap.parse_args()
    rec = pickle.load(open(args.recording, "rb"))
    if not any(fr.votes for fr in rec["frames"]):
        raise SystemExit("Rekaman tanpa suara gender/usia: rekam ulang dengan rekam_deteksi.py --demografi")
    gold = yaml.safe_load(open(args.gold))
    g_names, a_names = rec["meta"]["gender_names"], rec["meta"]["age_names"]
    print("tinggi  suara  yakin | jk ditebak | jk benar | usia ditebak | usia benar | anak dikenali")
    for h, v, c in itertools.product(HEIGHTS, VOTES, CONFS):
        r = demographics(rec["frames"], gold, g_names, a_names, h, v, c)
        print(f"{h:.2f}  {v}  {c:.2f} | {pct(r['jk_ditebak'])} | {pct(r['jk_benar'])} | {pct(r['usia_ditebak'])} | "
              f"{pct(r['usia_benar'])} | {pct(r['anak_dikenali'])}")
    print("Sekarang dipakai: tinggi 0.12, suara 5, yakin 0.65 (configs/detection.yaml)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
