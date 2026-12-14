"""Make the labelling sheets for the gold set (PEKERJAAN.md 3.1): one picture row per tracked person + a YAML template.

    PYTHONPATH=src .venv/bin/python scripts/lembar_label.py data/eval/rekaman_12jul.pkl \
        data/videos/bababistro/Floor_utama_A5_12 --out /tmp/lembar_12jul

The user looks at the sheets and writes staf / tamu / tidak_jelas per track ID in data/eval/gold_12jul.yaml
(template written next to the recording), plus the dark-dress guests under tamu_sulit. Privacy: the sheets hold
crops of guests, so --out must be OUTSIDE the project and is deleted after labelling (CLAUDE.md rule 2).
"""

import argparse
import pickle
import sys
from collections import defaultdict
from pathlib import Path

import cv2
import numpy as np

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "src"))

from rcis.replay import stamp  # noqa: E402
from rcis.video.file_source import ClipFolderSource, FileVideoSource  # noqa: E402

PER_TRACK, MIN_SECONDS, ROW_H, PER_SHEET = 4, 2.0, 160, 15


def wanted(frames) -> dict:
    """track id -> up to PER_TRACK frame times spread over its life (tracks shorter than MIN_SECONDS skipped)."""
    seen = defaultdict(list)
    for fr in frames:
        for tid in fr.tracked[2]:
            seen[int(tid)].append(fr.t)
    out = {}
    for tid, ts in seen.items():
        if ts[-1] - ts[0] >= MIN_SECONDS:
            out[tid] = [ts[int(i)] for i in np.linspace(0, len(ts) - 1, PER_TRACK)]
    return out


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("recording")
    ap.add_argument("source")
    ap.add_argument("--out", required=True)
    args = ap.parse_args()
    out = Path(args.out).resolve()
    if ROOT in out.parents or out == ROOT:
        raise SystemExit("--out harus di luar folder project (potongan wajah tamu tidak boleh di repo)")
    rec = pickle.load(open(args.recording, "rb"))
    frames = rec["frames"]
    want = wanted(frames)
    by_t = {round(fr.t, 3): fr for fr in frames}
    need = defaultdict(list)  # time -> track ids to crop
    for tid, ts in want.items():
        for t in ts:
            need[round(t, 3)].append(tid)
    src = ClipFolderSource(args.source) if Path(args.source).is_dir() else FileVideoSource(args.source)
    crops = defaultdict(list)
    src.open()
    t0 = None
    for fd in src.frames():
        t = fd.wall_time if fd.wall_time is not None else (t0 := t0 or frames[0].t) + fd.timestamp_sec
        key = round(t, 3)
        if key not in need:
            continue
        fr = by_t[key]
        for tid in need.pop(key):
            i = list(fr.tracked[2]).index(tid)
            x1, y1, x2, y2 = (int(v) for v in fr.tracked[0][i])
            c = fd.frame[max(y1, 0):y2, max(x1, 0):x2]
            if c.size:
                crops[tid].append((t, cv2.resize(c, (max(1, int(c.shape[1] * ROW_H / c.shape[0])), ROW_H))))
        if not need:
            break
    src.release()
    out.mkdir(parents=True, exist_ok=True)
    rows_dir = out / "rows"
    rows_dir.mkdir(exist_ok=True)
    tids = sorted(crops)
    for tid in tids:
        cv2.imwrite(str(rows_dir / f"id_{tid}.jpg"), np.hstack([c for _, c in crops[tid]]), [cv2.IMWRITE_JPEG_QUALITY, 85])
    for s in range(0, len(tids), PER_SHEET):
        rows = []
        for tid in tids[s:s + PER_SHEET]:
            row = np.hstack([c for _, c in crops[tid]])
            label = np.full((ROW_H, 220, 3), 255, np.uint8)
            cv2.putText(label, f"ID {tid}", (10, 60), cv2.FONT_HERSHEY_SIMPLEX, 1.2, (0, 0, 0), 2)
            cv2.putText(label, stamp(crops[tid][0][0]), (10, 110), cv2.FONT_HERSHEY_SIMPLEX, 0.8, (80, 80, 80), 2)
            rows.append(np.hstack([label, row]))
        width = max(r.shape[1] for r in rows)
        sheet = np.vstack([np.pad(r, ((0, 0), (0, width - r.shape[1]), (0, 0)), constant_values=255) for r in rows])
        cv2.imwrite(str(out / f"lembar_{s // PER_SHEET + 1:02d}.jpg"), sheet, [cv2.IMWRITE_JPEG_QUALITY, 80])
    yaml_name = Path(args.recording).stem.replace("rekaman", "gold") + ".yaml"
    template = Path(args.recording).with_name(Path(args.recording).stem.replace("rekaman", "gold") + "_template.yaml")
    template.write_text(
        "# Isi lalu simpan sebagai gold_<hari>.yaml (PEKERJAAN.md 3.1). staf / tamu / tidak_jelas per ID.\n"
        "tracks:\n" + "".join(f"  {tid}: ?   # mulai {stamp(crops[tid][0][0])}\n" for tid in tids)
        + "tamu_sulit: []   # ID tamu berbaju gelap/bergaun (M3)\n"
        "orang_unik: 0    # jumlah orang berbeda yang terlihat di klip (M6)\n"
        "sesi:            # satu baris per kelompok yang duduk\n"
        "  # - {meja: meja_3, duduk: '12:03:10', orang: 2, makanan: '12:15:40'}\n")
    _write_html(out, yaml_name, [(tid, stamp(crops[tid][0][0])) for tid in tids])
    print(f"{len(tids)} track -> {out} ({(len(tids) + PER_SHEET - 1) // PER_SHEET} lembar). Web: {out / 'index.html'}. Template: {template}")
    print("Hapus folder lembar setelah selesai memberi label (privasi).")
    return 0


