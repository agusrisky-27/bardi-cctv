"""Staff vs guest: one decision from three layers (PEKERJAAN.md T2.4): place/behaviour, the staff classifier
votes per track, the 'waiter' detector box. Without a staff classifier the result equals the old rules."""

import numpy as np
import pytest
import supervision as sv

from rcis.analytics import staff_decision
from tests.unit.test_restaurant import _det, _make


def d(place=False, lock=False, share=False, votes=0, prob=0.0, was=False, sat=False, clf=False, locked=False):
    return staff_decision(place=place, waiter_lock=lock, waiter_share=share, votes=votes, prob=prob, was_staff=was,
                          has_sat=sat, classifier_on=clf, locked=locked)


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


def test_seated_guest_is_demoted_unless_from_staff_place():
    assert not d(lock=True, share=True, sat=True, was=False)
    assert not d(lock=True, sat=True, was=True)
    assert not d(votes=8, prob=0.85, sat=True, was=True)
    assert d(place=True, sat=True, was=False)


def test_active_classifier_waits_for_min_votes_before_waiter_share_flash():
    assert not d(share=True, votes=1, prob=0.0, clf=True)
    assert d(share=True, votes=0, prob=0.0, clf=False)


def test_active_classifier_decides_purely_without_waiter_or_place_overrides():
    assert not d(place=True, lock=True, share=True, votes=8, prob=0.2, clf=True)
    assert not d(share=True, votes=1, prob=0.9, clf=True)
    assert d(place=True, votes=1, prob=0.9, clf=True)  # behind inner bar (<3 votes yet): staff unless clearly guest
    assert d(votes=3, prob=0.8, clf=True)
    assert not d(votes=3, prob=0.8, sat=True, was=True, clf=True)


def test_active_classifier_keeps_the_waiter_lock_unless_it_says_clear_guest():
    """12 Des: CCTV 1 'waiter' box hits staff 69% vs guests 10% of rounds; replay M2 0.848 -> 0.871, M3 stays 0."""
    assert d(lock=True, votes=1, prob=0.0, clf=True)  # too few votes yet: the lock decides
    assert d(lock=True, votes=8, prob=0.45, clf=True)  # unsure classifier (SM staff average 0.46)
    assert not d(lock=True, votes=8, prob=0.2, clf=True)  # clear guest wins (issue #3 gown)
    assert not d(lock=True, votes=8, prob=0.9, sat=True, clf=True)  # seated guest


def test_per_camera_staff_vote_on_threshold_detects_far_uniform(tmp_path):
    a = _make(tmp_path)
    a.staff_votes = lambda tid: (4, 0.58)
    a.update(_det(1, 200, 300), 1.0)
    assert not a.tracks[1].is_staff  # default 0.75: 0.58 is not staff
    a.cfg.staff_vote_on = 0.55
    a.cfg.staff_vote_hold = 0.40
    a.update(_det(1, 200, 300), 2.0)
    assert a.tracks[1].is_staff


def test_locked_staff_stays_staff_while_tentative_staff_demotes_after_sitting(tmp_path):
    assert d(votes=6, prob=0.40, sat=False, was=True, clf=True, locked=True)
    assert not d(votes=6, prob=0.40, sat=True, was=True, clf=True, locked=True)
    assert not d(votes=6, prob=0.20, sat=False, was=True, clf=True, locked=True)
    a = _make(tmp_path)  # meja_1 = [500..900, 500..900]
    # Track 1 (user 12 Des): locked staff with steady staff votes at meja_1 for 65 s stays PELAYAN (no has_sat);
    # it becomes a guest only when its votes turn guest.
    # Track 2: locked staff serving at meja_1 for 30s (< 60s) with back turned (prob=0.40) stays PELAYAN.
    state = {1: (6, 0.90), 2: (6, 0.90)}
    a.staff_votes = lambda tid: state[tid]
    t0 = 1_700_000_000.0
    a.update(sv.Detections.merge([_det(1, 200, 300), _det(2, 250, 300)]), t0)
    assert a.tracks[1].staff_locked and a.tracks[2].staff_locked
    state[2] = (6, 0.40)
    for step in range(65):
        dets = [_det(1, 700, 750), _det(2, 720, 750) if step < 30 else _det(2, 250, 300)]
        a.update(sv.Detections.merge(dets), t0 + 1 + step)
    assert a.tracks[1].is_staff and not a.tracks[1].has_sat
    assert a.tracks[2].staff_locked and a.tracks[2].is_staff
    state[1] = (6, 0.10)  # votes now say guest (e.g. an early wrong lock)
    a.update(sv.Detections.merge([_det(1, 700, 750), _det(2, 250, 300)]), t0 + 70)
    assert not a.tracks[1].is_staff


