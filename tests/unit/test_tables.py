"""Auto-detected tables: refresh, area names, sitting, party size and food wait without drawing tables."""

from __future__ import annotations

import numpy as np
import supervision as sv

from rcis.analytics import RestaurantAnalytics, area_name
from rcis.config.settings import AnalyticsConfig
from memdb import memory_storage

W, H = 1000, 1000
T0 = 1_700_000_000.0


def _box(cx: float, cy: float, w: float, h: float) -> list:
    return [cx - w / 2, cy - h / 2, cx + w / 2, cy + h / 2]


def _table(cx: float = 700, cy: float = 650, w: float = 200, h: float = 120) -> sv.Detections:
    return sv.Detections(xyxy=np.array([_box(cx, cy, w, h)], dtype=float), confidence=np.array([0.8]),
                         class_id=np.array([1]))


def _people(*people) -> sv.Detections:
    """(track_id, foot_x, foot_y) tuples -> person boxes whose bottom-center is the footpoint."""
    return sv.Detections(
        xyxy=np.array([[x - 40, y - 200, x + 40, y] for _, x, y in people], dtype=float),
        confidence=np.full(len(people), 0.9), class_id=np.zeros(len(people), dtype=int),
        tracker_id=np.array([tid for tid, _, _ in people]),
    )


def _make(tmp_path, **cfg) -> RestaurantAnalytics:
    base = dict(sitting_min_seconds=30, visit_timeout_seconds=3,
                table_merge_gap_seconds=120, food_confirm_seconds=2,
                food_arrival_seconds=2, food_min_aspect=1.0)
    return RestaurantAnalytics(AnalyticsConfig(**{**base, **cfg}), (W, H), [], [], memory_storage())


def _feed_tables(a: RestaurantAnalytics, t0: float, n: int = 5, tables: sv.Detections | None = None) -> float:
    for i in range(n):
        a.update(sv.Detections.empty(), t0 + i, tables=_table() if tables is None else tables)
    return t0 + n


def _stay(a: RestaurantAnalytics, t0: float, seconds: float, *people, **kw) -> float:
    for i in range(int(seconds * 2) + 1):
        a.update(_people(*people), t0 + i * 0.5, **kw)
    return t0 + seconds


def _session(a: RestaurantAnalytics):
    return a.storage.conn.execute("SELECT area, party_size, wait_seconds, left_at FROM table_sessions").fetchone()


def test_area_name():
    assert area_name(100, 900, W, H, [3, 3]) == "depan-kiri"
    assert area_name(500, 500, W, H, [3, 3]) == "tengah-tengah"
    assert area_name(900, 100, W, H, [2, 2]) == "belakang-kanan"
    assert area_name(500, 500, W, H, [1, 1]) == "ruangan"
    assert area_name(100, 500, W, H, [1, 3]) == "kiri"


def test_tables_appear_after_five_rounds(tmp_path):
    a = _make(tmp_path)
    _feed_tables(a, T0, n=4)
    assert a.tables == {}
    _feed_tables(a, T0 + 4, n=1)
    assert list(a.tables) == ["meja_1"]
    assert "meja_1" in [z.name for z in a.zones]


def test_sit_at_detected_table_opens_session_with_area(tmp_path):
    a = _make(tmp_path)
    t = _feed_tables(a, T0)
    t = _stay(a, t, 31, (1, 700, 700))  # seated beside the table, feet inside the widened table box
    assert "meja_1" in a.table_sessions
    a.finalize(t + 1)
    assert _session(a)[0] == "ruangan"


def test_area_follows_area_grid(tmp_path):
    a = _make(tmp_path, area_grid=[3, 3])
    t = _feed_tables(a, T0, tables=_table(150, 850))
    _stay(a, t, 31, (1, 150, 880))
    a.finalize(t + 40)
    assert _session(a)[0] == "depan-kiri"


def test_party_size_is_max_simultaneous_sitters(tmp_path):
    a = _make(tmp_path)
    t = _feed_tables(a, T0)
    t = _stay(a, t, 31, (1, 640, 700), (2, 700, 700))
    t = _stay(a, t, 31, (1, 640, 700), (2, 700, 700), (3, 760, 700))
    live = a.live_summary()
    assert live["tables_occupied"] == 1 and live["tables_waiting_food"] == 1
    t = _stay(a, t, 10, (1, 640, 700))
    a.update(sv.Detections.empty(), t + 125)  # table empty longer than table_merge_gap_seconds
    area, party, _, left_at = _session(a)
    assert party == 3 and left_at is not None


