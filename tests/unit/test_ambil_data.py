"""scripts/ambil_data.py: files downloaded from the team Drive folder 'deteksi' land where the demo looks for them."""

import importlib.util
import zipfile
from pathlib import Path

_spec = importlib.util.spec_from_file_location("ambil_data", Path(__file__).parents[2] / "scripts" / "ambil_data.py")
ambil_data = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(ambil_data)


def _drive_folder(tmp_path):
    d = tmp_path / "unduhan" / "deteksi"
    (d / "models").mkdir(parents=True)
    for name in ("yolo11s.pt", "restaurant_detector.pt"):
        (d / "models" / name).write_bytes(b"pt")
    with zipfile.ZipFile(d / "cctv1_ruang_makan.zip", "w") as z:
        z.writestr("ch05_20260712100000.mp4", b"a")
        z.writestr("ch05_20260712100100.mp4", b"b")
    (d / "uji_13_dapur_restoran.mp4").write_bytes(b"sepi")
    (d / "uji_19_dapur_vietnam.mp4").write_bytes(b"sibuk")
    (d / "cctv3_parkiran.mp4").write_bytes(b"parkir")
    (d / "ch14_20261107050425.mp4").write_bytes(b"sm")  # Drive name: DVR clock wrong, renamed to 12:04
    return tmp_path / "unduhan"


def test_downloaded_files_go_to_the_paths_the_demo_uses(tmp_path):
    root = tmp_path / "cctv"
    done = ambil_data.place(_drive_folder(tmp_path), root)
    assert (root / "models" / "restaurant_detector.pt").read_bytes() == b"pt"
    clips = sorted(p.name for p in (root / "data/videos/bababistro/Floor_utama_A5_12").iterdir())
    assert clips == ["ch05_20260712100000.mp4", "ch05_20260712100100.mp4"]  # DVR names kept: the clock comes from them
    # kitchen/parking sources: scripts/buat_klip_demo.py cuts the demo clips from them
    assert (root / "data/videos/uji_13_dapur_restoran.mp4").read_bytes() == b"sepi"
    assert (root / "data/videos/uji_19_dapur_vietnam.mp4").read_bytes() == b"sibuk"
    assert (root / "data/videos/uji_16_parkir_mobil_jepang.mp4").read_bytes() == b"parkir"
    assert (root / "data/videos/socialmonkey_ch14/ch14_20261107120425.mp4").read_bytes() == b"sm"
    assert len(done) == 8  # 2 models + 2 clips + 4 videos


def test_files_already_in_place_are_not_overwritten(tmp_path):
    root = tmp_path / "cctv"
    (root / "models").mkdir(parents=True)
    (root / "models" / "yolo11s.pt").write_bytes(b"mine")
    ambil_data.place(_drive_folder(tmp_path), root)
    assert (root / "models" / "yolo11s.pt").read_bytes() == b"mine"


def test_zip_cannot_write_outside_the_clip_folder(tmp_path):
    d = tmp_path / "unduhan"
    d.mkdir()
    with zipfile.ZipFile(d / "cctv1_ruang_makan.zip", "w") as z:
        z.writestr("../../jahat.mp4", b"x")
    root = tmp_path / "cctv"
    ambil_data.place(d, root)
    assert not (tmp_path / "jahat.mp4").exists() and not (root / "data" / "jahat.mp4").exists()
