"""Security alerts: rules, cooldowns, face blur, snapshot endpoint."""

from __future__ import annotations

from pathlib import Path

from datetime import datetime

import numpy as np
import supervision as sv
from fastapi.testclient import TestClient

from rcis.analytics import RestaurantAnalytics, load_zones
from rcis.config.settings import AnalyticsConfig, SecurityConfig
from rcis.security import Security, blur_faces, blur_people, purge_snapshots
from memdb import memory_storage
from rcis.web import create_app

W = H = 1000


def _det(tid: int, x: float, y: float) -> sv.Detections:
    return sv.Detections(xyxy=np.array([[x - 40, y - 200, x + 40, y]], dtype=float), confidence=np.array([0.9]),
                         class_id=np.array([0]), tracker_id=np.array([tid]))


def _setup(tmp_path, **sec):
    zones_yaml = tmp_path / "z.yaml"
    zones_yaml.write_text("coordinate_format: normalized\nzones:\n"
                          "  - {name: gudang, kind: restricted, polygon: [[0.5, 0.5], [0.9, 0.5], [0.9, 0.9], [0.5, 0.9]]}\n"
                          "  - {name: meja, kind: table, polygon: [[0.0, 0.5], [0.4, 0.5], [0.4, 0.9], [0.0, 0.9]]}\n")
    storage = memory_storage()
    zones, line = load_zones(zones_yaml, W, H)
    analytics = RestaurantAnalytics(AnalyticsConfig(sitting_min_seconds=5),
                                    (W, H), zones, line, storage)
    sent = []
    security = Security(SecurityConfig(alerts_dir=str(tmp_path / "alerts"), **sec), storage,
                        sender=lambda caption, jpeg: sent.append((caption, jpeg)))
    return analytics, security, storage, sent


def _step(analytics, security, det, t, frame=None):
    analytics.update(det, t)
    security.check(frame if frame is not None else np.full((H, W, 3), 90, np.uint8), det, analytics, t)


def test_blur_hides_head_but_not_body():
    rng = np.random.default_rng(0)
    frame = rng.integers(0, 255, (400, 400, 3), dtype=np.uint8)
    out = blur_faces(frame, np.array([[100, 50, 200, 350]], dtype=float), head_fraction=0.25)
    head, body = (slice(55, 120), slice(110, 190)), (slice(200, 340), slice(110, 190))
    assert out[head].std() < frame[head].std() / 3  # head region is smooth now
    assert np.array_equal(out[body], frame[body])  # body untouched
    assert not np.array_equal(out, frame) and frame is not out


def test_live_view_blurs_people_only():
    rng = np.random.default_rng(1)
    frame = rng.integers(0, 255, (400, 400, 3), dtype=np.uint8)
    det = sv.Detections(xyxy=np.array([[20, 20, 120, 380], [220, 20, 380, 200]], dtype=float),
                        class_id=np.array([0, 2]))
    out = blur_people(frame, det, {0: "person", 2: "car"}, head_fraction=0.25)
    person_head, car_top = (slice(25, 100), slice(30, 110)), (slice(25, 60), slice(230, 370))
    assert out[person_head].std() < frame[person_head].std() / 3
    assert np.array_equal(out[car_top], frame[car_top])  # vehicles are not blurred
    assert np.array_equal(blur_people(frame, sv.Detections.empty(), {0: "person"}), frame)


def test_restricted_zone_alert_with_cooldown_and_snapshot(tmp_path):
    a, sec, storage, sent = _setup(tmp_path, restricted_cooldown_seconds=60)
    t = 1_700_000_000.0
    for i in range(5):  # stays in the restricted zone for 2 s
        _step(a, sec, _det(1, 700, 700), t + i * 0.5)
    assert len(sent) == 1 and "gudang" in sent[0][0] and sent[0][1][:2] == b"\xff\xd8"  # one Telegram photo
    _step(a, sec, _det(1, 700, 700), t + 61)  # after cooldown -> second alert
    assert len(storage.conn.execute("SELECT * FROM alerts").fetchall()) == 2
    file = storage.conn.execute("SELECT snapshot_path_blurred FROM alerts").fetchone()[0]
    assert file.endswith(".jpg") and (tmp_path / "alerts").exists()


def test_no_alert_outside_restricted_zone(tmp_path):
    a, sec, storage, sent = _setup(tmp_path)
    for i in range(10):
        _step(a, sec, _det(1, 200, 700), 1_700_000_000.0 + i)  # inside the table zone only
    assert not sent and storage.conn.execute("SELECT COUNT(*) FROM alerts").fetchone()[0] == 0


