"""Plates on far tables are too small at 960 px: a second detector pass on the crop of a table that waits for food
(PEKERJAAN.md T3.3). Off by default (models.table_crop_max 0) until heat and M4 are measured."""

import numpy as np
import supervision as sv

from rcis import restaurant
from rcis.config.settings import ModelsConfig
from tests.unit.test_restaurant import _det, _make


def test_crop_box_grows_the_table_and_stays_in_the_frame():
    assert restaurant.crop_box(np.array([100, 100, 200, 150]), 1000, 800) == (75, 87, 225, 162)  # +50% in total, half on each side
    assert restaurant.crop_box(np.array([0, 0, 100, 100]), 120, 120) == (0, 0, 120, 120)


def test_plates_found_in_a_crop_come_back_in_frame_coordinates(monkeypatch):
    seen = []

    def fake_model(img, **k):
        seen.append(img.shape)
        return [None]
    crop_plate = sv.Detections(xyxy=np.array([[10.0, 20.0, 30.0, 40.0]]), confidence=np.array([0.3]),
                               class_id=np.array([0]))
    monkeypatch.setattr(restaurant.sv.Detections, "from_ultralytics", staticmethod(lambda r: crop_plate))
    d = restaurant.RestaurantDetector.__new__(restaurant.RestaurantDetector)
    d.cfg = ModelsConfig(food_conf=0.2)
    d._model, d.imgsz, d.device = fake_model, 960, "cpu"
    d._food_ids, d._waiter_ids, d._table_ids = [0], [1], [2]
    food = d.detect_food_in(np.zeros((800, 1000, 3), np.uint8), [np.array([100, 100, 200, 150])])
    assert seen == [(75, 150, 3)]  # crop 75..225 x 87..162
    assert food.xyxy.tolist() == [[85.0, 107.0, 105.0, 127.0]]


def test_only_tables_waiting_for_food_are_cropped_in_turn(tmp_path):
    a = _make(tmp_path)  # tables meja_1 and meja_2
    a.table_sessions = {"meja_1": {"food_done": False}, "meja_2": {"food_done": False}}
    first, second = a.food_regions(1), a.food_regions(1)
    assert len(first) == len(second) == 1 and not np.array_equal(first[0], second[0])  # round-robin
    a.table_sessions["meja_2"]["food_done"] = True
    assert len(a.food_regions(5)) == 1  # meja_2 already has its food
    assert a.food_regions(0) == []
