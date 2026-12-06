from rcis.config.settings import AnalyticsConfig
from rcis.kitchen import Kitchen
from memdb import memory_storage


def run(k, start, end, people=1, open_=True, step=0.5):
    alerts, t = [], start
    while t < end:
        alerts += k.update(t, people, open_)
        t += step
    return alerts


def test_empty_kitchen_alert_only_while_open():
    k = Kitchen(AnalyticsConfig(kitchen_empty_minutes=1))
    assert run(k, 0, 200, people=0, open_=False) == []
    alerts = run(k, 200, 400, people=0)
    assert [a[0] for a in alerts] == ["kitchen_empty"]
    assert k.live()["empty_seconds"] >= 190
    run(k, 400, 401, people=1)  # someone is back: next empty streak alerts again
    assert k.live()["empty_seconds"] is None
    assert [a[0] for a in run(k, 401, 500, people=0)] == ["kitchen_empty"]


def test_staff_count_stored_once_per_minute():
    """D1/D2 Laporan: one row per finished minute with the average and most people seen in the kitchen."""
    s = memory_storage()
    k = Kitchen(AnalyticsConfig(), s)
    run(k, 0, 30, people=2)
    run(k, 30, 60, people=4)  # minute 0: avg 3, max 4
    run(k, 60, 120, people=0)  # minute 1: empty
    run(k, 120, 121, people=1)  # minute 2 still running: not stored yet
    rows = s.conn.execute("SELECT minute_at, people_avg, people_max FROM kitchen_staff ORDER BY minute_at").fetchall()
    assert [(r[1], r[2]) for r in rows] == [(3.0, 4), (0.0, 0)]
    assert rows[0][0].endswith(":00:00") or rows[0][0].endswith(":00")
