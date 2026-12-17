"""Tests for gender voting, food-wait timing, staff detection and the DB role migration."""

from __future__ import annotations

import json 

import numpy as np
import supervision as sv

from rcis.analytics import GUEST_COLOR, GUEST_SAT_SECONDS, STAFF_COLOR, WAITER_LOCK_SECONDS, RestaurantAnalytics, load_zones
from rcis.config.settings import AnalyticsConfig
from rcis.gender import aggregate_votes
from memdb import memory_storage

W, H = 1000, 1000
NAMES = ["female", "male"]


def _det(tid: int, x: float, y: float) -> sv.Detections:
    return sv.Detections(
        xyxy=np.array([[x - 40, y - 200, x + 40, y]],    dtype=float),
        confidence=np.array([0.9]), class_id=np.array([0]), tracker_id=np.array([tid]),
    )


def _box(cx: float, cy: float, half: float = 30) -> sv.Detections:
    return sv.Detections(xyxy=np.array([[cx - half, cy - half, cx + half, cy + half]], dtype=float),
                         confidence=np.array([0.9]), class_id=np.array([0]))


def _make(tmp_path, zones_extra: str = "") -> RestaurantAnalytics:
    y = tmp_path / "zones.yaml"
    y.write_text(
        "coordinate_format: normalized\nzones:\n"
        "  - {name: meja_1, kind: table, polygon: [[0.5, 0.5], [0.9, 0.5], [0.9, 0.9], [0.5, 0.9]]}\n"
        "  - {name: meja_2, kind: table, polygon: [[0.0, 0.5], [0.4, 0.5], [0.4, 0.9], [0.0, 0.9]]}\n" + zones_extra
    )
    cfg = AnalyticsConfig(sitting_min_seconds=5, visit_timeout_seconds=3, table_merge_gap_seconds=4,
                          food_confirm_seconds=2, food_arrival_seconds=2, food_min_aspect=1.0, staff_min_tables=2)
    zones, line = load_zones(y, W, H)
    return RestaurantAnalytics(cfg, (W, H), zones, line, memory_storage())


def _sit(a: RestaurantAnalytics, t0: float, seconds: float = 8) -> float:
    for i in range(int(seconds * 2) + 1):
        a.update(_det(1, 700, 700), t0 + i * 0.5)
    return t0 + seconds


def _wait(a: RestaurantAnalytics):
    return a.storage.conn.execute("SELECT wait_seconds FROM table_sessions").fetchone()[0]


def test_gender_votes():
    male, female, unsure = np.array([0.1, 0.9]), np.array([0.9, 0.1]), np.array([0.55, 0.45])
    assert aggregate_votes([male] * 4, NAMES, 5, 0.65) == (None, None)  # too few votes
    assert aggregate_votes([male] * 5, NAMES, 5, 0.65) == ("male", 0.9)
    assert aggregate_votes([male, male, male, female, female, female], NAMES, 5, 0.65)[0] is None  # split vote
    assert aggregate_votes([unsure] * 6, NAMES, 5, 0.65)[0] is None  # low confidence -> unknown


def test_age_counts_only_child_and_adult_elderly_votes_go_to_adult():
    """User 2026-11-26: elderly is too hard to guess; its probability is added to 'dewasa' (not thrown away)."""
    from rcis.gender import AGE_MERGE
    names = [AGE_MERGE.get(n, n) for n in ["anak", "dewasa", "lansia"]]
    split = np.array([0.25, 0.40, 0.35])  # alone neither adult nor elderly reaches 0.65
    assert aggregate_votes([split] * 5, names, 5, 0.65) == ("dewasa", 0.75)
    child = np.array([0.8, 0.1, 0.1])
    assert aggregate_votes([child] * 5, names, 5, 0.65) == ("anak", 0.8)


