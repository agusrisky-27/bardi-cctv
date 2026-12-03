import numpy as np
import supervision as sv

from rcis.analytics import Zone
from rcis.config.settings import AnalyticsConfig
from rcis.parking import Parking
from memdb import memory_storage

NAMES = {2: "car", 3: "motorcycle"}


def slot(name, x1, y1, x2, y2):
    poly = np.array([[x1, y1], [x2, y1], [x2, y2], [x1, y2]])
    return Zone(name, "slot", poly, sv.PolygonZone(poly))


def dets(boxes, ids, classes):
    return sv.Detections(xyxy=np.array(boxes, dtype=float).reshape(-1, 4),
                         tracker_id=np.array(ids), class_id=np.array(classes))


def test_vehicles_over_gate_line_are_stored_per_type():
    s = memory_storage()
    gate = sv.LineZone(start=sv.Point(0, 100), end=sv.Point(400, 100), triggering_anchors=(sv.Position.BOTTOM_CENTER,))
    p = Parking(AnalyticsConfig(), [], [("gerbang", gate)], NAMES, s)
    for i, y in enumerate((50, 80, 120, 150)):  # motorbike moving down over the line
        p.update(dets([[100, y - 30, 130, y]], [7], [3]), float(i))
    rows = s.conn.execute("SELECT vehicle, gate FROM vehicle_crossings").fetchall()
    assert rows == [("motor", "gerbang")]
    assert p.count_in + p.count_out == 1


def test_slot_occupied_after_confirm_and_full_alert_once():
    slots = [slot("A1", 0, 0, 100, 100), slot("A2", 100, 0, 200, 100)]
    p = Parking(AnalyticsConfig(slot_confirm_seconds=3), slots, [], NAMES)
    car_a1 = [[20, 20, 80, 80]]
    both = [[20, 20, 80, 80], [120, 20, 180, 80]]
    assert p.update(dets(car_a1, [1], [2]), 0) == []
    assert p.live()["slot_used"] == 0  # not yet: could be a car driving past
    p.update(dets(car_a1, [1], [2]), 4)
    assert p.live()["slot_used"] == 1 and not p.live()["full"]
    alerts = []
    for t in range(5, 12):
        alerts += p.update(dets(both, [1, 2], [2, 2]), t)
    assert [a[0] for a in alerts] == ["parking_full"] and p.live()["full"]
    live = p.live()
    assert live["slot_total"] == 2 and {x["name"] for x in live["slots"] if x["occupied"]} == {"A1", "A2"}
    for t in range(12, 20):  # A2 leaves
        p.update(dets(car_a1, [1], [2]), t)
    assert p.live()["slot_used"] == 1 and not p.live()["full"]


def test_capacity_without_slots():
    p = Parking(AnalyticsConfig(parking_capacity=2), [], [], NAMES)
    assert p.update(dets([[0, 0, 10, 10]], [1], [2]), 0) == []
    assert [a[0] for a in p.update(dets([[0, 0, 10, 10], [50, 50, 60, 60]], [1, 2], [2, 3]), 1)] == ["parking_full"]


def test_capacity_full_alerts_once_when_one_vehicle_flickers():
    p = Parking(AnalyticsConfig(parking_capacity=2, slot_confirm_seconds=3), [], [], NAMES)
    two = dets([[0, 0, 10, 10], [50, 50, 60, 60]], [1, 2], [2, 3])
    one = dets([[0, 0, 10, 10]], [1], [2])
    alerts = [a for t, d in enumerate([two, one, two, one, two]) for a in p.update(d, t * 0.5)]
    assert [a[0] for a in alerts] == ["parking_full"]  # a box missed for a frame is not "free, then full again"
    p.update(one, 10.0)
    p.update(one, 13.5)  # below capacity longer than slot_confirm_seconds: really not full any more
    assert not p.live()["full"]


def test_vehicles_while_closed_alert_once_per_new_vehicle_and_reset_when_open():
    p = Parking(AnalyticsConfig(slot_confirm_seconds=3), [], [], NAMES)
    one, two = [[0, 0, 50, 50]], [[0, 0, 50, 50], [100, 0, 150, 50]]
    assert p.update(dets(one, [1], [2]), 0, is_open=True) == []
    assert p.live()["after_hours"] == 0                       # open: parked cars are normal
    assert p.update(dets(one, [1], [2]), 10, is_open=False) == []  # just closed: wait slot_confirm_seconds
    alerts = p.update(dets(one, [1], [2]), 14, is_open=False)
    assert [k for k, _ in alerts] == ["parking_after_hours"] and "1 kendaraan" in alerts[0][1]
    assert p.live()["after_hours"] == 1
    assert p.update(dets(one, [1], [2]), 20, is_open=False) == []  # same car still there: no repeat
    p.update(dets(two, [1, 2], [2, 3]), 30, is_open=False)
    assert p.update(dets(two, [1, 2], [2, 3]), 34, is_open=False)[0][0] == "parking_after_hours"  # a new vehicle came
    p.update(dets(two, [1, 2], [2, 3]), 40, is_open=True)
    assert p.live()["after_hours"] == 0                       # opened again: next closing starts fresh
