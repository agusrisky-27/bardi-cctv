import importlib.util
from pathlib import Path

_spec = importlib.util.spec_from_file_location(
    "cek_label", Path(__file__).resolve().parents[2] / "scripts" / "cek_label.py")
cek = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(cek)

CANDS = [  # piksel pada gambar 1000 x 500
    {"id": 1, "src": "r", "cls": "table", "xyxy": [100, 100, 300, 200]},
    {"id": 2, "src": "r", "cls": "waiter", "xyxy": [400, 50, 450, 250]},
    {"id": 3, "src": "o", "cls": "person", "xyxy": [600, 50, 650, 250]},
    {"id": 4, "src": "w", "cls": "plate", "xyxy": [150, 120, 170, 140]},
]


def test_prelabel_kept_extra_candidates_dropped_unless_chosen():
    lines = cek.to_yolo(CANDS, {}, 1000, 500)
    assert lines == ["1 0.200000 0.300000 0.200000 0.200000",
                     "0 0.425000 0.300000 0.050000 0.400000"]


def test_decision_drops_reclasses_and_adds_in_view_coordinates():
    dec = {"drop": [2], "W": [3], "P": [4], "add": [["P", 800, 225, 960, 315]]}
    # tampilan 1600 x 900 -> asli 1000 x 500
    lines = cek.to_yolo(CANDS, dec, 1000, 500, view=(1600, 900))
    assert "0 0.625000 0.300000 0.050000 0.400000" in lines      # orang 3 jadi waiter
    assert "2 0.160000 0.260000 0.020000 0.040000" in lines      # usulan 4 jadi plate_food
    assert not any(l.startswith("0 0.425") for l in lines)       # waiter 2 dibuang
    assert "2 0.550000 0.300000 0.100000 0.100000" in lines      # kotak tambahan
    assert len(lines) == 4


def test_stacked_partial_waiter_boxes_become_one_full_body_box():
    waiters = [[100, 100, 150, 200], [100, 100, 150, 150], [300, 100, 350, 300]]
    persons = [[98, 98, 152, 300]]
    assert cek.rapikan_waiter(waiters, persons) == [[98, 98, 152, 300], [300, 100, 350, 300]]


def test_tahap1_m_n_choose_and_reclass_plate_boxes():
    cands = CANDS + [{"id": 5, "src": "r", "cls": "makanan", "xyxy": [700, 300, 720, 340]}]
    dec = {"N": [4, 5], "M": []}  # pilih usulan 4 sebagai minuman, ubah makanan 5 jadi minuman
    lines = cek.to_yolo(cands, dec, 1000, 500)
    assert "3 0.160000 0.260000 0.020000 0.040000" in lines
    assert "3 0.710000 0.640000 0.020000 0.080000" in lines
    assert not any(l.startswith("2 ") for l in lines)


def test_double_table_boxes_keep_first_other_classes_untouched():
    lines = ["1 0.100000 0.500000 0.100000 0.100000",   # meja
             "1 0.102000 0.500000 0.100000 0.100000",   # meja dobel (IoU > 0,6) -> dibuang
             "1 0.300000 0.500000 0.100000 0.100000",   # meja lain -> tetap
             "3 0.100000 0.500000 0.010000 0.020000",
             "3 0.100000 0.500000 0.010000 0.020000"]   # dua gelas tumpuk tidak disentuh
    assert cek.buang_meja_dobel(lines) == [lines[0], lines[2], lines[3], lines[4]]


def test_only_doubtful_frames_about_people_are_left_out():
    assert cek.ragu_orang({"ragu": True, "catatan": "orang 38 di lorong mungkin staf"})
    assert cek.ragu_orang({"ragu": True, "catatan": "Pelayan atau tamu tidak jelas"})
    assert not cek.ragu_orang({"ragu": True, "catatan": "meja belakang gelap, gelas tidak jelas"})
    assert not cek.ragu_orang({"catatan": "orang lewat"})  # tanpa ragu: dipakai