def test_loitering_once_per_person_but_not_when_sitting(tmp_path):
    a, sec, storage, sent = _setup(tmp_path, loiter_seconds=20)
    t = 1_700_000_000.0
    for i in range(0, 60, 2):  # person 1 keeps walking around the middle for 60 s
        _step(a, sec, _det(1, 450 + (i % 4) * 50, 300 + (i % 6) * 20), t + i)
    kinds = [r[0] for r in storage.conn.execute("SELECT type FROM alerts")]
    assert kinds == ["loitering"]  # once, not every frame
    for i in range(0, 60, 1):  # person 2 sits still at a table for 60 s
        _step(a, sec, _det(2, 200, 700), t + 100 + i)
    assert [r[0] for r in storage.conn.execute("SELECT type FROM alerts")] == ["loitering"]


def test_after_hours(tmp_path):
    a, sec, storage, sent = _setup(tmp_path, open_hour=8, close_hour=22)
    noon, night = datetime(2026, 11, 9, 12).timestamp(), datetime(2026, 11, 9, 23).timestamp()
    _step(a, sec, _det(1, 200, 700), noon)
    assert storage.conn.execute("SELECT COUNT(*) FROM alerts").fetchone()[0] == 0
    _step(a, sec, _det(1, 200, 700), night)
    assert storage.conn.execute("SELECT type FROM alerts").fetchone()[0] == "after_hours"
    assert Security(SecurityConfig(open_hour=None, close_hour=None), sender=None)._after_hours(night) is False
    overnight = Security(SecurityConfig(open_hour=20, close_hour=4), sender=None)  # open 20:00-04:00
    assert overnight._after_hours(noon) and not overnight._after_hours(night)


def test_telegram_failure_does_not_leak_token_or_crash(tmp_path, caplog):
    import requests

    def boom(caption, jpeg):
        raise requests.ConnectionError("https://api.telegram.org/botSECRET123/sendPhoto failed")

    a, sec, storage, _ = _setup(tmp_path)
    sec.sender = boom
    sec._send("x", b"y")
    assert "SECRET123" not in caplog.text and "ConnectionError" in caplog.text


def test_alert_row_and_snapshot_endpoint(tmp_path):
    a, sec, storage, sent = _setup(tmp_path)
    now = datetime.now().timestamp()
    for i in range(3):
        _step(a, sec, _det(1, 700, 700), now + i * 0.5)
    kind, snapshot = storage.conn.execute("SELECT type, snapshot_path_blurred FROM alerts").fetchone()
    name = Path(snapshot).name
    assert kind == "restricted_zone" and name.endswith(".jpg")
    client = TestClient(create_app(None, alerts_dir=tmp_path / "alerts"))
    assert client.get(f"/alert-snapshot/{name}").status_code == 200
    assert client.get("/alert-snapshot/..%2Fweb.db").status_code == 404
    assert client.get("/alert-snapshot/missing.jpg").status_code == 404


def test_loitering_off_when_zero(tmp_path):
    a, sec, storage, sent = _setup(tmp_path, loiter_seconds=0)
    t = 1_700_000_000.0
    for i in range(0, 60, 2):
        _step(a, sec, _det(1, 450 + (i % 4) * 50, 300 + (i % 6) * 20), t + i)
    assert storage.conn.execute("SELECT COUNT(*) FROM alerts").fetchone()[0] == 0


def test_purge_snapshots_deletes_only_old_jpgs(tmp_path):
    import os
    now = 1_800_000_000.0
    old, new, other = tmp_path / "old.jpg", tmp_path / "new.jpg", tmp_path / "old.txt"
    for f, age_days in ((old, 31), (new, 29), (other, 31)):
        f.write_bytes(b"x")
        os.utime(f, (now - age_days * 86400,) * 2)

    assert purge_snapshots(tmp_path, 0, now) == 0  # 0 = keep forever
    assert old.exists()
    assert purge_snapshots(tmp_path, 30, now) == 1
    assert not old.exists() and new.exists() and other.exists()
    assert purge_snapshots(tmp_path / "missing", 30, now) == 0  # folder not created yet


def test_photo_alert_goes_to_every_chat_in_the_list(monkeypatch):
    import sys
    import types

    from rcis.security import telegram_sender_from_env

    sent = []
    fake = types.SimpleNamespace(post=lambda url, data, files, timeout: sent.append(data["chat_id"])
                                 or types.SimpleNamespace(raise_for_status=lambda: None))
    monkeypatch.setitem(sys.modules, "requests", fake)
    monkeypatch.setenv("TELEGRAM_TOKEN", "t")
    monkeypatch.setenv("TELEGRAM_CHAT_ID", "123, -456")  # same list format the Laravel bot reads
    telegram_sender_from_env()("alert", b"jpg")
    assert sent == ["123", "-456"]


def test_after_hours_people_alert_can_be_switched_off(tmp_path):
    """Kitchen CCTV without D12 ticked: nobody gets 'people after hours' (the kitchen still knows it is closed for D2)."""
    a, sec, storage, sent = _setup(tmp_path, open_hour=8, close_hour=22, after_hours_people=False)
    night = datetime(2026, 11, 9, 23).timestamp()
    _step(a, sec, _det(1, 200, 700), night)
    assert storage.conn.execute("SELECT COUNT(*) FROM alerts").fetchone()[0] == 0
    assert sec._after_hours(night)