def test_food_arrival_sets_wait_seconds(tmp_path):
    a = _make(tmp_path)
    t = _sit(a, 1_700_000_000.0)
    assert "meja_1" in a.table_sessions
    a.update(_det(1, 700, 700), t + 0.5, food=sv.Detections.empty())  # a round with no plate yet
    for i in range(1, 8):  # plate appears on the table and stays
        a.update(_det(1, 700, 700), t + i, food=_box(700, 650))
    assert 5 <= _wait(a) <= 15  # arrival ~2 s after the plate appeared, well after seating
    # floor plan: the table now shows how long the food took (None while still waiting)
    meja = next(x for x in a.live_summary()["tables"] if x["name"] == "meja_1")
    assert meja["status"] == "terisi" and meja["food_wait_seconds"] == round(_wait(a))


def test_live_summary_lists_each_table_with_status(tmp_path):
    # Dashboard floor plan: every table with its position and kosong / menunggu_makanan / terisi
    a = _make(tmp_path)
    t = _sit(a, 1_700_000_000.0)
    tables = {x["name"]: x for x in a.live_summary()["tables"]}
    assert tables["meja_2"]["status"] == "kosong" and tables["meja_2"]["guests"] == 0
    assert tables["meja_1"]["status"] == "menunggu_makanan" and tables["meja_1"]["guests"] == 1
    assert tables["meja_1"]["box"] == [0.5, 0.5, 0.9, 0.9]  # normalized 0..1, for drawing the plan
    assert tables["meja_1"]["seated_seconds"] >= 5
    assert tables["meja_1"]["food_wait_seconds"] is None
    a.update(_det(1, 700, 700), t + 0.5, food=sv.Detections.empty())
    for i in range(1, 8):
        a.update(_det(1, 700, 700), t + i, food=_box(700, 650))
    assert {x["name"]: x for x in a.live_summary()["tables"]}["meja_1"]["status"] == "terisi"


def test_set_live_stores_table_list(tmp_path):
    a = _make(tmp_path)
    _sit(a, 1_700_000_000.0)
    a.storage.set_live(a.live_summary())
    raw = a.storage.conn.execute("SELECT tables_json FROM live_status WHERE id = 1").fetchone()[0]
    assert {x["name"] for x in json.loads(raw)} == {"meja_1", "meja_2"}


def test_plate_already_on_table_does_not_count(tmp_path):
    a = _make(tmp_path)
    t0 = 1_700_000_000.0
    for i in range(17):  # sits 8 s with a plate already there
        a.update(_det(1, 700, 700), t0 + i * 0.5, food=_box(700, 650))
    assert _wait(a) is None
    for i in range(4):  # plate cleared (gone longer than FOOD_GAP_SECONDS)
        a.update(_det(1, 700, 700), t0 + 9 + i, food=sv.Detections.empty())
    for i in range(6):  # a new plate arrives
        a.update(_det(1, 700, 700), t0 + 13 + i, food=_box(700, 650))
    assert _wait(a) is not None


def test_plate_hidden_by_arms_now_and_then_still_counts(tmp_path):
    """A5 12 Jul via the web demo: plates on meja_8 were missed every few rounds (arms, cutlery) and each miss
    restarted the 3 s check, so 'makanan datang' came ~1 min late. Short gaps (<= FOOD_GAP_SECONDS) are ignored."""
    a = _make(tmp_path)
    t = _sit(a, 1_700_000_000.0)
    a.update(_det(1, 700, 700), t + 0.5, food=sv.Detections.empty())  # no plate yet
    for i in range(2, 14):  # plate seen in every other round only
        a.update(_det(1, 700, 700), t + i * 0.5, food=_box(700, 650) if i % 2 == 0 else sv.Detections.empty())
    assert _wait(a) is not None


def test_waiter_overlap_marks_staff_and_skips_table_session(tmp_path):
    a = _make(tmp_path)
    t = 1_700_000_000.0
    for i in range(21):
        det = _det(1, 700, 700)
        a.update(det, t + i * 0.5, waiters=sv.Detections(xyxy=det.xyxy.copy(), confidence=np.array([0.9]),
                                                         class_id=np.array([0])))
    assert a.tracks[1].is_staff and not a.tracks[1].sitting
    assert not a.table_sessions
    a.update(sv.Detections.empty(), t + 30)
    row = a.storage.conn.execute("SELECT role, gender_est FROM visits").fetchone()
    assert row == ("staff", None)
    assert a.storage.conn.execute("SELECT COUNT(*) FROM visits WHERE role = 'customer'").fetchone()[0] == 0