def test_gender_voter_skips_crouched_boxes_when_requested():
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
    # Track 1: crouched / seated sideways (100x110 -> h/w = 1.1 < 1.3); Track 2: upright standing (100x220 -> h/w = 2.2)
    det = sv.Detections(xyxy=np.array([[100, 100, 200, 210], [500, 100, 600, 320]], dtype=float),
                        tracker_id=np.array([1, 2]))
    v.update(frame, det, skip_crowded=True)
    assert v.share(1) == (0, 0.0)
    assert v.share(2)[0] == 1


def test_relink_transfers_staff_votes_and_matches_counter_exit(tmp_path):
    from collections import deque
    from rcis.config.settings import ModelsConfig
    from rcis.gender import GenderVoter
    v = GenderVoter(ModelsConfig(staff_path=""), "cpu", prefix="staff")
    v.names = ["staf", "tamu"]
    v._history[10] = deque([np.array([0.92, 0.08])] * 5, maxlen=30)
    a = _make(tmp_path)
    a.staff_votes, a.staff_forget, a.staff_merge = v.share, v.pop, v.merge
    t0 = 1_700_000_000.0
    # ID 10 behind counter (staff_place=True): waist-up box (h=100, head at (435, 200), bottom at y=300)
    behind = sv.Detections(xyxy=np.array([[400, 200, 470, 300]], dtype=float), confidence=np.array([0.9]),
                           class_id=np.array([0]), tracker_id=np.array([10]))
    a.update(behind, t0)
    a.tracks[10].staff_place = True
    assert a.tracks[10].is_staff and a.tracks[10].staff_locked
    # 2.5s later ID 10 vanishes and steps out as ID 25: full body visible (h=210, ratio 2.1 > 1.67, head at (445, 205))
    aisle = sv.Detections(xyxy=np.array([[405, 205, 485, 415]], dtype=float), confidence=np.array([0.9]),
                          class_id=np.array([0]), tracker_id=np.array([25]))
    a.update(aisle, t0 + 2.5)
    assert 25 in a.tracks and a.tracks[25].is_staff and a.tracks[25].staff_locked
    assert v.share(25)[0] == 5 and v.share(10) == (0, 0.0)


def test_ordinary_relink_keeps_staff_but_not_the_lock_or_the_votes(tmp_path):
    """12 Des replay CCTV 1: a guest got a lost waiter's state by relink (waiter walking past her table), inherited
    the lock and the waiter's votes, and stayed PELAYAN for 316/316 frames with one own vote P=0.01. Outside the
    counter handoff the new ID keeps is_staff (until its own votes decide) but must earn the lock itself."""
    from collections import deque
    from rcis.config.settings import ModelsConfig
    from rcis.gender import GenderVoter
    v = GenderVoter(ModelsConfig(staff_path=""), "cpu", prefix="staff")
    v.names = ["staf", "tamu"]
    v._history[10] = deque([np.array([0.92, 0.08])] * 5, maxlen=30)
    a = _make(tmp_path)
    a.staff_votes, a.staff_forget, a.staff_merge = v.share, v.pop, v.merge
    t0 = 1_700_000_000.0
    a.update(_det(10, 400, 450), t0)
    assert a.tracks[10].is_staff and a.tracks[10].staff_locked and not a.tracks[10].staff_place
    a.update(_det(25, 405, 455), t0 + 1.0)
    assert 25 in a.tracks and a.tracks[25].is_staff
    assert not a.tracks[25].staff_locked
    assert v.share(25) == (0, 0.0)  # the new ID earns its own votes
    a.finalize(t0 + 100)
    assert v.share(10) == (0, 0.0)  # the old ID's votes are freed with the visit that holds its state


