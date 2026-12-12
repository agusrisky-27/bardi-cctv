"""Per-CCTV settings from the dashboard (table `cameras`): rancangan_ide/FITUR.md section 1."""
import json
import sqlite3
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from memdb import memory_storage
from rcis.camera import apply_features, rtsp_env, video_port
from rcis.config.settings import ModelsConfig
from rcis.gender import GenderVoter
from rcis.storage import Storage


def test_camera_number_picks_rtsp_variable_and_video_port():
    assert rtsp_env(1) == "RCIS_RTSP_URL"  # first camera keeps the old name: existing .env still works
    assert rtsp_env(2) == "RCIS_RTSP_URL_2"
    assert video_port(1) == 8000 and video_port(3) == 8002  # dashboard computes the same: 8000 + N - 1


def test_unticked_features_switch_their_models_off():
    m = ModelsConfig(restaurant_path="models/r.pt", gender_path="models/g.pt")
    assert apply_features(m, None) == []  # camera not set up in the web yet: everything stays on
    assert m.restaurant_path and m.gender_path

    off = apply_features(m, {"R1", "R2"})  # visitor counts only: no tables, no gender
    assert m.restaurant_path == "" and m.gender_path == "" and len(off) == 2

    m = ModelsConfig(restaurant_path="models/r.pt", gender_path="models/g.pt")
    assert apply_features(m, {"R6", "R28"}) == []  # food wait needs tables, R28 needs gender + age
    assert m.restaurant_path and m.gender_path and m.age_path

    m = ModelsConfig(restaurant_path="models/r.pt", staff_path="models/s.mlpackage")
    apply_features(m, {"D1", "D2", "D11", "D12", "D13"})  # kitchen counts people only: no table/plate model
    assert m.restaurant_path == "" and m.staff_path == "" and m.gender_path == ""


def test_kitchen_after_hours_alert_follows_d12():
    from rcis.camera import after_hours_people

    assert after_hours_people("dapur", {"D1", "D12"})
    assert not after_hours_people("dapur", {"D1", "D2"})
    assert after_hours_people("dapur", None)  # not set up in the web yet: everything on
    assert after_hours_people("ruang_makan", {"R2"})  # dining room: unchanged


def test_bicycle_is_not_counted_as_a_motorbike():
    """COCO sometimes reads a bicycle as a motorcycle too: drop that motorcycle box, and never count bicycles."""
    import numpy as np
    import supervision as sv
    from rcis.camera import drop_bicycles

    names = {1: "bicycle", 2: "car", 3: "motorcycle"}
    det = sv.Detections(xyxy=np.array([[0, 0, 100, 100], [2, 2, 100, 100], [300, 0, 400, 100], [500, 0, 700, 100],
                                       [800, 0, 900, 100], [801, 1, 900, 100]], float),
                        confidence=np.array([0.8, 0.4, 0.7, 0.9, 0.3, 0.9]), class_id=np.array([1, 3, 3, 2, 1, 3]))
    out = drop_bicycles(det, names)
    # bicycle (0.8) wins over the motorcycle box on it; a real motorbike elsewhere stays; a car stays;
    # a weak bicycle box on a strong motorbike (rider + bike) keeps the motorbike
    assert out.xyxy.tolist() == [[300, 0, 400, 100], [500, 0, 700, 100], [801, 1, 900, 100]]
    assert len(drop_bicycles(sv.Detections.empty(), names)) == 0
    assert len(drop_bicycles(det, {0: "motor", 1: "mobil", 2: "truk"})) == len(det)  # our model: no bicycle class


def test_gender_voter_with_empty_path_is_off():
    v = GenderVoter(ModelsConfig(gender_path=""), "cpu")
    assert not v.available and v.pop(1) == (None, None)


def test_camera_settings_read_from_dashboard_table():
    s = memory_storage()
    assert s.camera_settings(2) is None  # not saved in the web yet
    s.conn.execute("INSERT INTO cameras (id, location, features, updated_at) VALUES (2, 'dapur', ?, '2026-11-20 10:00:00')", (json.dumps(["D1", "D2"]),))
    assert s.camera_settings(2) == ("dapur", {"D1", "D2"})


