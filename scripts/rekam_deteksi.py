"""Run the models + tracker ONCE on a DVR clip folder and save the detections for scripts/putar_ulang.py.

    PYTHONPATH=src .venv/bin/python scripts/rekam_deteksi.py data/videos/bababistro/Floor_utama_A5_12 \
        --out data/eval/rekaman_12jul.pkl [--max-frames 3000] [--stride 2] [--sleep 0.02]

Saved per frame (no pixels: privacy): time, raw person boxes, tracked boxes + IDs, restaurant detector output at a
LOW threshold (0.15, replay applies the real ones), staff classifier votes. --demografi: also the gender / age
probabilities of every classified crop + its box height (scripts/uji_gender.py tunes the thresholds offline, issue #2). Fanless Mac: check `pmset -g therm`;
warming up -> raise --stride / --sleep (CLAUDE.md rule 8). PEKERJAAN.md bagian 3.3.
"""

import argparse
import pickle
import sys
import time
from datetime import date
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "src"))
sys.path.insert(0, str(ROOT / "tests"))

from rcis.config.settings import AppConfig, load_dotenv  # noqa: E402
from rcis.pipeline import VideoAnalyticsPipeline  # noqa: E402
from rcis.replay import Frame, boxes  # noqa: E402
from rcis.storage import Storage  # noqa: E402
from memdb import memory_storage  # noqa: E402

# CLAUDE.md rule 4: a recording must never write test visits/sessions/live rows into the real MySQL `rcis` (12 Des).
Storage.from_env = staticmethod(memory_storage)

LOW = 0.15


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("source", help="folder of DVR clips (or one video file)")
    ap.add_argument("--out", required=True)
    ap.add_argument("--detection-config", default="configs/detection.yaml")
    ap.add_argument("--max-frames", type=int, default=0)
    ap.add_argument("--stride", type=int, default=2)
    ap.add_argument("--sleep", type=float, default=0.0, help="pause per frame (s): less heat")
    ap.add_argument("--demografi", action="store_true", help="also record gender/age votes (all box sizes)")
    ap.add_argument("--zones", default=None, help="override analytics.zones_path (e.g. configs/zones_cctv2.yaml)")
    ap.add_argument("--staff-model", default=None, help="override models.staff_path")
    ap.add_argument("--staff-imgsz", type=int, default=None, help="override models.staff_input_size")
    ap.add_argument("--staff-marker", default=None, help="vest/apron colour (rcis.gender.MARKERS or 6 HSV numbers)")
    ap.add_argument("--staff-marker-share", type=float, default=None, help="override models.staff_marker_share")
    ap.add_argument("--staff-marker-weight", type=float, default=None, help="override models.staff_marker_weight")
    args = ap.parse_args()
    out = Path(args.out).resolve()
    if (ROOT / "data" / "eval") not in out.parents:
        raise SystemExit("--out harus di data/eval/ (gitignored: berisi posisi tamu)")
    out.parent.mkdir(parents=True, exist_ok=True)

    load_dotenv()
    config = AppConfig.load(detection_config_path=args.detection_config)
    config.camera.source_type = "file"
    config.camera.file.path = args.source
    if args.zones:
        config.analytics.zones_path = args.zones
    if args.staff_model:
        config.models.staff_path = args.staff_model
    if args.staff_imgsz:
        config.models.staff_input_size = args.staff_imgsz
    if args.staff_marker:
        config.models.staff_marker = args.staff_marker
    if args.staff_marker_share:
        config.models.staff_marker_share = args.staff_marker_share
    if args.staff_marker_weight:
        config.models.staff_marker_weight = args.staff_marker_weight
    config.models.restaurant_conf = config.models.food_conf = config.models.waiter_conf = LOW
    p = VideoAnalyticsPipeline(config=config, camera=1, location="ruang_makan")
    if args.demografi:  # classify every size and keep every vote: uji_gender.py applies the real limits afterwards
        demo_cfg = config.models.model_copy(update={"gender_min_height_ratio": 0.0, "gender_max_history": 10**9})
        p.gender.cfg = p.age.cfg = demo_cfg
    seen = {"gender": {}, "age": {}}

    def new_votes(trk, tids) -> dict:
        """tid -> (height share, gender probs | None, age probs | None) of the crops classified this frame."""
        # shortcut: a relink (GenderVoter.merge) grows a history by several votes at once and its last one is saved
        # again; relinks are rare next to every_n crops, fine for tuning thresholds
        out = {}
        for i, tid in enumerate(int(t) for t in tids):
            got = []
            for name, voter in (("gender", p.gender), ("age", p.age)):
                hist = voter._history.get(tid) or ()
                got.append(hist[-1].copy() if len(hist) > seen[name].get(tid, 0) else None)
                seen[name][tid] = len(hist)
            if any(v is not None for v in got):
                out[tid] = (float((trk.xyxy[i][3] - trk.xyxy[i][1]) / meta.height), *got)
        return out

    frames = []
    if not p.video_source.open():
        raise SystemExit(f"Tidak bisa membuka {args.source}")
    meta = p.video_source.metadata

    last = {}
    p.analytics = p._build_analytics()  # as run() does: the table zoom for plates needs the rules' waiting tables
    p.security = None  # a recording sends no Telegram and writes no alert photos to data/alerts/
    detect, track, update = p.detector.detect, p.tracker.update, p.analytics.update
    p.detector.detect = lambda f: last.__setitem__("raw", detect(f)) or last["raw"]
    p.tracker.update = lambda d: last.__setitem__("trk", track(d)) or last["trk"]

    def analytics_update(dets, t, food=None, waiters=None, tables=None):
        # what the rules really get: full-frame plates + plates from the table zoom (table_crop_max), merged
        if food is not None:
            last["rest"] = (food, waiters, tables)
        return update(dets, t, food=food, waiters=waiters, tables=tables)
    p.analytics.update = analytics_update

    try:
        for fd in p.video_source.frames():
            if fd.frame_index % args.stride:
                continue
            last.clear()
            p.process_frame(fd)
            trk = last["trk"]
            tids = trk.tracker_id if trk.tracker_id is not None else []
            frames.append(Frame(
                t=p._clock(fd), raw=boxes(last["raw"]),
                tracked=(*boxes(trk), tids.copy() if len(tids) else tids),
                rest=tuple(boxes(d) for d in last["rest"]) if "rest" in last else None,
                staff={int(t): p.staff.share(int(t)) for t in tids} if p.staff.available else {},
                votes=new_votes(trk, tids) if args.demografi else None))
            if len(frames) % 300 == 0:
                print(f"{len(frames)} frame", flush=True)
            if args.max_frames and len(frames) >= args.max_frames:
                break
            if args.sleep:
                time.sleep(args.sleep)
    except KeyboardInterrupt:
        print("Dihentikan: rekaman sejauh ini tetap disimpan.")
    finally:
        p.video_source.release()
    thresholds = {"food_conf": 0.20, "waiter_conf": 0.5, "restaurant_conf": 0.35}
    thresholds.update({k: getattr(AppConfig.load(detection_config_path=args.detection_config).models, k) for k in thresholds})
    with open(out, "wb") as f:
        pickle.dump({"meta": {"source": str(args.source), "size": (meta.width, meta.height), "stride": args.stride,
                              "recorded": date.today().isoformat(), "thresholds": thresholds,
                              "staff_model": p.staff.available,
                              "gender_names": p.gender.names, "age_names": p.age.names}, "frames": frames}, f)
    print(f"Tersimpan {len(frames)} frame -> {out.relative_to(ROOT)}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
