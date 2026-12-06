"""Replay a detection recording (scripts/rekam_deteksi.py) through the analytics rules and score it (PEKERJAAN.md 3).

    PYTHONPATH=src .venv/bin/python scripts/putar_ulang.py data/eval/rekaman_12jul.pkl \
        --gold data/eval/gold_12jul.yaml [--zones configs/demo_ruang_makan_a5.yaml] \
        [--set waiter_conf=0.6] [--set analytics.STAFF_VOTE_ON=0.8] [--set tracking.track_activation_threshold=0.4]

--set KEY=VALUE: food_conf / waiter_conf / restaurant_conf; analytics.<CONSTANT> (module constant, e.g.
WAITER_LOCK_SECONDS); cfg.<field> (AnalyticsConfig); tracking.<field> (TrackingConfig: re-tracks the raw boxes, then
M1-M3 per track cannot be scored because the IDs change). Only memory: nothing is written to MySQL.
"""

import argparse
import json
import pickle
import sys
from pathlib import Path

import yaml

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "src"))
sys.path.insert(0, str(ROOT / "tests"))

from memdb import memory_storage  # noqa: E402
import rcis.analytics as A  # noqa: E402
from rcis.config.settings import AppConfig  # noqa: E402
from rcis.replay import replay, score  # noqa: E402


def _value(v: str):
    try:
        return json.loads(v)
    except ValueError:
        return v


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("recording")
    ap.add_argument("--gold")
    ap.add_argument("--zones", default="configs/demo_ruang_makan_a5.yaml")
    ap.add_argument("--set", action="append", default=[])
    ap.add_argument("--detection-config", default="configs/detection.yaml")
    args = ap.parse_args()
    with open(args.recording, "rb") as f:
        rec = pickle.load(f)
    cfg = AppConfig.load(detection_config_path=args.detection_config)
    th = dict(rec["meta"]["thresholds"])
    tracking = None
    for item in args.set:
        key, val = item.split("=", 1)
        val = _value(val)
        if key in th:
            th[key] = val
        elif key.startswith("analytics."):
            setattr(A, key.split(".", 1)[1], val)
        elif key.startswith("cfg."):
            setattr(cfg.analytics, key.split(".", 1)[1], val)
        elif key.startswith("tracking."):
            tracking = tracking or cfg.tracking.model_copy()
            setattr(tracking, key.split(".", 1)[1], val)
        else:
            raise SystemExit(f"--set tidak dikenal: {key}")
    w, h = rec["meta"]["size"]
    zones, doors = A.load_zones(args.zones, w, h) if args.zones and Path(args.zones).exists() else ([], [])
    zones = [z for z in zones if z.kind != "table"]  # tables come from the model, like uji.sh demo
    gold = yaml.safe_load(Path(args.gold).read_text()) if args.gold else {}
    labels = {int(k): str(v) for k, v in (gold.get("tracks") or {}).items()}
    for tid in gold.get("tamu_sulit") or []:
        labels[int(tid)] = "sulit"  # dark-dress / gown guests (issue #3): M3
    storage = memory_storage()
    a = A.RestaurantAnalytics(cfg.analytics, (w, h), zones, doors, storage)
    tracker = None
    if tracking is not None:
        from rcis.tracking.byte_tracker import ByteTrackTracker
        tracker = ByteTrackTracker(tracking)
    counts = replay(rec["frames"], a, th["food_conf"], th["waiter_conf"], th["restaurant_conf"], tracker, labels)
    result = score(gold, counts, storage)
    print(json.dumps({"rekaman": args.recording, "frame": len(rec["frames"]), "set": args.set, **result},
                     indent=1, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    sys.exit(main())
