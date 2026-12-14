"""
Replay recorded detections through the analytics rules (PEKERJAAN.md bagian 3).

scripts/rekam_deteksi.py runs the models + tracker ONCE on a clip folder and saves per frame: time, raw person boxes
(before the tracker), tracked boxes + IDs, the restaurant detector output at a low threshold, and the staff classifier
votes. No pixels are saved (privacy). scripts/putar_ulang.py then replays any rule / threshold / tracker variant in
seconds, without the GPU / Neural Engine (fanless Mac stays cool), and scores it against a hand-made gold set.
"""

from __future__ import annotations

import math
from dataclasses import dataclass, field
from datetime import datetime
from typing import Dict, List, Optional, Tuple

import numpy as np
import supervision as sv

Boxes = Tuple[np.ndarray, np.ndarray]  # (xyxy (N, 4), confidence (N,))


@dataclass
class Frame:
    t: float
    raw: Boxes  # person boxes before the tracker
    tracked: Tuple[np.ndarray, np.ndarray, np.ndarray]  # xyxy, confidence, tracker id
    rest: Optional[Tuple[Boxes, Boxes, Boxes]] = None  # food, waiters, tables; None = detector did not run
    staff: Dict[int, Tuple[int, float]] = field(default_factory=dict)  # tracker id -> (votes, P(staf))
    # tracker id -> (box height / frame height, gender probs, age probs) of the crops classified this frame (rekam --demografi)
    votes: Optional[Dict[int, Tuple[float, Optional[np.ndarray], Optional[np.ndarray]]]] = None


def boxes(det: Optional[sv.Detections]) -> Boxes:
    if det is None or len(det) == 0:
        return np.zeros((0, 4)), np.zeros(0)
    conf = det.confidence if det.confidence is not None else np.ones(len(det))
    return np.asarray(det.xyxy, float).copy(), np.asarray(conf, float).copy()


def _det(b: Boxes, conf_min: float = 0.0, tracker_id: Optional[np.ndarray] = None) -> sv.Detections:
    xyxy, conf = b
    keep = conf >= conf_min
    if not keep.any():
        return sv.Detections.empty()
    return sv.Detections(xyxy=xyxy[keep], confidence=conf[keep], class_id=np.zeros(int(keep.sum()), int),
                         tracker_id=None if tracker_id is None else tracker_id[keep])


def replay(frames: List[Frame], analytics, food_conf: float, waiter_conf: float, table_conf: float,
           tracker=None, gold_tracks: Optional[Dict[int, str]] = None) -> Dict[str, Dict[str, int]]:
    """Feed every frame to `analytics` (RestaurantAnalytics with its own storage). tracker = a fresh ByteTrackTracker
    to re-track the raw boxes (tracker settings test), else the recorded IDs are used. Returns frame counts per gold
    label: {"staf": {"staff": n, "guest": n}, "tamu": {...}, "sulit": {...}} for M1-M3."""
    counts: Dict[str, Dict[str, int]] = {}
    current: Dict[int, Tuple[int, float]] = {}
    analytics.staff_votes = (lambda tid: current.get(tid, (0, 0.0))) if any(fr.staff for fr in frames) else None
    for fr in frames:
        current = fr.staff
        if tracker is not None:
            dets = tracker.update(_det(fr.raw))
        else:
            xyxy, conf, tids = fr.tracked
            dets = _det((xyxy, conf), 0.0, tids)
        food = waiters = tables = None
        if fr.rest is not None:
            food, waiters, tables = _det(fr.rest[0], food_conf), _det(fr.rest[1], waiter_conf), _det(fr.rest[2], table_conf)
        analytics.update(dets, fr.t, food, waiters, tables)
        if gold_tracks and tracker is None and dets.tracker_id is not None:
            for tid in dets.tracker_id:
                label = gold_tracks.get(int(tid))
                st = analytics.tracks.get(int(tid))
                if label and st is not None:
                    c = counts.setdefault(label, {"staff": 0, "guest": 0})
                    c["staff" if st.is_staff else "guest"] += 1
    if frames:
        analytics.finalize(frames[-1].t + 3600)
    return counts


GOLD_GENDER = {"laki-laki": "male", "perempuan": "female"}