def test_lost_id_of_a_guest_who_came_back_under_a_new_id_is_not_counted_twice(tmp_path):
    # 12 Jul replay: 2 guests at meja_8, one lost his tracker ID and came back as a new ID (no relink);
    # the old ID was still "sitting" (kept until visit_timeout) -> party 3 instead of 2.
    a = _make(tmp_path, visit_timeout_seconds=60)
    t = _feed_tables(a, T0)
    t = _stay(a, t, 31, (1, 640, 700), (2, 700, 700))
    t = _stay(a, t, 5, (1, 640, 700))  # ID 2 lost (occluded) longer than a relink allows
    t = _stay(a, t, 31, (1, 640, 700), (5, 770, 690))  # the same guest comes back as ID 5, moved a bit
    a.update(sv.Detections.empty(), t + 125)
    assert _session(a)[1] == 2


def test_one_guest_with_two_ids_on_one_body_is_one_person(tmp_path):
    # 12 Jul replay (meja_8): one seated guest got two boxes at once (whole body ID 26, legs-hidden-by-table ID 81),
    # then the tracker swapped between them every second -> party 3 instead of 2.
    a = _make(tmp_path, visit_timeout_seconds=60)
    t = _feed_tables(a, T0)
    guest, whole, cut = [560, 500, 640, 700], [690, 500, 780, 700], [692, 502, 755, 615]

    def frame(t, *boxes):
        a.update(sv.Detections(xyxy=np.array([b for _, b in boxes], dtype=float), confidence=np.full(len(boxes), 0.9),
                               class_id=np.zeros(len(boxes), dtype=int), tracker_id=np.array([k for k, _ in boxes])), t)

    for i in range(80):  # 40 s: both boxes at once
        frame(t + i * 0.5, (3, guest), (26, whole), (81, cut))
    for i in range(80, 160):  # 40 s: the tracker swaps between them every second
        frame(t + i * 0.5, (3, guest), (26, whole) if (i // 2) % 2 == 0 else (81, cut))
    a.update(sv.Detections.empty(), t + 80 + 125)
    assert _session(a)[1] == 2


def test_guest_state_handed_to_someone_away_from_the_table_does_not_count_there(tmp_path):
    # 12 Jul replay (meja_8): the guest's extra ID 81 was relinked to a person far behind (ID 87, feet outside the
    # table) while the guest went on as ID 26; 87 kept "sitting at meja_8" for the zone grace -> party 3 instead of 2.
    a = _make(tmp_path, visit_timeout_seconds=60)
    t = _feed_tables(a, T0)
    guest, whole, cut, far = [560, 500, 640, 700], [690, 500, 780, 700], [692, 502, 755, 615], [765, 385, 795, 470]

    def frame(t, *boxes):
        a.update(sv.Detections(xyxy=np.array([b for _, b in boxes], dtype=float), confidence=np.full(len(boxes), 0.9),
                               class_id=np.zeros(len(boxes), dtype=int), tracker_id=np.array([k for k, _ in boxes])), t)

    for i in range(80):
        frame(t + i * 0.5, (3, guest), (26, whole), (81, cut))
    for i in range(80, 83):  # 81 gone; 1.5 s later a new ID far behind the table takes its state (zone grace 2 s)
        frame(t + i * 0.5, (3, guest), (26, whole))
    frame(t + 41.5, (3, guest), (26, whole), (87, far))
    for i in range(84, 120):
        frame(t + i * 0.5, (3, guest), (26, whole))
    a.update(sv.Detections.empty(), t + 60 + 125)
    assert _session(a)[1] == 2


def test_waiter_does_not_count_in_party_size(tmp_path):
    a = _make(tmp_path)
    t = _feed_tables(a, T0)
    waiter_box = _people((3, 700, 690)).xyxy.copy()
    waiters = sv.Detections(xyxy=waiter_box, confidence=np.array([0.9]), class_id=np.array([0]))
    t = _stay(a, t, 31, (1, 640, 700), (2, 760, 700), (3, 700, 690), waiters=waiters)
    assert a.tracks[3].is_staff
    a.update(sv.Detections.empty(), t + 130)
    assert _session(a)[1] == 2


def test_occupied_table_survives_refresh_without_detection(tmp_path):
    a = _make(tmp_path, table_refresh_seconds=60)
    t = _feed_tables(a, T0)
    t = _stay(a, t, 31, (1, 700, 700))
    # people now cover the table, so the model stops seeing it; the refresh must not drop an occupied table
    for i in range(5):
        a.update(_people((1, 700, 700)), T0 + 70 + i, tables=sv.Detections.empty())
    assert "meja_1" in a.tables and "meja_1" in a.table_sessions


def test_moved_table_gets_new_name(tmp_path):
    a = _make(tmp_path, table_refresh_seconds=60)
    _feed_tables(a, T0)
    _feed_tables(a, T0 + 70, tables=_table(200, 300))  # empty table pushed to the other side of the room
    assert list(a.tables) == ["meja_2"]
    assert "meja_1" not in [z.name for z in a.zones]


def test_food_wait_with_detected_table(tmp_path):
    a = _make(tmp_path)
    t = _feed_tables(a, T0)
    t = _stay(a, t, 31, (1, 700, 700))
    a.update(_people((1, 700, 700)), t + 0.5, food=sv.Detections.empty())  # a round with no plate yet
    for i in range(1, 6):  # plate on the table, stays
        a.update(_people((1, 700, 700)), t + i, food=_table(700, 640, 60, 40))
    wait = _session(a)[2]
    assert wait is not None and 30 <= wait <= 40


def test_plate_served_before_the_session_opens_still_counts(tmp_path):
    # Social Monkey gold set: food came 3-7 s after the guests sat, before sitting_min_seconds opened the
    # session; it was taken for a plate already on the table and never counted (M4 0/2).
    a = _make(tmp_path)
    t = _feed_tables(a, T0)
    t = _stay(a, t, 5, (1, 700, 700), food=sv.Detections.empty())
    t = _stay(a, t, 31, (1, 700, 700), food=_table(700, 640, 60, 40))
    wait = _session(a)[2]
    assert wait is not None and 4 <= wait <= 10


def test_plate_already_on_detected_table_does_not_count(tmp_path):
    a = _make(tmp_path)
    t = _feed_tables(a, T0)
    t = _stay(a, t, 31, (1, 700, 700), food=_table(700, 640, 60, 40))  # plate there since before seating
    assert _session(a)[2] is None


def test_restaurant_detector_splits_food_waiters_tables(tmp_path, monkeypatch):
    import ultralytics
    from rcis.config.settings import ModelsConfig
    from rcis.restaurant import RestaurantDetector

    class FakeYOLO:
        names = {0: "waiter", 1: "table", 2: "plate_food"}

        def __init__(self, path, task=None):
            pass

        def __call__(self, *a, **kw):
            return [None]

    weights = tmp_path / "restaurant_detector.pt"
    weights.write_bytes(b"x")
    monkeypatch.setattr(ultralytics, "YOLO", FakeYOLO)
    det = sv.Detections(xyxy=np.array([_box(1, 1, 2, 2)] * 3, dtype=float), confidence=np.full(3, 0.9),
                        class_id=np.array([0, 1, 2]))
    monkeypatch.setattr(sv.Detections, "from_ultralytics", staticmethod(lambda r: det))
    rd = RestaurantDetector(ModelsConfig(restaurant_path=str(weights)), "cpu")
    food, waiters, tables = rd.detect(np.zeros((10, 10, 3), np.uint8))
    assert rd.available and list(food.class_id) == [2] and list(waiters.class_id) == [0] and list(tables.class_id) == [1]


def test_refresh_of_a_busy_window_is_fast(tmp_path):
    """300 s at ~10 analysed FPS with the detector every 3rd frame = ~1000 rounds; the refresh runs in the
    frame loop, so it must not stall the live video."""
    import time

    a = _make(tmp_path, table_refresh_seconds=1e9)
    a.tables = {"meja_0": {"box": np.array(_box(50, 50, 40, 40)), "area": "ruangan"}}  # skip the 5-round bootstrap
    rng = np.random.default_rng(0)
    centers = [(150 + 100 * (i % 8), 300 + 300 * (i // 8)) for i in range(8)]
    for _ in range(1000):
        a._table_rounds.append(np.array([_box(cx + rng.normal(0, 2), cy + rng.normal(0, 2), 80, 60) for cx, cy in centers]))
    # CPU time of this process, not wall time: other busy apps on the Mac no longer fail the test (issue #9)
    t0 = time.process_time()
    a._refresh_tables(T0)
    assert time.process_time() - t0 < 0.5
    assert len(a.tables) == 8


def test_guest_with_jittery_feet_is_seated_after_touching_table(tmp_path):
    """Seated guests' footpoints jump around (legs hidden under the table): the person box touching the
    table for sitting_min_seconds is enough, without being perfectly still."""
    a = _make(tmp_path, sitting_min_seconds=5)
    t = _feed_tables(a, T0)
    rng = np.random.default_rng(0)
    for i in range(14):  # 7 s; feet jump in and out of the widened table box (y 560-740) and sway left/right
        a.update(_people((1, 700 + rng.uniform(-40, 40), rng.uniform(690, 820))), t + i * 0.5)
    assert "meja_1" in a.table_sessions


def test_walking_past_table_is_not_seated(tmp_path):
    a = _make(tmp_path, sitting_min_seconds=5)
    t = _feed_tables(a, T0)
    for i in range(6):  # 3 s through the table, then gone
        a.update(_people((1, 550 + 50 * i, 700)), t + i * 0.5)
    a.update(sv.Detections.empty(), t + 10)
    assert a.table_sessions == {}


def _two_tables() -> sv.Detections:
    return sv.Detections(xyxy=np.array([_box(500, 500, 200, 120), _box(760, 500, 200, 120)], dtype=float),
                         confidence=np.array([0.8, 0.8]), class_id=np.array([1, 1]))


def test_person_between_two_tables_sits_only_at_the_closer_one(tmp_path):
    """Widened table boxes overlap: one guest must not open a session at both tables."""
    a = _make(tmp_path, sitting_min_seconds=5)
    t = _feed_tables(a, T0, tables=_two_tables())
    assert len(a.tables) == 2
    _stay(a, t, 7, (1, 640, 500))  # box x 600-680: covers the right table more than the left one
    assert len(a.table_sessions) == 1


def test_guest_walking_past_tables_is_not_staff(tmp_path):
    """Walking through three table zones on the way in is not a waiter's round (stays < 2 s at each)."""
    a = _make(tmp_path, staff_min_tables=3)
    tables = sv.Detections(xyxy=np.array([_box(x, 500, 200, 120) for x in (250, 550, 850)], dtype=float),
                           confidence=np.array([0.8] * 3), class_id=np.array([1] * 3))
    t = _feed_tables(a, T0, tables=tables)
    for i in range(12):  # 150 px/s past all three tables
        a.update(_people((1, 150 + 75 * i, 500)), t + i * 0.5)
    assert not a.tracks[1].is_staff



def test_newcomer_does_not_inherit_a_long_lost_track(tmp_path):
    """A waiter left the view 10 s ago; a guest appearing near that spot is a new person, not the waiter."""
    a = _make(tmp_path, visit_timeout_seconds=20, relink_max_distance=0.3)
    a.update(_people((1, 500, 500)), T0)
    a.tracks[1].staff_place = True  # e.g. came out of the kitchen
    a.update(_people((1, 500, 500)), T0 + 0.5)
    a.update(_people((2, 560, 500)), T0 + 10)
    assert not a.tracks[2].is_staff
    a.update(_people((3, 590, 500)), T0 + 11)  # ID switch right after losing #2 still relinks (same person)
    assert 2 not in a.tracks and 3 in a.tracks


def test_newcomer_of_very_different_size_is_not_relinked(tmp_path):
    """A far-away waiter (small box) vanishes; a guest close to the camera (big box) appears nearby: different people."""
    a = _make(tmp_path, visit_timeout_seconds=20, relink_max_distance=0.3)
    far = sv.Detections(xyxy=np.array([[480.0, 440.0, 500.0, 500.0]]), confidence=np.array([0.9]),
                        class_id=np.array([0]), tracker_id=np.array([1]))
    a.update(far, T0)
    a.tracks[1].staff_place = True  # e.g. came out of the kitchen
    a.update(_people((2, 560, 520)), T0 + 1)  # 200 px tall vs 60 px
    assert not a.tracks[2].is_staff


def test_floor_plan_shows_empty_table_while_session_waits_to_close(tmp_path):
    """Guests gone (or the demo video looped): the plan says 'kosong' after 10 s, but the session only closes after
    table_merge_gap_seconds, so a guest back from the restroom is still the same visit."""
    a = _make(tmp_path, sitting_min_seconds=5, table_merge_gap_seconds=60)
    t = _feed_tables(a, T0)
    t = _stay(a, t, 7, (1, 700, 700))
    live = lambda: {x["name"]: x for x in a.live_summary()["tables"]}["meja_1"]
    assert live()["status"] == "menunggu_makanan"
    for i in range(1, 16):
        a.update(sv.Detections.empty(), t + i)
    assert live()["status"] == "kosong" and live()["seated_seconds"] == 0
    assert "meja_1" in a.table_sessions  # still the same visit
    _stay(a, t + 20, 7, (1, 700, 700))
    assert live()["status"] == "menunggu_makanan"
    assert a.storage.conn.execute("SELECT COUNT(*) FROM table_sessions").fetchone()[0] == 1


def test_seated_guest_hidden_for_ten_seconds_stays_one_visit(tmp_path):
    """A passer-by hides a seated guest for 10 s; the tracker gives a new ID at the same seat: still one visit."""
    a = _make(tmp_path, visit_timeout_seconds=20, relink_max_distance=0.3)
    t = _stay(a, T0, 30, (1, 500, 500))
    t = _stay(a, t + 10, 30, (2, 505, 502))  # same box, back after 10 s (old rule: only 3 s)
    a.finalize(t)
    assert a.storage.conn.execute("SELECT COUNT(*), MAX(total_seconds) FROM visits").fetchone() == (1, 70.0)


def test_recalibrate_finds_moved_tables_within_seconds(tmp_path):
    a = _make(tmp_path)  # default refresh: every 300 s
    t = _feed_tables(a, T0)
    _feed_tables(a, t, tables=_table(200, 300))  # table moved: without recalibration the old one stays 5 min
    assert list(a.tables) == ["meja_1"]
    a.recalibrate()  # "Kenali ulang meja" in the dashboard
    _feed_tables(a, t + 5, tables=_table(200, 300))
    assert list(a.tables) == ["meja_2"]
    assert a.tables["meja_2"]["box"][0] == 100


def test_recalibrate_keeps_the_name_of_a_table_moved_a_little(tmp_path):
    a = _make(tmp_path)
    t = _feed_tables(a, T0)
    a.recalibrate()
    _feed_tables(a, t, tables=_table(720, 660))  # nudged 20 px: same table, same number
    assert list(a.tables) == ["meja_1"]


def test_party_size_is_saved_while_the_table_is_still_taken(tmp_path):
    """'Pelanggan hari ini' counts seated people (user 2026-11-28): a table still eating must count already,
    and a third guest joining later raises it."""
    a = _make(tmp_path)
    t = _feed_tables(a, T0)
    t = _stay(a, t, 31, (1, 680, 700), (2, 720, 700))
    assert _session(a)[1] == 2 and _session(a)[3] is None  # 2 seated, table not left yet
    _stay(a, t, 31, (1, 680, 700), (2, 720, 700), (3, 700, 690))
    assert _session(a)[1] == 3


def test_drawn_tables_replace_detected_ones(tmp_path):
    """A camera whose tables the model cannot see (outdoor EZVIZ, 30 Nov) gets tables drawn once in its zones file:
    then the detector's tables are not added, or the one table it does see would exist twice."""
    from rcis.analytics import load_zones
    y = tmp_path / "zones_cctv2.yaml"
    y.write_text("coordinate_format: normalized\nzones:\n"
                 "  - {name: meja_teras, kind: table, polygon: [[0.6, 0.59], [0.8, 0.59], [0.8, 0.71], [0.6, 0.71]]}\n")
    zones, line = load_zones(y, W, H)
    a = RestaurantAnalytics(AnalyticsConfig(sitting_min_seconds=30, visit_timeout_seconds=3), (W, H), zones, line,
                            memory_storage())
    _feed_tables(a, T0, n=8)  # the model sees the same table (and would normally name it meja_1)
    assert [z.name for z in a.zones if z.kind == "table"] == ["meja_teras"]
    assert a.tables == {}


def _tables(*centers) -> sv.Detections:
    """Tables 200x120 at the given (cx, cy) centers; a (cx, cy, w) tuple sets the width."""
    boxes = [_box(c[0], c[1], c[2] if len(c) > 2 else 200, 120) for c in centers]
    return sv.Detections(xyxy=np.array(boxes, dtype=float), confidence=np.full(len(boxes), 0.8),
                         class_id=np.ones(len(boxes), dtype=int))


def _recalibrate(a: RestaurantAnalytics, t: float, tables: sv.Detections) -> float:
    a.recalibrate()
    return _feed_tables(a, t, tables=tables)


def test_table_put_back_gets_its_old_number(tmp_path):
    """A table carried away and put back on its spot keeps its number, so its history stays under one name."""
    a = _make(tmp_path)
    t = _feed_tables(a, T0, tables=_tables((300, 300), (700, 300)))
    assert sorted(a.tables) == ["meja_1", "meja_2"]
    t = _recalibrate(a, t, _tables((300, 300)))  # meja_2 taken away
    assert list(a.tables) == ["meja_1"]
    _recalibrate(a, t, _tables((300, 300), (700, 300)))  # and put back
    assert sorted(a.tables) == ["meja_1", "meja_2"]


def test_tables_pushed_together_become_one_merged_table_with_one_alert(tmp_path):
    """Guests push meja_1 and meja_2 together: one table 'meja_1+2' (one party, not two), noted once in alerts;
    pulled apart again, both get their own numbers back."""
    a = _make(tmp_path)
    t = _feed_tables(a, T0, tables=_tables((400, 500), (610, 500)))
    assert sorted(a.tables) == ["meja_1", "meja_2"]
    t = _recalibrate(a, t, _tables((505, 500, 410)))
    assert list(a.tables) == ["meja_1+2"]
    t = _recalibrate(a, t, _tables((505, 500, 410)))  # still pushed together: same name, no second alert
    assert list(a.tables) == ["meja_1+2"]
    rows = a.storage.conn.execute("SELECT type, zone_name FROM alerts").fetchall()
    assert rows == [("table_merged", "meja_1+2")]
    _recalibrate(a, t, _tables((400, 500), (610, 500)))
    assert sorted(a.tables) == ["meja_1", "meja_2"]


def test_flickering_plate_still_arrives(tmp_path):
    # Demo 17 Des: the model loses the plate for a few seconds now and then; the continuous-60-s rule kept resetting.
    a = _make(tmp_path, food_arrival_seconds=12)
    t = _feed_tables(a, T0)
    t = _stay(a, t, 31, (1, 700, 700))
    plate = _table(700, 640, 60, 40)
    for i in range(16):  # seen 3 s, missed 3 s (longer than FOOD_GAP_SECONDS), over and over: 50 % of rounds
        a.update(_people((1, 700, 700)), t + i, food=plate if i % 6 < 3 else sv.Detections.empty())
    wait = _session(a)[2]
    assert wait is not None and 30 <= wait <= 33


def test_plate_seen_once_does_not_arrive(tmp_path):
    a = _make(tmp_path, food_arrival_seconds=12)
    t = _feed_tables(a, T0)
    t = _stay(a, t, 31, (1, 700, 700))
    plate = _table(700, 640, 60, 40)
    for i in range(16):  # seen 1 round in 6: a false box, not food
        a.update(_people((1, 700, 700)), t + i, food=plate if i % 6 == 0 else sv.Detections.empty())
    assert _session(a)[2] is None


def _glass(cls: str) -> sv.Detections:
    d = _table(700, 640, 20, 50)  # tall box: a glass
    d.data["class_name"] = np.array([cls])
    return d


def test_drink_counts_as_order_arrived_tall_plate_does_not(tmp_path):
    for cls, arrived in (("minuman", True), ("plate_food", False)):
        a = _make(tmp_path, food_min_aspect=1.2)
        t = _feed_tables(a, T0)
        t = _stay(a, t, 31, (1, 700, 700))
        for i in range(1, 6):
            a.update(_people((1, 700, 700)), t + i, food=_glass(cls))
        assert (_session(a)[2] is not None) == arrived, cls