def test_camera_settings_none_when_table_missing():
    conn = sqlite3.connect(":memory:")  # database from before the dashboard had the cameras table
    assert Storage(lambda: conn, placeholder="?").camera_settings(1) is None


def test_live_row_and_live_only_mode():
    s = memory_storage()
    s.camera_id = 2
    s.set_live({"people_now": 4})
    assert s.conn.execute("SELECT id, people_now FROM live_status").fetchall() == [(2, 4)]

    s.live_only = True  # kitchen / parking camera: staff and cars must not become restaurant visits
    assert s.add_visit(7, 1_800_000_000.0, 1_800_000_060.0, "kiri") is None
    assert s.conn.execute("SELECT COUNT(*) FROM visits").fetchone() == (0,)
    s.set_live({"people_now": 5})
    assert s.conn.execute("SELECT people_now FROM live_status WHERE id = 2").fetchone() == (5,)


def test_parking_camera_detects_vehicles_instead_of_people():
    from rcis.camera import apply_location
    from rcis.config.settings import DetectionConfig

    d = DetectionConfig(model_path="models/yolo11s.mlpackage", target_classes=[0], confidence_threshold=0.35)
    assert apply_location(d, "dapur") is None and d.target_classes == [0]  # kitchen: still people

    apply_location(d, "parkiran")  # default: YOLO bawaan (COCO car, motorcycle, bus, truck), still CoreML
    assert d.target_classes == [1, 2, 3, 5, 7] and d.model_path == "models/yolo11s.mlpackage"
    assert d.confidence_threshold <= 0.25  # small motorbikes far from the camera

    d = DetectionConfig(model_path="models/person_detector.mlpackage", target_classes=[0])
    apply_location(d, "parkiran")  # people model has no vehicles: parking always uses YOLO bawaan (COCO)
    assert d.model_path == "models/yolo11s.mlpackage" and d.target_classes == [1, 2, 3, 5, 7]

    d = DetectionConfig(parking_model_path="models/vehicle_detector.pt")
    apply_location(d, "parkiran")  # our Kaggle model: motor, mobil, truk
    assert d.model_path == "models/vehicle_detector.pt" and d.target_classes == [0, 1, 2]


def test_vehicle_counts_by_type():
    import numpy as np
    from rcis.camera import vehicle_counts

    coco = {0: "person", 2: "car", 3: "motorcycle", 5: "bus", 7: "truck"}
    assert vehicle_counts(np.array([3, 3, 2, 7]), coco) == {"motor": 2, "mobil": 1, "truk": 1}
    ours = {0: "motor", 1: "mobil", 2: "truk"}
    assert vehicle_counts(np.array([0, 1, 1]), ours) == {"motor": 1, "mobil": 2}
    assert vehicle_counts(None, coco) == {}


def test_live_row_keeps_vehicle_counts():
    s = memory_storage()
    s.set_live({"people_now": 3, "counts": {"motor": 2, "mobil": 1}})
    assert json.loads(s.conn.execute("SELECT counts_json FROM live_status").fetchone()[0]) == {"motor": 2, "mobil": 1}


def test_parking_street_funnel_also_detects_people_with_coco():
    """P10: pedestrians and riders are needed for glances; our parking model has no person class."""
    from rcis.camera import apply_location
    from rcis.config.settings import DetectionConfig

    d = DetectionConfig(model_path="models/person_detector.mlpackage", target_classes=[0],
                        parking_model_path="models/vehicle_detector.mlpackage")
    apply_location(d, "parkiran", passerby=True)
    assert d.model_path == "models/yolo11s.mlpackage" and d.target_classes == [0, 1, 2, 3, 5, 7]