def test_occasional_waiter_box_does_not_mark_guest_as_staff(tmp_path):
    # Live test 2026-11-17: guests in plain shirts got a 'waiter' box now and then (conf up to 0.87)
    a = _make(tmp_path)
    t = 1_700_000_000.0
    for i in range(20):
        det = _det(1, 700, 700)
        hit = i % 5 == 0  # waiter box on 4 of 20 detector rounds
        waiters = sv.Detections(xyxy=det.xyxy.copy(), confidence=np.array([0.9]), class_id=np.array([0])) \
            if hit else sv.Detections.empty()
        a.update(det, t + i * 0.5, waiters=waiters)
    assert not a.tracks[1].is_staff


def test_guest_passing_in_front_of_waiters_is_not_staff(tmp_path):
    """Walking past the counter, a guest's box overlaps the waiters behind it for a moment: not enough to be staff."""
    a = _make(tmp_path)
    a.cfg.staff_waiter_hits = 10
    t = 1_700_000_000.0
    for i in range(30):
        det = _det(1, 700, 700)
        waiters = sv.Detections(xyxy=det.xyxy.copy(), confidence=np.array([0.9]), class_id=np.array([0])) \
            if i < 10 else sv.Detections.empty()  # 10 rounds in front of the counter, then away from it
        a.update(det, t + i * 0.25, waiters=waiters)
    assert not a.tracks[1].is_staff


def test_guest_mistaken_for_waiter_while_walking_becomes_guest_again(tmp_path):
    """Dark jacket: the model says 'waiter' for a few seconds (shorter than WAITER_LOCK_SECONDS), then never again
    while the guest sits. The share of waiter rounds over the whole visit decides, so the visit ends as a customer."""
    a = _make(tmp_path)
    a.cfg.staff_waiter_hits = 10
    t = 1_700_000_000.0
    for i in range(80):
        det = _det(1, 700, 700)
        waiters = sv.Detections(xyxy=det.xyxy.copy(), confidence=np.array([0.9]), class_id=np.array([0])) \
            if i < 14 else sv.Detections.empty()  # 3.5 s
        a.update(det, t + i * 0.25, waiters=waiters)
    assert not a.tracks[1].is_staff
    a.update(sv.Detections.empty(), t + 60)
    assert a.storage.conn.execute("SELECT role FROM visits").fetchone() == ("customer",)


def test_walking_between_tables_marks_staff(tmp_path):
    a = _make(tmp_path)
    t = 1_700_000_000.0
    for i, x in enumerate([700, 700, 700, 200, 200, 200]):  # stops 2 s at meja_1, then 2 s at meja_2 (staff_min_tables=2)
        a.update(_det(1, x, 700), t + i)
    assert a.tracks[1].is_staff


def test_waiter_box_goes_to_the_waiter_not_the_seated_guest_behind(tmp_path):
    """Baba Bistro A5 12 Jul (2026-11-26): a waiter standing in front of a seated guest. Both person boxes overlap the
    one 'waiter' box; only the best-fitting person gets it, so the guest is not turned into staff."""
    a = _make(tmp_path)
    t = 1_700_000_000.0
    for i in range(20):
        guest, waiter = _det(1, 700, 700), _det(2, 720, 690)  # person boxes IoU ~0.55
        w = sv.Detections(xyxy=waiter.xyxy.copy(), confidence=np.array([0.9]), class_id=np.array([0]))
        a.update(sv.Detections.merge([guest, waiter]), t + i * 0.5, waiters=w)
    assert a.tracks[2].is_staff
    assert not a.tracks[1].is_staff


def test_waiter_box_on_the_upper_body_still_counts(tmp_path):
    """The waiter detector often boxes only the upper body (apron, shirt): IoU with the full person box is low,
    but the waiter box lies inside that person's box."""
    a = _make(tmp_path)
    t = 1_700_000_000.0
    for i in range(20):
        det = _det(2, 300, 300)
        x1, y1, x2, y2 = det.xyxy[0]
        upper = np.array([[x1, y1, x2, y1 + 0.35 * (y2 - y1)]])  # IoU 0.35 with the person box
        a.update(det, t + i * 0.5, waiters=sv.Detections(xyxy=upper, confidence=np.array([0.9]), class_id=np.array([0])))
    assert a.tracks[2].is_staff


