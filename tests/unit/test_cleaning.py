"""R15 cleaning check: a table counts as wiped only after standing at it AND hands sweeping over it (pose)."""

from __future__ import annotations

from datetime import datetime

import numpy as np
import supervision as sv

from memdb import memory_storage
from rcis.cleaning import CleaningWatch, Window

TABLES = {"meja_1": (100, 100, 300, 200), "meja_2": (500, 100, 700, 200)}
FRAME = np.full((480, 800, 3), 120, dtype=np.uint8)  # lit room
AT = {"meja_1": (120, 50, 280, 400), "meja_2": (520, 50, 680, 400)}  # person standing at that table


def _t(h: int, m: int, s: float = 0.0) -> float:
    return datetime(2026, 11, 24, h, m).timestamp() + s


def _person(box) -> sv.Detections:
    return sv.Detections(xyxy=np.array([box], dtype=float), confidence=np.array([0.9]), class_id=np.array([0]),
                         tracker_id=np.array([1]))


class FakePose:
    """Wrist at the given share of the person's box width in turn (y in the middle of the table)."""

    def __init__(self, xs):
        self.xs, self.i = xs, 0

    def __call__(self, frame, boxes):
        f = self.xs[self.i % len(self.xs)]
        self.i += 1
        return [np.array([[b[0] + f * (b[2] - b[0]), 150.0]]) for b in boxes]


def _watch(tmp_path, pose, min_ratio=1.0, start="06:00", end="08:00"):
    sent = []
    w = CleaningWatch([Window.parse({"name": "Bersih pagi", "start": start, "end": end, "min_ratio": min_ratio})],
                      memory_storage(), lambda caption, jpeg: sent.append(caption), str(tmp_path), pose)
    return w, sent


def _stay(w, table, t0, seconds, step=0.5):
    t = t0
    while t < t0 + seconds:
        w.update(FRAME, _person(AT[table]), TABLES, t)
        t += step
    return t


def test_wiping_every_table_sends_one_done_report_with_photo(tmp_path):
    w, sent = _watch(tmp_path, FakePose([0.05, 0.5, 0.95, 0.5]))  # hand sweeping across the table
    t = _stay(w, "meja_1", _t(6, 30), 25)
    assert sent == []  # 1 of 2 tables
    _stay(w, "meja_2", t + 5, 25)
    assert len(sent) == 1 and "Bersih pagi" in sent[0] and "2/2" in sent[0]
    rows = w.storage.conn.execute("SELECT table_zone, snapshot_path FROM cleaning_events ORDER BY id").fetchall()
    assert [r[0] for r in rows] == ["meja_1", "meja_2"] and all(r[1] for r in rows)
    w.update(FRAME, sv.Detections.empty(), TABLES, _t(8, 1))
    assert len(sent) == 1  # done already: no "not seen" message at the deadline


def test_standing_still_or_eating_is_not_cleaning_and_the_deadline_says_so(tmp_path):
    w, sent = _watch(tmp_path, FakePose([0.47, 0.53]))  # small hand moves, like eating
    _stay(w, "meja_1", _t(6, 30), 90)
    assert w.storage.conn.execute("SELECT COUNT(*) FROM cleaning_events").fetchone()[0] == 0
    w.update(FRAME, sv.Detections.empty(), TABLES, _t(8, 0, 1))
    assert len(sent) == 1 and "belum terdeteksi" in sent[0] and "Meja 1" in sent[0] and "Meja 2" in sent[0]


def test_walking_past_a_table_is_not_cleaning(tmp_path):
    w, sent = _watch(tmp_path, FakePose([0.05, 0.95]))
    _stay(w, "meja_1", _t(6, 30), 8)
    assert w.storage.conn.execute("SELECT COUNT(*) FROM cleaning_events").fetchone()[0] == 0


def test_outside_the_window_nothing_is_watched(tmp_path):
    w, sent = _watch(tmp_path, FakePose([0.05, 0.95]))
    _stay(w, "meja_1", _t(9, 0), 30)
    w.update(FRAME, sv.Detections.empty(), TABLES, _t(10, 0))
    assert sent == [] and w.storage.conn.execute("SELECT COUNT(*) FROM cleaning_events").fetchone()[0] == 0


def test_window_past_midnight_and_camera_on_only_part_of_it(tmp_path):
    w, sent = _watch(tmp_path, FakePose([0.5]), start="23:00", end="01:00")
    _stay(w, "meja_1", _t(0, 50), 60)  # engine only ran the last 10 minutes of the window
    w.update(FRAME, sv.Detections.empty(), TABLES, _t(1, 0, 1))
    assert len(sent) == 1 and "kamera hanya aktif" in sent[0]
    w.update(FRAME, sv.Detections.empty(), TABLES, _t(1, 5))
    assert len(sent) == 1  # reported once


def test_dark_frames_do_not_count_as_watched(tmp_path):
    w, sent = _watch(tmp_path, FakePose([0.05, 0.95]))
    dark = np.zeros_like(FRAME)
    t = _t(6, 0)
    while t < _t(7, 59):
        w.update(dark, sv.Detections.empty(), TABLES, t)
        t += 30
    w.update(FRAME, sv.Detections.empty(), TABLES, _t(8, 0, 1))
    assert "kamera hanya aktif" in sent[0]


def test_two_windows_with_the_same_name_do_not_report_every_frame(tmp_path):
    sent = []
    windows = [Window.parse({"name": "Bersih meja", "start": s, "end": e}) for s, e in (("06:00", "08:00"), ("22:00", "23:00"))]
    w = CleaningWatch(windows, memory_storage(), lambda caption, jpeg: sent.append(caption), str(tmp_path),
                      FakePose([0.5]))
    for i in range(20):
        w.update(FRAME, _person(AT["meja_1"]), TABLES, _t(6, 30, i * 0.5))
    assert sent == []  # 06:00-08:00 is still running, the 22:00 window has not started
