"""scripts/simpan_riwayat.py: the conversation since the last /compact becomes readable Markdown."""

import importlib.util
import json
from datetime import datetime
from pathlib import Path

_spec = importlib.util.spec_from_file_location("simpan_riwayat", Path(__file__).parents[2] / "scripts" / "simpan_riwayat.py")
riwayat = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(riwayat)


def _line(**d):
    return json.dumps(d)


def test_only_the_part_since_the_last_compact_is_saved_as_text():
    lines = [
        _line(type="user", message={"content": "lama, sudah diringkas"}),
        _line(type="system", subtype="compact_boundary"),
        _line(type="user", isCompactSummary=True, message={"content": "ringkasan otomatis"}),
        _line(type="user", message={"content": "tambah fitur pengunjung <system-reminder>rahasia sistem</system-reminder>"}),
        _line(type="assistant", message={"content": [{"type": "thinking", "thinking": "pikiran"},
                                                     {"type": "tool_use", "name": "Bash", "input": {"description": "Jalankan test"}},
                                                     {"type": "text", "text": "Selesai, test lulus."}]}),
        _line(type="user", message={"content": [{"type": "tool_result", "content": "isi file panjang"}]}),
        "bukan json",
    ]
    md = riwayat.to_markdown(lines, "manual", datetime(2026, 12, 2, 9, 30))
    assert "Disimpan 2026-12-02 09:30" in md
    assert "**Saya:** tambah fitur pengunjung" in md
    assert "- 🔧 Bash: Jalankan test" in md and "**Claude:** Selesai, test lulus." in md
    for gone in ("lama, sudah diringkas", "ringkasan otomatis", "rahasia sistem", "pikiran", "isi file panjang"):
        assert gone not in md
