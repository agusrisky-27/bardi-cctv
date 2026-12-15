"""scripts/unggah_roboflow.py: every frame goes up exactly once, even after the connection drops halfway."""
import importlib.util
from pathlib import Path

spec = importlib.util.spec_from_file_location("unggah", Path(__file__).resolve().parents[2] / "scripts" / "unggah_roboflow.py")
unggah = importlib.util.module_from_spec(spec)
spec.loader.exec_module(unggah)


def test_only_frames_not_yet_sent_are_pending(tmp_path):
    (tmp_path / "images").mkdir()
    for n in ("b.jpg", "a.jpg", "c.jpg"):
        (tmp_path / "images" / n).write_bytes(b"x")
    done = tmp_path / "sudah.txt"
    done.write_text("a.jpg\n")
    assert [p.name for p in unggah.pending(tmp_path, done)] == ["b.jpg", "c.jpg"]
    assert [p.name for p in unggah.pending(tmp_path, tmp_path / "belum_ada.txt")] == ["a.jpg", "b.jpg", "c.jpg"]


def test_labelmap_comes_from_the_class_names_of_the_prelabel(tmp_path):
    (tmp_path / "data.yaml").write_text("names: ['plate_food', 'table', 'waiter']\nnc: 3\ntrain: images\nval: images\n")
    assert unggah.labelmap(tmp_path) == {"0": "plate_food", "1": "table", "2": "waiter"}