def test_seated_guest_moving_to_another_table_is_not_staff(tmp_path):
    """A seated guest whose box jumps to a neighbouring (overlapping) table is still a guest: table stops count
    toward staff only for people who never sat (2026-11-26, A5: a guest in a white shirt became 'staff')."""
    a = _make(tmp_path)
    t = _sit(a, 1_700_000_000.0, seconds=GUEST_SAT_SECONDS + 1)  # really seated at meja_1
    for i in range(1, 9):  # 4 s at meja_2 (staff_min_tables = 2 in _make)
        a.update(_det(1, 200, 700), t + i * 0.5)
    assert not a.tracks[1].is_staff


def test_waiter_taking_orders_at_tables_is_still_staff(tmp_path):
    """Standing at a table for an order (longer than sitting_min_seconds) is not 'has sat': the waiter still becomes
    staff by visiting tables (2026-11-26 night test, A5: polo waiters at meja_1 / meja_9 stayed 'tamu')."""
    a = _make(tmp_path)
    t = 1_700_000_000.0
    for i in range(16):  # 8 s at meja_1: past sitting_min_seconds (5)
        a.update(_det(1, 700, 700), t + i * 0.5)
    for i in range(16):  # 8 s at meja_2 (staff_min_tables = 2 in _make)
        a.update(_det(1, 200, 700), t + 8 + i * 0.5)
    assert a.tracks[1].is_staff


def test_gender_goes_to_visit_for_customers(tmp_path):
    a = _make(tmp_path)
    a.gender_lookup = lambda tid: ("female", 0.91)
    a.age_lookup = lambda tid: ("anak", 0.7)
    t = 1_700_000_000.0
    for i in range(10):
        a.update(_det(1, 700, 700), t + i * 0.5)
    a.update(sv.Detections.empty(), t + 20)
    assert a.storage.conn.execute("SELECT role, gender_est, gender_conf, age_est, age_conf FROM visits").fetchone() \
        == ("customer", "female", 0.91, "anak", 0.7)


def test_staff_by_table_count_off_when_zero(tmp_path):
    a = _make(tmp_path)
    a.cfg.staff_min_tables = 0  # 0 = never mark someone as staff for visiting many tables
    t = 1_700_000_000.0
    for i, x in enumerate([700, 700, 200, 200, 700, 700]):
        a.update(_det(1, x, 700), t + i)
    assert not a.tracks[1].is_staff

def test_id_switch_is_relinked_into_one_visit(tmp_path):
    a = _make(tmp_path)
    a.gender_lookup = lambda tid: ("male", 0.8) if tid == 1 else (None, None)
    a.age_lookup = lambda tid: ("lansia", 0.7) if tid == 1 else (None, None)
    t = 1_700_000_000.0
    for i in range(10):
        a.update(_det(1, 700, 700), t + i * 0.5)
    for i in range(10):  # tracker lost ID 1 and gave the same person ID 2, a few pixels away
        a.update(_det(2, 710, 705), t + 6 + i * 0.5)
    a.update(sv.Detections.empty(), t + 30)
    rows = a.storage.conn.execute("SELECT entered_at, exited_at, gender_est, age_est FROM visits").fetchall()
    assert len(rows) == 1 and rows[0][2:] == ("male", "lansia")


def test_returning_id_takes_its_state_back(tmp_path):
    # Live test 2026-11-17: ID 2 dropped for 0.2 s, ID 5 got its state, then ID 2 came back as a "new" person (0 mnt)
    a = _make(tmp_path)
    t = 1_700_000_000.0
    for i in range(20):
        a.update(_det(1, 700, 700), t + i * 0.5)
    a.update(_det(2, 705, 700), t + 10.1)  # ID 1 flickers out, ID 2 borrows its state
    both = sv.Detections.merge([_det(1, 700, 700), _det(2, 705, 700)])
    a.update(both, t + 10.2)  # ID 1 is back while ID 2 is still there
    assert a.tracks[1].first_t == t
    assert a.tracks[2].first_t == t + 10.1


