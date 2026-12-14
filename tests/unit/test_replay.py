"""rcis.replay: recorded detections replayed through the analytics rules, scored against a gold set (PEKERJAAN.md 3)."""

import numpy as np

from rcis.replay import Frame, demographics, replay, score, wilson
from tests.unit.test_restaurant import _det, _make

T = 1_700_000_000.0


def _frames(n=40, staff_votes=True):
    out = []
    for i in range(n):
        a, b = _det(1, 300, 300), _det(2, 900, 300)
        xyxy = np.vstack([a.xyxy, b.xyxy])
        waiter = (b.xyxy.copy(), np.array([0.9]))  # the guest (id 2) gets the 'waiter' box every round
        empty = (np.zeros((0, 4)), np.zeros(0))
        out.append(Frame(t=T + i * 0.25, raw=(xyxy, np.array([0.9, 0.9])),
                         tracked=(xyxy, np.array([0.9, 0.9]), np.array([1, 2])),
                         rest=(empty, waiter, empty),
                         staff={1: (8, 0.9), 2: (8, 0.1)} if staff_votes else {}))
    return out


def test_replay_counts_frames_per_gold_label(tmp_path):
    a = _make(tmp_path)
    counts = replay(_frames(), a, 0.2, 0.5, 0.35, gold_tracks={1: "staf", 2: "sulit"})
    assert counts["staf"]["staff"] > 30  # staff vote 0.9: staff from the 5th vote on
    assert counts["sulit"]["staff"] == 0  # guest vote 0.1 overrides the waiter box


def test_without_votes_the_waiter_box_still_makes_the_guest_staff(tmp_path):
    """The baseline v7 behaviour the gold set must expose (issue #3)."""
    a = _make(tmp_path)
    counts = replay(_frames(staff_votes=False), a, 0.2, 0.5, 0.35, gold_tracks={2: "sulit"})
    assert counts["sulit"]["staff"] > 0


def test_score_gives_m1_to_m3_with_wilson():
    m = score({}, {"staf": {"staff": 9, "guest": 1}, "sulit": {"staff": 1, "guest": 9}}, _Empty())
    assert m["M1_ketepatan_staf"][:3] == (0.9, 9, 10)
    assert m["M2_tangkapan_staf"][0] == 0.9
    assert m["M3_tamu_sulit_dicap_staf"][0] == 0.1


def test_wilson_matches_the_known_value():
    lo, hi = wilson(8, 10)
    assert round(lo, 2) == 0.49 and round(hi, 2) == 0.94


def test_score_matches_gold_sessions_by_seat_time(tmp_path):
    a = _make(tmp_path)
    st = a.storage
    st.conn.execute("INSERT INTO table_sessions (table_zone, seated_at, party_size, food_arrived_at) "
                    "VALUES ('meja_1', '2026-07-12 12:00:05', 2, '2026-07-12 12:10:05')")
    gold = {"sesi": [{"meja": "meja_1", "duduk": "12:00:00", "orang": 2, "makanan": "12:09:00"}]}
    m = score(gold, {}, st)
    assert m["M7_orang_per_meja_tepat"][:3] == (1.0, 1, 1)
    assert m["M4_makanan_tertangkap"][:3] == (1.0, 1, 1)
    assert m["M5_median_selisih_makanan_detik"] == 60.0  # RCIS wait 600 s vs gold 540 s


class _Empty:
    class conn:
        @staticmethod
        def execute(sql):
            class R:
                def fetchone(self):
                    return (0,)

                def fetchall(self):
                    return []
            return R()


def test_label_sheet_picks_spread_frames_of_long_tracks():
    import importlib.util
    from pathlib import Path
    spec = importlib.util.spec_from_file_location("lembar", Path(__file__).parents[2] / "scripts" / "lembar_label.py")
    lembar = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(lembar)
    frames = _frames(n=40)  # 10 s, ids 1 and 2
    frames.append(Frame(t=T + 20, raw=frames[0].raw, tracked=(frames[0].tracked[0][:1], np.array([0.9]), np.array([9]))))
    w = lembar.wanted(frames)
    assert sorted(w) == [1, 2]  # id 9 seen once: too short to label
    assert w[1][0] == T and w[1][-1] == T + 39 * 0.25 and len(w[1]) == 4


def test_demographics_scores_gender_and_age_per_labelled_track():
    """Votes recorded per classified crop (box height share, gender probs, age probs); small crops are left out."""
    g_names, a_names = ["female", "male"], ["anak", "dewasa", "dewasa"]
    male, female = np.array([0.1, 0.9]), np.array([0.8, 0.2])
    adult, child = np.array([0.1, 0.8, 0.1]), np.array([0.7, 0.2, 0.1])
    frames = [Frame(t=T + i, raw=(np.zeros((0, 4)), np.zeros(0)), tracked=(np.zeros((0, 4)), np.zeros(0), np.zeros(0)),
                    votes={1: (0.30, male, adult), 2: (0.30, female if i % 2 else male, child), 3: (0.05, female, child)})
              for i in range(6)]
    gold = {"jk": {1: "laki-laki", 2: "perempuan", 3: "perempuan"}, "usia": {1: "dewasa", 2: "anak", 3: "anak"}}
    out = demographics(frames, gold, g_names, a_names, min_height=0.10, min_votes=5, min_conf=0.6)
    assert out["jk_ditebak"] == (1, 3)  # id 2: mixed votes 0.5 < 0.6; id 3: every crop too small
    assert out["jk_benar"] == (1, 1)
    assert out["usia_ditebak"] == (2, 3)
    assert out["usia_benar"] == (2, 2)
    assert out["anak_dikenali"] == (1, 2)  # id 3 is a child the model never saw big enough
    assert demographics(frames, gold, g_names, a_names, 0.0, 5, 0.6)["jk_ditebak"] == (2, 3)
