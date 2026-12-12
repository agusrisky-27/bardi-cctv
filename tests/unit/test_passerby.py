"""P10 (mentor 12 Des): passers-by in front of the restaurant, did they look at it, did they slow down."""
import numpy as np
import supervision as sv

from rcis.config.settings import AnalyticsConfig
from rcis.passerby import Passerby, facing_camera
from memdb import memory_storage

NAMES = {0: "person", 2: "car", 3: "motorcycle"}
STREET = ("jalan", sv.LineZone(start=sv.Point(200, 0), end=sv.Point(200, 400),
                               triggering_anchors=(sv.Position.BOTTOM_CENTER,)))


def kp(x, y, frontal):
    """COCO keypoints (17, 3): nose, left eye, right eye; frontal = both eyes seen around the nose."""
    k = np.zeros((17, 3))
    k[0], k[1], k[2] = (x, y, 0.9), (x - 5, y - 3, 0.9), (x + 5, y - 3, 0.9 if frontal else 0.1)
    return k


def dets(rows):
    """rows: (tracker id, class id, x1, y1, x2, y2)."""
    a = np.array(rows, dtype=float).reshape(-1, 6)
    return sv.Detections(xyxy=a[:, 2:], tracker_id=a[:, 0].astype(int), class_id=a[:, 1].astype(int))


def rows(s):
    return s.conn.execute("SELECT kind, glanced, slowed, glance_known FROM passersby").fetchall()


def test_facing_camera_needs_nose_between_both_eyes():
    assert facing_camera(kp(50, 50, True))
    assert not facing_camera(kp(50, 50, False))
    assert not facing_camera(None)


def test_motorbike_rider_who_looks_twice_is_a_glance_for_the_motorbike():
    s = memory_storage()
    looks = iter([True, True, False, False, False])
    p = Passerby(AnalyticsConfig(), [STREET], NAMES, s,
                 pose=lambda frame, boxes: [kp((b[0] + b[2]) / 2, b[1] + 10, next(looks)) for b in boxes])
    for i, x in enumerate((100, 150, 200, 250, 300)):  # motorbike + its rider, steady speed, over the street line
        p.update(None, dets([(2, 0, x + 10, 100, x + 50, 220), (1, 3, x, 150, x + 60, 250)]), float(i))  # rider listed first
    p.update(None, dets([]), 20.0)  # gone longer than visit_timeout_seconds
    assert rows(s) == [("motor", 1, 0, 1)]  # the rider is not a second passer-by


def test_pedestrian_who_stops_slowed_down_and_did_not_look():
    s = memory_storage()
    p = Passerby(AnalyticsConfig(), [STREET], NAMES, s, pose=lambda frame, boxes: [kp(0, 0, False) for _ in boxes])
    t = 0.0
    for x in (100, 150, 200, 250):  # walking: 50 px/s, half a body height per second
        p.update(None, dets([(5, 0, x, 100, x + 40, 200)]), t)
        t += 1.0
    for _ in range(4):  # stops in front of the restaurant
        p.update(None, dets([(5, 0, 250, 100, 290, 200)]), t)
        t += 1.0
    p.update(None, dets([]), t + 10)
    assert rows(s) == [("orang", 0, 1, 1)]


def test_car_is_counted_but_its_glance_is_unknown():
    s = memory_storage()
    p = Passerby(AnalyticsConfig(), [STREET], NAMES, s, pose=lambda frame, boxes: [None for _ in boxes])
    for i, x in enumerate((100, 160, 220, 280)):
        p.update(None, dets([(9, 2, x, 150, x + 120, 250)]), float(i))
    p.finalize(10.0)
    assert rows(s) == [("mobil", 0, 0, 0)]


def test_nobody_over_the_street_line_is_not_a_passerby():
    s = memory_storage()
    p = Passerby(AnalyticsConfig(), [STREET], NAMES, s, pose=lambda frame, boxes: [None for _ in boxes])
    for i, x in enumerate((0, 50, 100, 150)):
        p.update(None, dets([(3, 0, x, 100, x + 40, 200)]), float(i))
    p.finalize(10.0)
    assert rows(s) == []


def test_parked_car_history_stays_bounded():
    p = Passerby(AnalyticsConfig(), [STREET], NAMES, memory_storage())
    for i in range(5000):  # a car parked in view for a long time
        p.update(None, dets([(7, 2, 300, 150, 420, 250)]), i * 0.1)
    assert len(p._tracks[7]["hist"]) <= 600


def test_pose_runs_at_most_twice_a_second_per_person():
    calls = []
    p = Passerby(AnalyticsConfig(), [STREET], NAMES, memory_storage(),
                 pose=lambda frame, boxes: calls.append(len(boxes)) or [kp(0, 0, False) for _ in boxes])
    for i in range(12):  # one second at 12 FPS
        p.update(None, dets([(5, 0, 100 + i, 100, 140 + i, 200)]), i / 12)
    assert sum(calls) <= 2