def _write_html(out: Path, yaml_name: str, items: list[tuple[int, str]]) -> None:
    """Write a private local HTML checklist beside the crops so the user can tick labels in a browser."""
    import json
    rows_json = json.dumps([{"id": tid, "time": ts} for tid, ts in items])
    html = f"""<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Label Gold Set · {yaml_name}</title>
<style>
  body{{margin:0;background:#111413;color:#e6e9e7;font:14px/1.45 -apple-system,BlinkMacSystemFont,sans-serif}}
  .top{{position:sticky;top:0;z-index:10;background:#161918;border-bottom:1px solid #2a302d;padding:12px 20px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between}}
  .top h1{{font-size:16px;margin:0}} .top small{{color:#8e9692}}
  .actions{{display:flex;gap:8px;align-items:center;flex-wrap:wrap}}
  button{{font:inherit;font-weight:600;border:1px solid #353c38;background:#1e2321;color:#e6e9e7;padding:6px 12px;border-radius:7px;cursor:pointer}}
  button.pri{{background:#2f6b4f;border-color:#2f6b4f;color:#fff}}
  .list{{max-width:1160px;margin:18px auto;padding:0 16px 40px;display:grid;gap:12px}}
  .card{{background:#161918;border:1px solid #272c2a;border-radius:10px;padding:12px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:14px;align-items:center}}
  @media(max-width:850px){{.card{{grid-template-columns:1fr}}}}
  .pic{{display:flex;gap:12px;align-items:center;overflow-x:auto}}
  .pic img{{height:130px;border-radius:6px;border:1px solid #2a302d;background:#000}}
  .meta{{min-width:80px}} .meta b{{font-size:17px;display:block}} .meta span{{color:#8e9692;font-size:12px}}
  .ctrl{{display:grid;gap:8px}}
  .grp{{display:flex;gap:4px;flex-wrap:wrap;align-items:center}}
  .grp label{{font-size:12px;color:#8e9692;width:62px}}
  .grp button{{padding:4px 10px;font-size:12.5px;font-weight:500}}
  .grp button.on{{background:#2f6b4f;border-color:#6db592;color:#fff;font-weight:600}}
  .grp button.on-warn{{background:#9a6a0a;border-color:#e4b54c;color:#fff;font-weight:600}}
  .chk{{display:flex;align-items:center;gap:6px;font-size:12.5px;color:#c2c7c4;cursor:pointer;margin-left:62px}}
</style></head>
<body>
<div class="top">
  <div><h1>Label Foto Gold Set ({yaml_name})</h1><small id="stat">0 / {len(items)} terisi · Foto lokal di /tmp, hapus setelah selesai</small></div>
  <div class="actions">
    <label style="font-size:12.5px;color:#a9b0ad">Orang unik: <input id="unik" type="number" min="0" value="0" style="width:64px;padding:4px 6px;background:#111413;color:#fff;border:1px solid #353c38;border-radius:6px"></label>
    <button onclick="copyYaml()">Salin YAML</button>
    <button class="pri" onclick="dlYaml()">Unduh {yaml_name}</button>
  </div>
</div>
<div class="list" id="list"></div>
<script>
const ITEMS = {rows_json};
const state = {{}};
ITEMS.forEach(x => state[x.id] = {{role:'?', gender:'', age:'', sulit:false, time:x.time}});
function setVal(id, k, v) {{ state[id][k] = v; render(); }}
function render() {{
  let done = 0;
  document.getElementById('list').innerHTML = ITEMS.map(x => {{
    const s = state[x.id]; if (s.role !== '?') done++;
    const btn = (k, v, lbl, cls='on') => `<button class="${{s[k]===v?cls:''}}" onclick="setVal(${{x.id}},'${{k}}','${{v}}')">${{lbl}}</button>`;
    return `<div class="card">
      <div class="pic"><div class="meta"><b>ID ${{x.id}}</b><span>${{x.time}}</span></div><img src="rows/id_${{x.id}}.jpg" alt="ID ${{x.id}}"></div>
      <div class="ctrl">
        <div class="grp"><label>Peran</label>${{btn('role','staf','Pelayan / Pegawai')}}${{btn('role','tamu','Tamu')}}${{btn('role','tidak_jelas','Tidak jelas','on-warn')}}</div>
        <div class="grp"><label>Gender</label>${{btn('gender','laki-laki','Laki-laki')}}${{btn('gender','perempuan','Perempuan')}}${{btn('gender','','-')}}</div>
        <div class="grp"><label>Usia</label>${{btn('age','dewasa','Dewasa')}}${{btn('age','anak','Anak-anak')}}${{btn('age','','-')}}</div>
        <label class="chk"><input type="checkbox" ${{s.sulit?'checked':''}} onchange="setVal(${{x.id}},'sulit',this.checked)"> Tamu baju gelap / gaun (kasus sulit)</label>
      </div>
    </div>`;
  }}).join('');
  document.getElementById('stat').textContent = `${{done}} / ${{ITEMS.length}} terisi · Foto lokal di /tmp, hapus setelah selesai`;
}}
function buildYaml() {{
  const sulit = ITEMS.filter(x => state[x.id].sulit).map(x => x.id);
  const unik = Number(document.getElementById('unik').value || 0);
  const lines = ['# Hasil checklist gold set (PEKERJAAN.md 3.1)', 'tracks:'];
  ITEMS.forEach(x => {{
    const s = state[x.id];
    const extra = [s.gender, s.age].filter(Boolean).join(', ');
    lines.push(`  ${{x.id}}: ${{s.role}}   # mulai ${{s.time}}${{extra ? ' · ' + extra : ''}}`);
  }});
  const map = (k, key) => [key + ':'].concat(ITEMS.filter(x => state[x.id][k]).map(x => `  ${{x.id}}: ${{state[x.id][k]}}`));
  lines.push(...map('gender', 'jk'), ...map('age', 'usia'));  // scripts/uji_gender.py (issue #2)
  lines.push(`tamu_sulit: [${{sulit.join(', ')}}]`, `orang_unik: ${{unik}}`, 'sesi:');
  return lines.join('\\n') + '\\n';
}}
function copyYaml() {{ navigator.clipboard.writeText(buildYaml()); alert('YAML disalin ke clipboard.'); }}
function dlYaml() {{
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([buildYaml()], {{type:'text/yaml'}}));
  a.download = '{yaml_name}'; a.click();
}}
render();
</script></body></html>"""
    (out / "index.html").write_text(html)


if __name__ == "__main__":
    sys.exit(main())