def test_far_new_id_is_a_new_person(tmp_path):
    a = _make(tmp_path)
    t = 1_700_000_000.0
    for i in range(6):
        a.update(_det(1, 700, 700), t + i * 0.5)
    for i in range(6):
        a.update(_det(2, 100, 300), t + 3 + i * 0.5)
    a.update(sv.Detections.empty(), t + 30)
    assert a.storage.conn.execute("SELECT COUNT(*) FROM visits").fetchone()[0] == 2


def test_table_cleaned_time_after_guests_leave_with_plates(tmp_path):
    # R14: guests leave at ~t+8, leftover plate stays, a waiter clears it at ~t+40 -> about 30 s to clean
    a = _make(tmp_path)
    t = _sit(a, 1_700_000_000.0)
    for i in range(1, 8):
        a.update(_det(1, 700, 700), t + i, food=_box(700, 650))
    left = t + 7
    for i in range(1, 33):  # nobody seated, plate still on the table
        a.update(sv.Detections.empty(), left + i, food=_box(700, 650))
    for i in range(33, 40):  # cleared
        a.update(sv.Detections.empty(), left + i, food=sv.Detections.empty())
    row = a.storage.conn.execute("SELECT cleaned_at, clean_seconds FROM table_sessions").fetchone()
    assert row[0] is not None and 28 <= row[1] <= 36  # left = last seen seated (track ends ~3 s later)


def test_no_clean_time_when_no_plate_was_left(tmp_path):
    a = _make(tmp_path)
    t = _sit(a, 1_700_000_000.0)
    for i in range(1, 30):
        a.update(sv.Detections.empty(), t + i, food=sv.Detections.empty())
    assert a.storage.conn.execute("SELECT clean_seconds FROM table_sessions").fetchone()[0] is None


def _project_waiter_rule(a):
    import yaml
    cfg = yaml.safe_load(open("configs/detection.yaml"))["analytics"]
    a.cfg.staff_waiter_hits, a.cfg.staff_waiter_ratio = cfg["staff_waiter_hits"], cfg["staff_waiter_ratio"]


def test_waiter_walking_past_for_two_seconds_is_staff_with_project_config(tmp_path):
    """Baba Bistro (12 Jul test clips): waiters cross the room in 2-4 s and the model boxes them on 98% of frames.
    With ~4 detector rounds/s (12 FPS cap, every 3rd frame) a 2 s pass is 8 rounds: that must be enough."""
    a = _make(tmp_path)
    _project_waiter_rule(a)
    t = 1_700_000_000.0
    for i in range(8):
        det = _det(1, 300 + 40 * i, 700)
        a.update(det, t + i * 0.25, waiters=sv.Detections(xyxy=det.xyxy.copy(), confidence=np.array([0.9]),
                                                          class_id=np.array([0])))
    assert a.tracks[1].is_staff


def test_guest_with_stray_waiter_boxes_stays_guest_with_project_config(tmp_path):
    """Same clips: guests got a waiter box on 14% of frames. One stray box every 7 rounds must not make staff."""
    a = _make(tmp_path)
    _project_waiter_rule(a)
    t = 1_700_000_000.0
    for i in range(40):
        det = _det(1, 700, 700)
        waiters = sv.Detections(xyxy=det.xyxy.copy(), confidence=np.array([0.9]), class_id=np.array([0])) \
            if i % 7 == 0 else sv.Detections.empty()
        a.update(det, t + i * 0.25, waiters=waiters)
        assert not a.tracks[1].is_staff, f"round {i}"


def _waiter_at(tid: int, x: float, y: float):
    det = _det(tid, x, y)
    return det, sv.Detections(xyxy=det.xyxy.copy(), confidence=np.array([0.9]), class_id=np.array([0]))