def test_relinked_id_revived_by_the_tracker_keeps_its_own_staff_votes(tmp_path):
    """12 Des replay CCTV 2 (rekaman v5): guest ID 4 (30 votes, P 0.2) was relinked away and the tracker revived her
    ID a moment later; the relink had freed her votes, so 3 new votes (a waiter passing in front) made her PELAYAN."""
    from collections import deque
    from rcis.config.settings import ModelsConfig
    from rcis.gender import GenderVoter
    v = GenderVoter(ModelsConfig(staff_path=""), "cpu", prefix="staff")
    v.names = ["staf", "tamu"]
    v._history[4] = deque([np.array([0.05, 0.95])] * 30, maxlen=30)
    a = _make(tmp_path)
    a.staff_votes, a.staff_forget, a.staff_merge = v.share, v.pop, v.merge
    t0 = 1_700_000_000.0
    a.update(_det(4, 400, 450), t0)
    a.update(_det(9, 405, 455), t0 + 1.0)  # ID switch: 9 gets the state of 4
    a.update(_det(4, 400, 450), t0 + 1.5)  # the tracker revives 4: the state goes back (_take_back)
    v._history.setdefault(4, deque(maxlen=30)).extend([np.array([0.9, 0.1])] * 3)
    a.update(_det(4, 400, 450), t0 + 2.0)
    assert not a.tracks[4].is_staff


def test_locked_staff_unlocks_when_recent_votes_turn_guest_after_id_swap(tmp_path):
    from collections import deque
    from rcis.config.settings import ModelsConfig
    from rcis.gender import GenderVoter
    v = GenderVoter(ModelsConfig(staff_path=""), "cpu", prefix="staff")
    v.names = ["staf", "tamu"]
    # 15 old staff votes, then 5 recent guest votes (mean over 20 is still 0.70, but last 5 mean is 0.10!)
    v._history[7] = deque([np.array([0.90, 0.10])] * 15 + [np.array([0.10, 0.90])] * 5, maxlen=30)
    a = _make(tmp_path)
    a.staff_votes, a.staff_recent = v.share, v.recent_share
    a.tracks[7] = __import__("rcis.analytics", fromlist=["TrackState"]).TrackState(
        first_t=0.0, last_t=0.0, entry_side="kiri", is_staff=True, staff_locked=True
    )
    a.update(_det(7, 200, 300), 1.0)
    assert not a.tracks[7].staff_locked and not a.tracks[7].is_staff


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
    # Heavy overlap (IoU ~ 0.67 >= 0.55) is skipped; isolated track 3 is classified
    det = sv.Detections(xyxy=np.array([[100, 50, 200, 350], [120, 50, 220, 350], [500, 50, 600, 350]], dtype=float),
                        tracker_id=np.array([1, 2, 3]))
    v.update(frame, det, skip_crowded=True)
    assert v.share(1) == (0, 0.0) and v.share(2) == (0, 0.0)
    assert v.share(3)[0] == 1
    # Light overlap (IoU ~ 0.43 < 0.55, e.g. passing/duplicate upper-body box) is still classified
    det2 = sv.Detections(xyxy=np.array([[100, 50, 200, 350], [140, 50, 240, 350]], dtype=float),
                         tracker_id=np.array([4, 5]))
    v.update(frame, det2, skip_crowded=True)
    assert v.share(4)[0] == 1 and v.share(5)[0] == 1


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
    summary = a.live_summary()
    assert summary["people_now"] == 2
    assert summary["counts"]["staff_now"] == 1
    assert summary["counts"]["guests_now"] == 1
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