def test_kitchen_and_parking_run_at_five_fps():
    from rcis.camera import location_max_fps

    assert location_max_fps("dapur", 12) == 5 and location_max_fps("parkiran", 12) == 5  # RANCANGAN.md bagian 6
    assert location_max_fps("ruang_makan", 12) == 12 and location_max_fps(None, 12) == 12
    assert location_max_fps("dapur", 3) == 3  # never raise a lower limit
    # P10: a motorbike passing at 5 FPS jumps ~1.6 m per frame, the tracker loses it before the street line
    assert location_max_fps("parkiran", 12, passerby=True) == 12


def test_zones_file_per_cctv():
    from rcis.camera import zones_file

    assert zones_file(1) == "configs/zones.yaml" and zones_file(3) == "configs/zones_cctv3.yaml"


def test_engine_starts_every_switched_on_cctv_that_has_an_address(monkeypatch):
    from rcis.camera import engine_cameras

    s = memory_storage()
    for cam, on in ((2, 1), (3, 0), (4, 1)):
        s.conn.execute("INSERT INTO cameras (id, location, features, updated_at, enabled) VALUES (?, 'dapur', '[]', '2026-11-23', ?)", (cam, on))
    monkeypatch.setenv("RCIS_RTSP_URL", "rtsp://a")
    monkeypatch.setenv("RCIS_RTSP_URL_2", "rtsp://b")
    monkeypatch.setenv("RCIS_RTSP_URL_3", "rtsp://c")  # switched off in the web: not started
    monkeypatch.delenv("RCIS_RTSP_URL_4", raising=False)  # on, but no address in .env yet
    assert engine_cameras(s) == [1, 2]


def test_full_and_no_staff_alerts_keep_the_restaurant_detector_on():
    """R18 (all tables taken) and R19 (no staff) need tables and waiter boxes."""
    for f in ("R18", "R19"):
        m = ModelsConfig(restaurant_path="models/r.pt", gender_path="models/g.pt")
        apply_features(m, {f})
        assert m.restaurant_path == "models/r.pt", f


def test_coreml_classifier_gets_one_crop_per_call():
    """Exported CoreML classifiers take one image per call (fixed batch 1); the .pt took the whole list."""
    import numpy as np
    import supervision as sv
    from types import SimpleNamespace
    calls = []

    class Fake:
        def predict(self, src, **kw):
            calls.append(len(src) if isinstance(src, list) else 1)
            n = len(src) if isinstance(src, list) else 1
            t = SimpleNamespace(cpu=lambda: SimpleNamespace(numpy=lambda: np.array([0.2, 0.8])))  # like a torch tensor
            return [SimpleNamespace(probs=SimpleNamespace(data=t)) for _ in range(n)]

    v = GenderVoter(ModelsConfig(gender_path="", gender_every_n=1, gender_min_height_ratio=0.0), "cpu")
    v._model, v.available, v.names, v.one_by_one = Fake(), True, ["female", "male"], True
    dets = sv.Detections(xyxy=np.array([[0, 0, 10, 20], [20, 0, 30, 20]], dtype=float), tracker_id=np.array([1, 2]))
    v.update(np.zeros((40, 40, 3), np.uint8), dets)
    assert calls == [1, 1]


def test_paused_demo_video_resumes_instead_of_catching_up():
    """uji.sh demo pauses (SIGSTOP) the CCTVs nobody is looking at; after 10 min the video goes on where it stopped."""
    from rcis.pipeline import pause_gap
    assert pause_gap(100.0, 100.1) == 0.0        # normal frame gap: nothing to shift
    assert pause_gap(100.0, 700.0) == 600.0      # paused 10 min: shift the clock by 10 min


def test_dashboard_signal_is_taken_once(tmp_path):
    from rcis.pipeline import take_signal
    f = tmp_path / "kenali_meja_cctv1"
    assert take_signal(f) is False      # nobody clicked
    f.write_text("1")
    assert take_signal(f) is True       # "Kenali ulang meja" clicked
    assert take_signal(f) is False      # handled once, file gone