def test_staff_absent_seconds_counts_only_while_guests_sit(tmp_path):
    """R19: seconds without any staff in view while guests are seated; 0 again as soon as a waiter shows up."""
    a = _make(tmp_path)
    t0 = 1_700_000_000.0
    for i in range(0, 201):  # guest seated for 400 s, no staff
        a.update(_det(1, 700, 700), t0 + i * 2)
    absent = a.live_summary()["counts"]["staff_absent_seconds"]
    assert 380 <= absent <= 400
    for i in range(1, 7):
        w, boxes = _waiter_at(2, 300, 300)
        a.update(sv.Detections.merge([_det(1, 700, 700), w]), t0 + 400 + i * 0.5, waiters=boxes)
    assert a.live_summary()["counts"]["staff_absent_seconds"] == 0
    assert a.live_summary()["counts"]["staff_now"] == 1


def test_staff_absent_seconds_is_zero_without_guests(tmp_path):
    a = _make(tmp_path)
    a.update(sv.Detections.empty(), 1_700_000_000.0)
    a.update(sv.Detections.empty(), 1_700_000_600.0)
    assert a.live_summary()["counts"]["staff_absent_seconds"] == 0


def test_draw_colors_person_box_by_role(tmp_path):
    """Live video: waiter box purple, guest box green (user 2026-11-26: plain blue boxes were confusing)."""
    a = _make(tmp_path)
    t = 1_700_000_000.0
    a.update(_det(1, 300, 300), t)
    a.tracks[1].is_staff = True
    a.update(_det(2, 700, 300), t)
    img = a.draw(np.zeros((H, W, 3), np.uint8), sv.Detections.merge([_det(1, 300, 300), _det(2, 700, 300)]))
    assert tuple(img[200, 300 - 40]) == STAFF_COLOR  # left edge of each box
    assert tuple(img[200, 700 - 40]) == GUEST_COLOR
    plain = a.draw(np.zeros((H, W, 3), np.uint8), _det(2, 700, 300), roles=False)  # kitchen / parking
    assert not plain[200, 700 - 40].any()


def test_waiter_seen_for_5_seconds_stays_waiter(tmp_path):
    """User 2026-11-26: once the model calls someone 'waiter' in >= 80% of rounds for WAITER_LOCK_SECONDS, the
    label is locked for the rest of the visit, even when the waiter box is lost later (back turned, behind a guest)."""
    a = _make(tmp_path)
    t = 1_700_000_000.0
    for i in range(80):  # 20 s, detector round every 0.25 s
        det = _det(1, 500, 300)
        waiters = sv.Detections(xyxy=det.xyxy.copy(), confidence=np.array([0.9]), class_id=np.array([0])) \
            if i <= WAITER_LOCK_SECONDS * 4 else sv.Detections.empty()  # waiter box only for the first 5 s
        a.update(det, t + i * 0.25, waiters=waiters)
    assert a.tracks[1].is_staff


def test_food_has_its_own_lower_confidence(monkeypatch):
    """Plates already on the table scored 0.15-0.35 (A5 12 Jul: 220 of 898 plates were dropped at 0.35); waiters
    and tables keep restaurant_conf."""
    from rcis import restaurant
    from rcis.config.settings import ModelsConfig
    raw = sv.Detections(xyxy=np.array([[0, 0, 10, 10]] * 4, dtype=float),
                        confidence=np.array([0.25, 0.15, 0.25, 0.5]), class_id=np.array([0, 0, 1, 1]))
    monkeypatch.setattr(restaurant.sv.Detections, "from_ultralytics", staticmethod(lambda r: raw))
    d = restaurant.RestaurantDetector.__new__(restaurant.RestaurantDetector)
    d.cfg = ModelsConfig(restaurant_conf=0.35, food_conf=0.20)
    d._model = lambda *a, **k: [None]
    d.imgsz, d.device = 960, "cpu"
    d._food_ids, d._waiter_ids, d._table_ids = [0], [1], [2]
    food, waiters, _ = d.detect(np.zeros((10, 10, 3), np.uint8))
    assert food.confidence.tolist() == [0.25]
    assert waiters.confidence.tolist() == [0.5]


