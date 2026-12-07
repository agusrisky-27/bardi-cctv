"""Staff vs guest: one decision from three layers (PEKERJAAN.md T2.4): place/behaviour, the staff classifier
votes per track, the 'waiter' detector box. Without a staff classifier the result equals the old rules."""

import numpy as np
import supervision as sv

from rcis.analytics import staff_decision
from tests.unit.test_restaurant import _det, _make


def d(place=False, lock=False, share=False, votes=0, prob=0.0, was=False, sat=False, clf=False):
    return staff_decision(place=place, waiter_lock=lock, waiter_share=share, votes=votes, prob=prob, was_staff=was,
                          has_sat=sat, classifier_on=clf)


def test_without_classifier_votes_the_old_rules_decide():
    assert d(place=True) and d(lock=True) and d(share=True)
    assert not d()


def test_staff_zone_or_many_tables_beats_a_guest_vote():
    assert d(place=True, votes=10, prob=0.05)


def test_clear_guest_vote_overrides_the_waiter_box_and_its_lock():
    """Issue #3: dark-dress guests got the 'waiter' box at 0.9 and were locked for the whole visit."""
    assert not d(lock=True, share=True, votes=8, prob=0.2)


def test_clear_staff_vote_is_staff_without_any_waiter_box():
    assert d(votes=8, prob=0.85)


def test_too_few_votes_do_not_count():
    assert not d(votes=2, prob=0.95)
    assert d(lock=True, votes=2, prob=0.05)


def test_hysteresis_keeps_staff_until_the_vote_drops_below_hold():
    assert d(votes=8, prob=0.5, was=True)
    assert not d(votes=8, prob=0.5, was=False)
    assert not d(votes=8, prob=0.35, was=True)


def test_seated_guest_is_not_promoted_to_staff_unless_already_confirmed():
    assert not d(lock=True, share=True, sat=True, was=False)
    assert d(lock=True, sat=True, was=True)
    assert d(place=True, sat=True, was=False)


def test_active_classifier_waits_for_min_votes_before_waiter_share_flash():
    assert not d(share=True, votes=1, prob=0.0, clf=True)
    assert d(share=True, votes=0, prob=0.0, clf=False)


def test_gender_voter_skips_crowded_boxes_when_requested():
    import torch
    from rcis.config.settings import ModelsConfig
    from rcis.gender import GenderVoter
    v = GenderVoter(ModelsConfig(staff_path="", gender_every_n=1), "cpu", prefix="staff")
    v.available = True
    v._model = type("M", (), {"predict": staticmethod(lambda crops, **kw: [
        type("R", (), {"probs": type("P", (), {"data": torch.tensor([0.9, 0.1])})()})() for _ in crops
    ])})()
    v.names = ["staf", "tamu"]
    frame = np.zeros((400, 800, 3), dtype=np.uint8)
    det = sv.Detections(xyxy=np.array([[100, 50, 200, 350], [120, 50, 220, 350], [500, 50, 600, 350]], dtype=float),
                        tracker_id=np.array([1, 2, 3]))
    v.update(frame, det, skip_crowded=True)
    assert v.share(1) == (0, 0.0) and v.share(2) == (0, 0.0)
    assert v.share(3)[0] == 1


def test_waiter_share_needs_the_classifier_not_to_doubt_it():
    assert d(share=True, votes=8, prob=0.5)
    assert not d(share=True, votes=8, prob=0.35)


def test_analytics_uses_staff_votes_and_frees_them_at_the_end(tmp_path):
    a = _make(tmp_path)
    t = 1_700_000_000.0
    freed = []
    a.staff_votes = lambda tid: (8, 0.9) if tid == 2 else (8, 0.1)
    a.staff_forget = freed.append
    for i in range(40):  # guest 1 has the waiter box every round (would lock after 5 s); person 2 has none
        guest, other = _det(1, 300, 300), _det(2, 900, 300)
        w = sv.Detections(xyxy=guest.xyxy.copy(), confidence=np.array([0.9]), class_id=np.array([0]))
        a.update(sv.Detections.merge([guest, other]), t + i * 0.25, waiters=w)
    assert not a.tracks[1].is_staff
    assert a.tracks[2].is_staff
    a.finalize(t + 100)
    assert sorted(freed) == [1, 2]


def test_voter_share_gives_votes_and_mean_staff_probability():
    from collections import deque
    from rcis.config.settings import ModelsConfig
    from rcis.gender import GenderVoter
    v = GenderVoter(ModelsConfig(staff_path=""), "cpu", prefix="staff")
    assert not v.available and v.share(1) == (0, 0.0)  # no model: the old waiter rules decide
    v.names = ["staf", "tamu"]
    v._history[1] = deque([np.array([0.9, 0.1]), np.array([0.7, 0.3])])
    n, p = v.share(1)
    assert n == 2 and abs(p - 0.8) < 1e-6
    assert v.share(99) == (0, 0.0)


def test_staff_classifier_follows_the_table_features_not_r28():
    """apply_features turns off gender/age without R28; staff vs guest still matters for tables (R4/R6/R19)."""
    from rcis.camera import apply_features
    from rcis.config.settings import ModelsConfig
    m = ModelsConfig()
    apply_features(m, {"R4"})
    assert m.staff_path and not m.gender_path
    m = ModelsConfig()
    apply_features(m, {"P1"})
    assert not m.staff_path