def test_waiter_standing_long_at_a_table_stays_staff(tmp_path):
    """User 12 Des: a waiter serving one table for > 60 s turned into a guest (has_sat came from table-zone time,
    not from sitting). Staff with steady staff votes must stay PELAYAN; a guest with guest votes still gets has_sat."""
    a = _make(tmp_path)  # meja_1 = [500..900, 500..900]
    state = {1: (4, 0.80), 2: (6, 0.05)}  # 1 = waiter (0.80 < lock 0.85), 2 = guest
    a.staff_votes = lambda tid: state[tid]
    t0 = 1_700_000_000.0
    for step in range(90):
        a.update(sv.Detections.merge([_det(1, 700, 750), _det(2, 720, 760)]), t0 + step)
    assert a.tracks[1].is_staff and not a.tracks[1].has_sat
    assert a.tracks[2].has_sat and not a.tracks[2].is_staff


def _vest_frame():
    """Person 1 wears a bright green vest on the torso, person 2 a grey shirt (BGR frame)."""
    frame = np.full((400, 800, 3), 90, dtype=np.uint8)
    frame[110:250, 120:180] = (40, 230, 60)  # neon green torso of the box [100, 50, 200, 350]
    return frame, sv.Detections(xyxy=np.array([[100, 50, 200, 350], [500, 50, 600, 350]], dtype=float),
                                tracker_id=np.array([1, 2]))


def test_staff_marker_works_without_a_staff_model():
    """12 Des (mentor): a bright vest/apron colour per restaurant marks staff, no training needed."""
    from rcis.config.settings import ModelsConfig
    from rcis.gender import GenderVoter
    v = GenderVoter(ModelsConfig(staff_path="", staff_marker="hijau", gender_every_n=1), "cpu", prefix="staff")
    assert v.available
    v.update(*_vest_frame())
    assert v.share(1) == (1, 1.0) and v.share(2) == (1, 0.0)


def test_staff_marker_overrides_an_unsure_staff_model():
    import torch
    from rcis.config.settings import ModelsConfig
    from rcis.gender import GenderVoter
    v = GenderVoter(ModelsConfig(staff_path="", staff_marker="40,120,120,80,255,255", gender_every_n=1), "cpu",
                    prefix="staff")
    v._model = type("M", (), {"predict": staticmethod(lambda crops, **kw: [
        type("R", (), {"probs": type("P", (), {"data": torch.tensor([0.3, 0.7])})()})() for _ in crops
    ])})()
    v.names = ["staf", "tamu"]
    v.update(*_vest_frame())
    assert v.share(1) == (1, 1.0)
    assert v.share(2)[1] == pytest.approx(0.3)  # no vest visible: the model decides


def test_uniform_marker_strengthens_the_model_but_does_not_overrule_a_sure_guest():
    """A real uniform colour is weaker than a vest (CCTV 1 dark: 44,6% of staff boxes, 2,8% of guests): it adds
    log(16) to the model's log-odds instead of replacing its vote."""
    import torch
    from rcis.config.settings import ModelsConfig
    from rcis.gender import GenderVoter
    for model_staff, expected in ((0.3, 0.87), (0.02, 0.25)):
        v = GenderVoter(ModelsConfig(staff_path="", staff_marker="40,120,120,80,255,255", staff_marker_weight=2.77,
                                     gender_every_n=1), "cpu", prefix="staff")
        v._model = type("M", (), {"predict": staticmethod(lambda crops, p=model_staff, **kw: [
            type("R", (), {"probs": type("P", (), {"data": torch.tensor([p, 1 - p])})()})() for _ in crops
        ])})()
        v.names = ["staf", "tamu"]
        v.update(*_vest_frame())
        assert v.share(1)[1] == pytest.approx(expected, abs=0.01)  # marker seen: stronger, not certain
        assert v.share(2)[1] == pytest.approx(model_staff)  # no marker: the model alone, never pushed to guest


def test_staff_marker_red_wraps_around_the_hue_circle():
    from rcis.gender import marker_share, parse_marker
    red = np.zeros((20, 20, 3), dtype=np.uint8)
    red[:, :10] = (40, 20, 230)  # red, hue ~ 175 (wraps past 179 -> 0)
    red[:, 10:] = (20, 230, 230)  # yellow
    assert marker_share(red, parse_marker("merah")) == pytest.approx(0.5)
