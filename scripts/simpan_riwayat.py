"""PreCompact hook (Claude Code): save the conversation since the last /compact as Markdown before it is summarized.

Reads the hook JSON on stdin ({"transcript_path": ..., "trigger": "manual"|"auto"}) and writes
data/riwayat/data_YYYY-MM-DD_HHMM.md + data/riwayat/data.md (latest copy). Only user/assistant text and one line per
tool call are kept; tool results and thinking are left out (large, and results can hold file contents).
data/riwayat/ is gitignored: the chat can contain things the user pasted, never commit or share it.

    echo '{"transcript_path": "/path/session.jsonl", "trigger": "manual"}' | python3 scripts/simpan_riwayat.py
"""

import json
import re
import sys
from datetime import datetime
from pathlib import Path

OUT = Path(__file__).resolve().parents[1] / "data" / "riwayat"


def _text(content) -> list:
    """(kind, text) parts of one message: plain text and tool calls only."""
    if isinstance(content, str):
        return [("text", content)]
    parts = []
    for b in content or []:
        if b.get("type") == "text":
            parts.append(("text", b.get("text", "")))
        elif b.get("type") == "tool_use":
            inp = b.get("input") or {}
            what = inp.get("description") or inp.get("file_path") or inp.get("query") or ""
            parts.append(("tool", f"{b.get('name')}: {what}".strip(": ")))
    return parts


def to_markdown(lines, trigger: str, now: datetime) -> str:
    """Entries after the last compact boundary, as Markdown (oldest first)."""
    entries = []
    for line in lines:
        try:
            d = json.loads(line)
        except ValueError:
            continue
        if d.get("type") == "system" and d.get("subtype") == "compact_boundary":
            entries = []  # only what this compact is about to summarize
            continue
        if d.get("type") not in ("user", "assistant") or d.get("isSidechain") or d.get("isCompactSummary"):
            continue
        entries.append(d)

    out = [f"# Riwayat percakapan sebelum compact ({trigger})", "", f"Disimpan {now:%Y-%m-%d %H:%M}.", ""]
    for d in entries:
        who = "Saya" if d["type"] == "user" else "Claude"
        for kind, text in _text((d.get("message") or {}).get("content")):
            text = re.sub(r"<system-reminder>.*?</system-reminder>", "", text, flags=re.S).strip()
            if not text:
                continue
            out.append(f"- 🔧 {text}" if kind == "tool" else f"**{who}:** {text}\n")
    return "\n".join(out) + "\n"


def main() -> int:
    hook = json.load(sys.stdin)
    path = Path(hook.get("transcript_path") or "")
    if not path.is_file():
        return 0  # nothing to save; never block the compact
    now = datetime.now()
    with path.open(encoding="utf-8", errors="ignore") as f:
        md = to_markdown(f, hook.get("trigger", "?"), now)
    OUT.mkdir(parents=True, exist_ok=True)
    (OUT / f"data_{now:%Y-%m-%d_%H%M}.md").write_text(md, encoding="utf-8")
    (OUT / "data.md").write_text(md, encoding="utf-8")
    print(json.dumps({"systemMessage": f"Riwayat disimpan: data/riwayat/data_{now:%Y-%m-%d_%H%M}.md"}))
    return 0


if __name__ == "__main__":
    sys.exit(main())
