"""scripts/demo.py: the Windows-friendly demo starts the same 3 CCTVs as `bash scripts/uji.sh demo`."""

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


def test_three_engines_use_the_uji_sh_demo_videos(tmp_path):
    cmds = demo.engine_commands("py", tmp_path / "z1.yaml", tmp_path / "z2.yaml", loop=False)
    assert [c[c.index("--camera") + 1] for c in cmds] == ["1", "2", "3"]
    assert [c[c.index("--video") + 1] for c in cmds] == [str(v) for v in demo.VIDEOS]
    assert all("--realtime" in c and "--web" in c and "--loop" not in c for c in cmds)
    assert cmds[2][cmds[2].index("--zones") + 1].endswith("demo_parkiran_mobil.yaml")
    assert "--loop" in demo.engine_commands("py", tmp_path / "a", tmp_path / "b", loop=True)[0]