def test_waiter_has_its_own_higher_confidence(monkeypatch):
    """A5 12 Jul: a guest in a long dress got 'waiter' boxes of 0.38-0.46; real waiters scored < 0.5 in 7 of 889
    rounds (0.8%). Waiters need waiter_conf (0.5), tables keep restaurant_conf, plates food_conf."""
    from rcis import restaurant
    from rcis.config.settings import ModelsConfig
    raw = sv.Detections(xyxy=np.array([[0, 0, 10, 10]] * 3, dtype=float),
                        confidence=np.array([0.45, 0.6, 0.4]), class_id=np.array([1, 1, 2]))
    monkeypatch.setattr(restaurant.sv.Detections, "from_ultralytics", staticmethod(lambda r: raw))
    d = restaurant.RestaurantDetector.__new__(restaurant.RestaurantDetector)
    d.cfg = ModelsConfig(restaurant_conf=0.35, food_conf=0.20, waiter_conf=0.5)
    d._model = lambda *a, **k: [None]
    d.imgsz, d.device = 960, "cpu"
    d._food_ids, d._waiter_ids, d._table_ids = [0], [1], [2]
    _, waiters, tables = d.detect(np.zeros((10, 10, 3), np.uint8))
    assert waiters.confidence.tolist() == [0.6]
    assert tables.confidence.tolist() == [0.4]


def test_guest_squeezed_against_a_waiter_does_not_become_staff(tmp_path):
    """A5 12 Jul 12:00:45: a guest stood pressed to a waiter at the bar for ~15 s; the waiter box and even the
    track IDs jumped between the two, and she was locked as PELAYAN. Rounds where a person's box heavily overlaps
    someone else's never lock anyone as staff; once she stands alone without the box she is a guest again."""
    a = _make(tmp_path)
    t = 1_700_000_000.0
    for i in range(40):  # 10 s squeezed, detector round every 0.25 s
        guest, waiter = _det(1, 300, 300), _det(2, 330, 300)  # IoU 0.45
        w = sv.Detections(xyxy=guest.xyxy.copy(), confidence=np.array([0.9]), class_id=np.array([0]))
        a.update(sv.Detections.merge([guest, waiter]), t + i * 0.25, waiters=w)
    assert not a.tracks[1].staff_place  # not locked
    for i in range(40, 100):  # 15 s alone at the bar, no waiter box
        a.update(_det(1, 300, 300), t + i * 0.25, waiters=sv.Detections.empty())
    assert not a.tracks[1].is_staff


def test_standing_at_a_table_for_a_few_seconds_is_not_seated(tmp_path):
    """'Menunggu makanan' only once a guest really sits: touching a table < sitting_min_seconds (20) opens nothing."""
    a = _make(tmp_path)
    a.cfg.sitting_min_seconds = AnalyticsConfig().sitting_min_seconds
    t = 1_700_000_000.0
    for i in range(30):  # 15 s next to meja_1
        a.update(_det(1, 700, 700), t + i * 0.5)
    assert not a.tracks[1].sitting
    assert a.storage.conn.execute("SELECT COUNT(*) FROM table_sessions").fetchone() == (0,)
    for i in range(30, 50):  # 25 s in total
        a.update(_det(1, 700, 700), t + i * 0.5)
    assert a.tracks[1].sitting


def test_waiter_hidden_behind_a_guest_does_not_turn_the_guest_into_staff(tmp_path):
    """A5 12 Jul 12:00:37 (web demo): a waiter walked behind a standing guest; only the guest's person box was left,
    the waiter box (0.9) of the hidden waiter landed on her for seconds and she was locked as PELAYAN. A 'waiter' box
    on someone who now covers a staff member that just disappeared belongs to that staff member."""
    a = _make(tmp_path)
    t = 1_700_000_000.0
    for i in range(4):  # waiter (staff) and guest side by side, waiter box on the waiter
        guest, waiter = _det(1, 300, 300), _det(2, 330, 300)
        w = sv.Detections(xyxy=waiter.xyxy.copy(), confidence=np.array([0.9]), class_id=np.array([0]))
        a.update(sv.Detections.merge([guest, waiter]), t + i * 0.5, waiters=w)
        a.tracks[2].staff_place = True
    for i in range(4, 20):  # waiter hidden behind the guest for 8 s: one person box left, waiter box on it
        guest = _det(1, 310, 300)
        w = sv.Detections(xyxy=_det(2, 325, 300).xyxy, confidence=np.array([0.9]), class_id=np.array([0]))
        a.update(guest, t + i * 0.5, waiters=w)
    assert not a.tracks[1].is_staff