def demographics(frames: List[Frame], gold: dict, gender_names: List[str], age_names: List[str],
                 min_height: float, min_votes: int, min_conf: float, max_history: int = 30) -> Dict[str, Tuple[int, int]]:
    """Gender / age vote per gold-labelled track, as GenderVoter would give it with these thresholds (issue #2).
    gold: jk {id: laki-laki|perempuan}, usia {id: anak|dewasa}. Each value = (k, n)."""
    from rcis.gender import aggregate_votes

    hist: Dict[int, list] = {}
    for fr in frames:
        for tid, vote in (fr.votes or {}).items():
            if vote[0] >= min_height:
                hist.setdefault(int(tid), []).append(vote)
    out = {}
    for key, idx, names, labels in (("jk", 1, gender_names, {k: GOLD_GENDER.get(v) for k, v in (gold.get("jk") or {}).items()}),
                                    ("usia", 2, age_names, dict(gold.get("usia") or {}))):
        labels = {int(k): v for k, v in labels.items() if v}
        guess = {tid: aggregate_votes([v[idx] for v in hist.get(tid, []) if v[idx] is not None][-max_history:],
                                      names, min_votes, min_conf)[0] for tid in labels}
        named = [tid for tid in labels if guess[tid]]
        out[f"{key}_ditebak"] = (len(named), len(labels))
        out[f"{key}_benar"] = (sum(guess[tid] == labels[tid] for tid in named), len(named))
    kids = [tid for tid, v in labels.items() if v == "anak"]  # labels / guess = the age pass, last in the loop
    out["anak_dikenali"] = (sum(guess[tid] == "anak" for tid in kids), len(kids))
    return out


def wilson(k: int, n: int, z: float = 1.96) -> Tuple[float, float]:
    """95% Wilson interval of k successes out of n (small samples, LANDASAN_TEORI.md)."""
    if n == 0:
        return 0.0, 0.0
    p = k / n
    d = 1 + z * z / n
    c = (p + z * z / (2 * n)) / d
    h = z * math.sqrt(p * (1 - p) / n + z * z / (4 * n * n)) / d
    return max(0.0, c - h), min(1.0, c + h)


def _clock(text: str) -> int:
    """'HH:MM:SS' (or a full 'YYYY-MM-DD HH:MM:SS') -> seconds since midnight."""
    h, m, s = (int(v) for v in text.strip()[-8:].split(":"))
    return h * 3600 + m * 60 + s


def score(gold: dict, counts: Dict[str, Dict[str, int]], storage) -> Dict[str, object]:
    """M1-M7 of PEKERJAAN.md 3.2 (M8 meja = checked by eye). Each metric: (value, k, n, wilson_low, wilson_high)."""
    out: Dict[str, object] = {}

    def metric(name: str, k: int, n: int) -> None:
        lo, hi = wilson(k, n)
        out[name] = (round(k / n, 3) if n else None, k, n, round(lo, 3), round(hi, 3))

    staf, tamu, sulit = (counts.get(k, {"staff": 0, "guest": 0}) for k in ("staf", "tamu", "sulit"))
    called_staff = staf["staff"] + tamu["staff"] + sulit["staff"]
    metric("M1_ketepatan_staf", staf["staff"], called_staff)
    metric("M2_tangkapan_staf", staf["staff"], staf["staff"] + staf["guest"])
    metric("M3_tamu_sulit_dicap_staf", sulit["staff"], sulit["staff"] + sulit["guest"])

    conn = storage.conn
    visits = conn.execute("SELECT COUNT(*) FROM visits").fetchone()[0]
    if gold.get("orang_unik"):
        out["M6_kunjungan_per_orang"] = round(visits / gold["orang_unik"], 2)
    rows = conn.execute("SELECT table_zone, seated_at, party_size, food_arrived_at FROM table_sessions").fetchall()
    sessions = [(z, _clock(s), p, None if f is None else _clock(f)) for z, s, p, f in rows]
    food_k = food_n = party_k = party_n = 0
    diffs: List[int] = []
    for g in gold.get("sesi") or []:
        seated = _clock(str(g["duduk"]))
        near = [s for s in sessions if (not g.get("meja") or s[0] == g["meja"]) and abs(s[1] - seated) <= 120]
        best = min(near, key=lambda s: abs(s[1] - seated)) if near else None
        if g.get("orang") is not None:
            party_n += 1
            party_k += bool(best and best[2] == g["orang"])
        if g.get("makanan"):
            food_n += 1
            if best and best[3] is not None:
                food_k += 1
                diffs.append(abs((best[3] - best[1]) - (_clock(str(g["makanan"])) - seated)))
    metric("M4_makanan_tertangkap", food_k, food_n)
    out["M5_median_selisih_makanan_detik"] = float(np.median(diffs)) if diffs else None
    metric("M7_orang_per_meja_tepat", party_k, party_n)
    out["sesi_rcis"] = len(sessions)
    out["kunjungan_rcis"] = visits
    # customers = people seated at tables (Laporan "pelanggan"); door count only where a door line is drawn
    out["pelanggan_duduk"] = {"rcis": sum(p or 0 for _, _, p, _ in sessions),
                              "gold": sum(g.get("orang") or 0 for g in gold.get("sesi") or [])}
    door_in = conn.execute("SELECT COUNT(*) FROM line_crossings WHERE door IS NOT NULL AND direction = 'in' "
                           "AND role = 'customer'").fetchone()[0]
    out["masuk_pintu"] = {"rcis": door_in, "gold": gold.get("masuk")}
    return out


def stamp(t: float) -> str:
    return datetime.fromtimestamp(t).strftime("%H:%M:%S")
