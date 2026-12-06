"""
Kitchen CCTV (location "dapur"): people only (rancangan_ide/FITUR.md, Dapur).

D1 / D11: people in the kitchen, one kitchen_staff row per minute (average and most at once).
D2: nobody in the kitchen for kitchen_empty_minutes while the restaurant is open.
D12 (people after hours) is the Security after-hours alert, switched by camera.after_hours_people.
Plates on the pass (D3/D4/D5) were dropped 6 Dec 2026 (no pass video to prove them): ~/Documents/RANCANGAN_RCIS/FITUR_DIHAPUS.md.
"""

from __future__ import annotations

from typing import List, Optional, Tuple

from rcis.config.settings import AnalyticsConfig
from rcis.storage import Storage

Alert = Tuple[str, str]  # (alert type, Telegram text)


class Kitchen:
    def __init__(self, cfg: AnalyticsConfig, storage: Optional[Storage] = None) -> None:
        self.cfg = cfg
        self.storage = storage
        self._now = 0.0
        self._empty_since: Optional[float] = None
        self._empty_alerted = False
        self._minute: Optional[int] = None  # D1/D2: people seen in the current minute, stored when it ends
        self._people: List[int] = []

    def update(self, t: float, people: int, is_open: bool) -> List[Alert]:
        """Returns alerts to send."""
        self._now = t
        alerts: List[Alert] = []
        minute = int(t // 60)
        if minute != self._minute:
            if self._people and self.storage is not None:
                self.storage.add_kitchen_staff(self._minute * 60, sum(self._people) / len(self._people), max(self._people))
            self._minute, self._people = minute, []
        self._people.append(people)

        if people == 0 and is_open:
            self._empty_since = t if self._empty_since is None else self._empty_since
            if (self.cfg.kitchen_empty_minutes and not self._empty_alerted
                    and t - self._empty_since >= self.cfg.kitchen_empty_minutes * 60):
                self._empty_alerted = True
                alerts.append(("kitchen_empty", f"Dapur kosong {self.cfg.kitchen_empty_minutes:g} menit di jam buka"))
        else:
            self._empty_since, self._empty_alerted = None, False
        return alerts

    def live(self) -> dict:
        """Kitchen numbers for live_status.counts_json (dashboard D2)."""
        return {"empty_seconds": None if self._empty_since is None else round(self._now - self._empty_since)}
