import numpy as np

from rcis.config.settings import AnalyticsConfig
from rcis.kitchen import Kitchen
from memdb import memory_storage

PLATE = np.array([[100.0, 100.0, 140.0, 130.0]])
NONE = np.empty((0, 4))


def run(k, start, end, plates, people=1, open_=True, step=0.5):
    alerts, t = [], start
    while t < end:
        alerts += k.update(t, people, plates, open_)
        t += step
    return alerts


def test_plate_wait_is_stored_when_taken():
    s = memory_storage()
    k = Kitchen(AnalyticsConfig(plate_late_minutes=0), [], s)
    run(k, 0, 60, PLATE)  # waits 60 s on the pass
    assert k.live()["plates_waiting"] == 1
    run(k, 60, 70, NONE)  # taken
    assert k.live()["plates_waiting"] == 0
    rows = s.conn.execute("SELECT wait_seconds FROM kitchen_plates").fetchall()
    assert len(rows) == 1 and 59 <= rows[0][0] <= 60


def test_short_glimpse_and_brief_occlusion():
    s = memory_storage()
    k = Kitchen(AnalyticsConfig(plate_late_minutes=0), [], s)
    run(k, 0, 1, PLATE)  # hand carrying a plate past: shorter than plate_confirm_seconds
    run(k, 1, 10, NONE)
    assert s.conn.execute("SELECT COUNT(*) FROM kitchen_plates").fetchone()[0] == 0
    run(k, 10, 20, PLATE)
    run(k, 20, 21.5, NONE)  # arm over the plate for 1.5 s: same plate
    run(k, 21.5, 30, PLATE)
    run(k, 30, 40, NONE)
    rows = s.conn.execute("SELECT wait_seconds FROM kitchen_plates").fetchall()
    assert len(rows) == 1 and rows[0][0] >= 19


def test_plate_outside_pass_zone_is_ignored():
    zone = np.array([[0, 0], [50, 0], [50, 50], [0, 50]])
    k = Kitchen(AnalyticsConfig(), [zone])
    run(k, 0, 10, PLATE)
    assert k.live()["plates_waiting"] == 0


def test_late_plate_alerts_once():
    k = Kitchen(AnalyticsConfig(plate_late_minutes=1))
    alerts = run(k, 0, 200, PLATE)
    assert [a[0] for a in alerts] == ["plate_waiting"]


def test_empty_kitchen_alert_only_while_open():
    k = Kitchen(AnalyticsConfig(kitchen_empty_minutes=1))
    assert run(k, 0, 200, None, people=0, open_=False) == []
    alerts = run(k, 200, 400, None, people=0)
    assert [a[0] for a in alerts] == ["kitchen_empty"]
    assert k.live()["empty_seconds"] >= 190
    run(k, 400, 401, None, people=1)  # someone is back: next empty streak alerts again
    assert k.live()["empty_seconds"] is None
    assert [a[0] for a in run(k, 401, 500, None, people=0)] == ["kitchen_empty"]


def test_two_plates_taken_one_by_one():
    s = memory_storage()
    k = Kitchen(AnalyticsConfig(plate_late_minutes=0), [], s)
    two = np.array([[100.0, 100.0, 140.0, 130.0], [300.0, 100.0, 340.0, 130.0]])
    run(k, 0, 20, two)
    assert k.live()["plates_waiting"] == 2
    run(k, 20, 30, two[1:])  # first plate taken
    run(k, 30, 40, NONE)
    assert s.conn.execute("SELECT COUNT(*) FROM kitchen_plates").fetchone()[0] == 2


def test_waiting_plates_are_drawn_with_their_minutes():
    """Video of the kitchen CCTV shows which plates the machine counts (user 29 Nov: see what the plate features read)."""
    k = Kitchen(AnalyticsConfig(plate_late_minutes=0))
    run(k, 0, 90, PLATE)  # 1.5 min on the pass
    frame = np.zeros((200, 200, 3), np.uint8)
    k.draw(frame)
    assert frame[100, 100:141].any() and frame[130, 100:141].any()  # box edges
    assert frame[:100, 100:200].any()  # label above the box
    blank = np.zeros((200, 200, 3), np.uint8)
    Kitchen(AnalyticsConfig()).draw(blank)
    assert not blank.any()  # nothing on the pass: nothing drawn


def test_staff_count_stored_once_per_minute():
    """D1/D2 Laporan: one row per finished minute with the average and most people seen in the kitchen."""
    s = memory_storage()
    k = Kitchen(AnalyticsConfig(plate_late_minutes=0), [], s)
    run(k, 0, 30, NONE, people=2)
    run(k, 30, 60, NONE, people=4)  # minute 0: avg 3, max 4
    run(k, 60, 120, NONE, people=0)  # minute 1: empty
    run(k, 120, 121, NONE, people=1)  # minute 2 still running: not stored yet
    rows = s.conn.execute("SELECT minute_at, people_avg, people_max FROM kitchen_staff ORDER BY minute_at").fetchall()
    assert [(r[1], r[2]) for r in rows] == [(3.0, 4), (0.0, 0)]
    assert rows[0][0].endswith(":00:00") or rows[0][0].endswith(":00")
