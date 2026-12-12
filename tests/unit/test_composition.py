"""Issue #10 / PEKERJAAN.md T5.3: gender and age per table session (guests seated when the table was fullest),
not per visit: a guest going to the toilet and back no longer counts twice, staff never counts."""

import json

import supervision as sv

from tests.unit.test_restaurant import _det, _make

T = 1_700_000_000.0


def _two_guests(a, seconds=10):
    for i in range(int(seconds * 2)):
        a.update(sv.Detections.merge([_det(1, 640, 700), _det(2, 760, 700)]), T + i * 0.5)


def _composition(a):
    rows = a.storage.conn.execute("SELECT party_size, composition FROM table_sessions").fetchall()
    return [(p, json.loads(c) if c else None) for p, c in rows]


def test_session_stores_gender_and_age_of_its_guests(tmp_path):
    a = _make(tmp_path)
    a.gender_now = lambda tid: ("male", 0.9) if tid == 1 else ("female", 0.8)
    a.age_now = lambda tid: ("dewasa", 0.9) if tid == 1 else (None, None)
    _two_guests(a)
    a.update(sv.Detections.empty(), T + 30)  # both leave; session closes after the gap
    a.update(sv.Detections.empty(), T + 40)
    assert _composition(a) == [(2, {"male": 1, "female": 1, "dewasa": 1})]


def test_guest_who_left_before_the_table_closed_keeps_their_label(tmp_path):
    a = _make(tmp_path)
    a.gender_now = lambda tid: ("male", 0.9) if tid == 1 else (None, None)
    a.gender_lookup = lambda tid: ("female", 0.7) if tid == 2 else (None, None)  # final vote at visit end
    _two_guests(a)
    for i in range(6):  # guest 2 left (visit closed after 3 s), guest 1 still seated
        a.update(_det(1, 640, 700), T + 10 + i * 0.5)
    a.update(sv.Detections.empty(), T + 30)
    a.update(sv.Detections.empty(), T + 40)
    assert _composition(a) == [(2, {"male": 1, "female": 1})]


def test_no_classifier_no_composition_counts(tmp_path):
    a = _make(tmp_path)
    _two_guests(a)
    a.update(sv.Detections.empty(), T + 30)
    a.update(sv.Detections.empty(), T + 40)
    assert _composition(a) == [(2, {})]


def test_voter_current_does_not_free_the_votes():
    from collections import deque
    import numpy as np
    from rcis.config.settings import ModelsConfig
    from rcis.gender import GenderVoter
    v = GenderVoter(ModelsConfig(gender_path="", gender_min_votes=2), "cpu")
    v.names = ["female", "male"]
    v._history[1] = deque([np.array([0.1, 0.9]), np.array([0.2, 0.8])])
    assert v.current(1)[0] == "male" and 1 in v._history
    assert v.current(5) == (None, None)


def test_guest_relinked_to_a_new_id_keeps_their_label_in_the_composition(tmp_path):
    a = _make(tmp_path)
    a.gender_lookup = lambda tid: ("male", 0.9) if tid == 1 else (None, None)  # votes of ID 1, handed over on relink
    _two_guests(a)
    for i in range(20):  # guest 1 now tracked as ID 11 at the same seat
        a.update(sv.Detections.merge([_det(11, 640, 700), _det(2, 760, 700)]), T + 10 + i * 0.5)
    a.update(sv.Detections.empty(), T + 30)
    a.update(sv.Detections.empty(), T + 40)
    assert _composition(a) == [(2, {"male": 1})]