def test_staff_behind_the_bar_does_not_stop_the_no_staff_timer(tmp_path):
    """R19 (user 28 Nov): 'no waiter' = no staff in the dining area; a barista behind the bar is not serving tables."""
    a = _make(tmp_path, "  - {name: bar, kind: staff, polygon: [[0.0, 0.0], [0.3, 0.0], [0.3, 0.3], [0.0, 0.3]]}\n")
    t0 = 1_700_000_000.0
    for i in range(0, 201):  # guest seated 400 s, barista stays behind the bar the whole time
        a.update(sv.Detections.merge([_det(1, 700, 700), _det(2, 150, 250)]), t0 + i * 2)
    assert a.tracks[2].is_staff
    assert 380 <= a.live_summary()["counts"]["staff_absent_seconds"] <= 400
    for i in range(1, 7):  # the barista walks out to the tables: the timer stops
        a.update(sv.Detections.merge([_det(1, 700, 700), _det(2, 450, 700)]), t0 + 400 + i * 0.5)
    assert a.live_summary()["counts"]["staff_absent_seconds"] == 0


def _food(cx: float, cy: float, w: float, h: float, conf: float) -> sv.Detections:
    return sv.Detections(xyxy=np.array([[cx - w / 2, cy - h / 2, cx + w / 2, cy + h / 2]], dtype=float),
                         confidence=np.array([conf]), class_id=np.array([0]))


def _make_arrival(tmp_path) -> RestaurantAnalytics:
    """Production food-arrival rule (17 Des, 20 Jul A5 clip): wide box, conf >= 0.35, stays 60 s."""
    y = tmp_path / "zones.yaml"
    y.write_text("coordinate_format: normalized\nzones:\n"
                 "  - {name: meja_1, kind: table, polygon: [[0.5, 0.5], [0.9, 0.5], [0.9, 0.9], [0.5, 0.9]]}\n")
    cfg = AnalyticsConfig(sitting_min_seconds=5, visit_timeout_seconds=3, staff_min_tables=2)
    zones, line = load_zones(y, W, H)
    return RestaurantAnalytics(cfg, (W, H), zones, line, memory_storage())


def _serve(a, t, food, seconds):
    a.update(_det(1, 700, 700), t + 0.5, food=sv.Detections.empty())
    for i in range(1, seconds + 1):
        a.update(_det(1, 700, 700), t + i, food=food)


def test_drink_glass_is_not_food(tmp_path):
    # a tall-narrow box (glass / bottle) on the table for 2 minutes: no "food arrived"
    a = _make_arrival(tmp_path)
    t = _sit(a, 1_700_000_000.0)
    _serve(a, t, _food(700, 650, 20, 50, 0.9), 120)
    assert _wait(a) is None


def test_unsure_wide_box_is_not_food(tmp_path):
    # hands / napkins scored 0.20-0.30 as plate_food on 20 Jul: below the arrival confidence
    a = _make_arrival(tmp_path)
    t = _sit(a, 1_700_000_000.0)
    _serve(a, t, _food(700, 650, 60, 30, 0.25), 120)
    assert _wait(a) is None


def test_wide_plate_counts_after_a_minute_from_first_seen(tmp_path):
    a = _make_arrival(tmp_path)
    t = _sit(a, 1_700_000_000.0)
    _serve(a, t, _food(700, 650, 60, 30, 0.6), 30)
    assert _wait(a) is None  # 30 s on the table: not yet
    for i in range(31, 70):
        a.update(_det(1, 700, 700), t + i, food=_food(700, 650, 60, 30, 0.6))
    assert 8 <= _wait(a) <= 10  # arrival = when the plate was first seen (t+1), not when confirmed
