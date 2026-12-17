"""scripts/demo.py: the Windows-friendly demo starts the same 4 CCTVs as `bash scripts/uji.sh demo`."""

import importlib.util
from pathlib import Path

import yaml

_spec = importlib.util.spec_from_file_location("demo", Path(__file__).parents[2] / "scripts" / "demo.py")
demo = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(demo)


def test_dining_zones_drop_hand_drawn_tables(tmp_path):
    src = tmp_path / "z.yaml"
    src.write_text(yaml.safe_dump({"zones": [{"name": "bar", "kind": "staff"}, {"name": "meja_uji", "kind": "table"}]}))
    out = demo.zones_without_tables(src, tmp_path / "out.yaml")
    data = yaml.safe_load(out.read_text())
    assert [z["name"] for z in data["zones"]] == ["bar"]  # tables are found by the model, like uji.sh
    assert data["coordinate_format"] == "normalized"


def test_four_engines_use_the_uji_sh_demo_videos(tmp_path, monkeypatch):
    monkeypatch.setattr(demo, "VIDEOS", [tmp_path / f"v{n}" for n in range(1, 5)])
    for v in demo.VIDEOS:
        v.mkdir()
    cmds = demo.engine_commands("py", tmp_path / "z1.yaml", tmp_path / "z2.yaml", loop=False)
    assert [c[c.index("--camera") + 1] for c in cmds] == ["1", "2", "3", "4"]  # 1+2 dining, 3 kitchen, 4 parking (2026-12-03)
    assert [c[c.index("--video") + 1] for c in cmds] == [str(v) for v in demo.VIDEOS]
    assert all("--realtime" in c and "--web" in c and "--loop" not in c for c in cmds)
    assert cmds[3][cmds[3].index("--zones") + 1].endswith("demo_parkiran_mobil.yaml")
    assert cmds[1][cmds[1].index("--zones") + 1] == str(tmp_path / "z2.yaml")             # CCTV 2 ch03: no door (17 Des)
    assert cmds[2][cmds[2].index("--zones") + 1] == str(tmp_path / "z2.yaml")             # kitchen: whole image
    assert "--loop" in demo.engine_commands("py", tmp_path / "a", tmp_path / "b", loop=True)[0]


def test_second_dining_cctv_is_skipped_until_its_video_is_downloaded(tmp_path, monkeypatch):
    monkeypatch.setattr(demo, "VIDEOS", [tmp_path / f"v{n}" for n in range(1, 5)])
    for n in (1, 3, 4):
        demo.VIDEOS[n - 1].mkdir()
    cmds = demo.engine_commands("py", tmp_path / "z1.yaml", tmp_path / "z2.yaml", loop=False)
    assert [c[c.index("--camera") + 1] for c in cmds] == ["1", "3", "4"]


def test_demo_layout_replaces_an_old_location_but_keeps_ticks_of_the_same_one():
    from memdb import memory_storage
    s = memory_storage()
    db = s.conn
    db.execute("INSERT INTO cameras (id, location, features, updated_at) VALUES (1, 'ruang_makan', '[\"R2\"]', 'x')")
    db.execute("INSERT INTO cameras (id, location, features, updated_at) VALUES (2, 'dapur', '[\"D1\"]', 'x')")  # old 3-CCTV demo
    demo.apply_layout(db.cursor(), ph="?")
    rows = {r[0]: (r[1], r[2]) for r in db.execute("SELECT id, location, features FROM cameras")}
    assert [rows[n][0] for n in (1, 2, 3, 4)] == ["ruang_makan", "ruang_makan", "dapur", "parkiran"]
    assert rows[1][1] == '["R2"]'                       # owner's ticks kept: same location
    assert "R4" in rows[2][1] and "D1" not in rows[2][1]  # kitchen ticks replaced: CCTV 2 is a dining room now


def test_second_dining_cctv_has_no_door_and_no_waiter_alert():
    feats = {cam: f for cam, _, f in demo.CAMERAS}
    assert "R19" in feats[1] and "R19" not in feats[2]       # ch03 terrace: waiters rarely in view
    assert "D11" in feats[3] and {"P7", "P9"} <= set(feats[4])
    assert demo.ZONES[1] is None                              # ch03 (17 Des): no door drawn, R1 = seated guests
