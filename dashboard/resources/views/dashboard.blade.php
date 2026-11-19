@extends('layout')
@section('title', 'Dashboard · CCTV Restoran')
@push('head')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
  main { gap: 20px; }
  .pagehead { display: flex; flex-wrap: wrap; gap: 14px; align-items: center; justify-content: space-between; }
  .pagehead h1 { font-size: 24px; font-weight: 800; }
  .pagehead p { margin: 4px 0 0; color: var(--text-muted); font-size: 13px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
  .toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
  .tabs { display: flex; gap: 2px; background: var(--surface-2); border: 1px solid var(--border); border-radius: 12px; padding: 4px; max-width: 100%; overflow-x: auto; }
  .tabs button { border: 0; background: none; color: var(--text-secondary); padding: 7px 14px; border-radius: 9px; font: inherit; font-weight: 600; cursor: pointer; white-space: nowrap; }
  .tabs button:hover { color: var(--text-primary); }
  .tabs button[aria-pressed="true"] { background: var(--surface-1); color: var(--text-primary); box-shadow: 0 1px 3px rgb(0 0 0 / .14); }
  .pill { display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; letter-spacing: .06em;
          padding: 3px 10px; border-radius: 999px; background: var(--surface-2); color: var(--text-muted); }
  .pill.on { background: var(--ok-soft); color: var(--ok); }
  .dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; flex: none; }
  .pill.on .dot { animation: pulse 1.6s ease-in-out infinite; }
  @keyframes pulse { 50% { opacity: .35; } }

  .banner { display: flex; gap: 12px; align-items: center; padding: 12px 16px; border-radius: 12px;
            background: var(--warn-soft); color: var(--text-primary); border: 1px solid color-mix(in srgb, var(--warn) 35%, transparent); }
  .banner svg { width: 20px; height: 20px; color: var(--warn); flex: none; }
  .banner b { display: block; }
  .banner span { color: var(--text-secondary); font-size: 13px; }

  .sec { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: -6px; }
  .sec h2 { margin: 0; font-size: 16px; font-weight: 700; color: var(--text-primary); }
  .sec span { color: var(--text-muted); font-size: 12px; }

  /* KPI cards */
  .kpis { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); }
  .kpi { display: flex; align-items: center; gap: 14px; background: var(--surface-1); border: 1px solid var(--border);
         border-radius: 14px; padding: 16px; box-shadow: var(--shadow); min-width: 0; }
  .ico { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; flex: none;
         background: var(--accent-soft); color: var(--accent); }
  .ico svg { width: 22px; height: 22px; }
  .ico.red { background: var(--live-soft); color: var(--live); }
  .ico.green { background: var(--ok-soft); color: var(--ok); }
  .ico.amber { background: var(--warn-soft); color: var(--warn); }
  .kpi .v { font-size: 26px; font-weight: 800; letter-spacing: -.02em; line-height: 1.1; font-variant-numeric: tabular-nums; }
  .kpi .v small { font-size: 15px; color: var(--text-muted); font-weight: 600; }
  .kpi .l { color: var(--text-secondary); font-size: 12.5px; margin-top: 3px; }
  .kpis.stale .v { color: var(--text-muted); }
  .kpi.soon { opacity: .6; }
  .kpi .l i { font-style: normal; font-size: 11px; font-weight: 700; padding: 1px 6px; border-radius: 999px; background: var(--surface-2); color: var(--text-muted); margin-left: 4px; }

  .live2, .wide { display: grid; gap: 16px; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); }
  .grid3 { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr)); }
  @media (max-width: 960px) { .live2, .wide { grid-template-columns: 1fr; } }
  .cardhead { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 14px; }
  .cardhead h2, .card > h2 { margin: 0; font-size: 14px; font-weight: 700; color: var(--text-primary); }
  .card > h2 { margin-bottom: 14px; }
  .card { border-radius: 16px; }
  .video { width: 100%; aspect-ratio: 16 / 9; background: #000; border-radius: 12px; object-fit: contain; display: block; }
  .novideo { aspect-ratio: 16 / 9; display: grid; place-items: center; text-align: center; padding: 16px;
             background: var(--surface-2); border-radius: 12px; color: var(--text-muted); }

  /* Floor plan: each table drawn where the camera sees it */
  .legend { display: flex; flex-wrap: wrap; gap: 6px 14px; font-size: 12px; color: var(--text-secondary); }
  .legend span { display: inline-flex; align-items: center; gap: 6px; }
  .sw { width: 12px; height: 12px; border-radius: 4px; border: 2px solid; flex: none; }
  .s-kosong { --c: var(--ok); --cs: var(--ok-soft); }
  .s-menunggu_makanan { --c: var(--warn); --cs: var(--warn-soft); }
  .s-terisi { --c: var(--live); --cs: var(--live-soft); }
  .sw.s-kosong, .sw.s-menunggu_makanan, .sw.s-terisi { border-color: var(--c); background: var(--cs); }
  .plan { position: relative; aspect-ratio: 16 / 9; background: var(--surface-2); border-radius: 12px; overflow: hidden; }
  .plan .empty { position: absolute; inset: 0; display: grid; place-items: center; text-align: center; padding: 16px; color: var(--text-muted); }
  .tbl { position: absolute; border: 2px solid var(--c); background: var(--cs); border-radius: 10px; min-width: 66px; min-height: 42px;
         display: grid; align-content: center; justify-items: center; text-align: center; padding: 2px 4px; color: var(--text-primary);
         transition: background-color .3s, border-color .3s; }
  .tbl b { font-size: 12px; line-height: 1.2; }
  .tbl span { font-size: 11px; color: var(--text-secondary); line-height: 1.2; }
  .plan.stale .tbl { opacity: .4; filter: grayscale(.6); }
  .statuslist { display: grid; gap: 6px; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); margin-top: 12px; }
  .statuslist div { display: flex; align-items: center; gap: 8px; padding: 7px 10px; border-radius: 10px; background: var(--surface-2); font-size: 12.5px; font-weight: 600; }
  .statuslist .sw { width: 10px; height: 10px; }
  .statuslist em { font-style: normal; font-weight: 500; color: var(--text-muted); margin-left: auto; text-align: right; }

  .chart { position: relative; height: 240px; }
  .chart.is-empty canvas { visibility: hidden; }
  .chart.is-empty::after { content: attr(data-empty); position: absolute; inset: 0; display: grid; place-items: center;
                           text-align: center; padding: 16px; color: var(--text-muted); background: var(--surface-2); border-radius: 12px; }
  .heat { width: 100%; border-radius: 12px; display: block; }
  .bar { height: 6px; border-radius: 3px; background: var(--series-1); min-width: 2px; }
  td .barcell { display: grid; gap: 4px; }
  .more summary { cursor: pointer; font-weight: 700; color: var(--text-secondary); list-style-position: inside; }
  .more summary:hover { color: var(--text-primary); }
  .more h2 { margin: 0 0 10px; font-size: 14px; color: var(--text-primary); }
  .foot { color: var(--text-muted); font-size: 12px; margin: 0; text-align: center; }
</style>
@endpush
@section('content')
@php
  $icon = [
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'table' => '<path d="M3 9h18M5 9v11M19 9v11M3 5h18v4H3z"/>',
    'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'fire' => '<path d="M12 22c4 0 7-3 7-7 0-5-5-7-5-12-3 2-4 5-4 7-2-1-2-3-2-3-2 2-3 5-3 8 0 4 3 7 7 7z"/>',
    'dish' => '<path d="M3 15h18M5 15a7 7 0 0 1 14 0M12 6v2M2 19h20"/>',
    'stay' => '<path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/>',
    'clean' => '<path d="M3 21h18M6 21l1-7h10l1 7M9 14V4a3 3 0 0 1 6 0v10"/>',
    'group' => '<circle cx="8" cy="8" r="3"/><circle cx="16" cy="8" r="3"/><path d="M2 20a6 6 0 0 1 12 0M10 20a6 6 0 0 1 12 0"/>',
  ];
  $svg = fn ($k) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icon[$k].'</svg>';
@endphp
<main>
  <div class="pagehead">
    <div>
      <h1>Dashboard restoran</h1>
      <p><span class="pill" id="live_dot"><span class="dot"></span><span id="live_label">OFFLINE</span></span><span id="live_note">Menghubungkan…</span></p>
    </div>
    <div class="toolbar">
      <div class="tabs" role="group" aria-label="Rentang waktu">
        @foreach ($ranges as $key => $label)
          <button data-range="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
      </div>
      <a class="btn" id="export_link" href="{{ route('export', ['range' => 'today']) }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
        Unduh rekap
      </a>
    </div>
  </div>

  <div class="banner" id="offline_banner" hidden>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
    <div><b>Kamera tidak aktif</b><span id="offline_text">Angka "Sekarang" akan muncul lagi setelah mesin analitik tersambung ke kamera.</span></div>
  </div>

  {{-- 1. Sekarang --}}
  <div class="sec"><h2>Sekarang</h2></div>
  <section class="kpis" id="live_kpis">
    <div class="kpi"><span class="ico">{!! $svg('users') !!}</span><div><div class="v" id="people_now">-</div><div class="l">Pelanggan di dalam</div></div></div>
    <div class="kpi"><span class="ico red">{!! $svg('table') !!}</span><div><div class="v" id="tables_occupied">-</div><div class="l">Meja terisi</div></div></div>
    <div class="kpi"><span class="ico green">{!! $svg('check') !!}</span><div><div class="v" id="tables_free">-</div><div class="l">Meja kosong</div></div></div>
    <div class="kpi"><span class="ico amber">{!! $svg('clock') !!}</span><div><div class="v" id="tables_waiting_food">-</div><div class="l">Menunggu makanan</div></div></div>
  </section>

  <section class="live2">
    <div class="card">
      <div class="cardhead"><h2>Kamera</h2></div>
      <div id="video_box" class="novideo">
        {{ $engineUrl ? 'Menunggu mesin analitik…' : 'Video live belum diatur: isi RCIS_ENGINE_URL di .env Laravel.' }}
      </div>
      <p class="note">Meja dikenali otomatis, tidak perlu digambar. Orang yang hanya lewat tidak dihitung duduk.</p>
    </div>
    <div class="card">
      <div class="cardhead">
        <h2>Denah meja</h2>
        <div class="legend">
          <span><i class="sw s-kosong"></i>Kosong</span>
          <span><i class="sw s-menunggu_makanan"></i>Menunggu makanan</span>
          <span><i class="sw s-terisi"></i>Sudah dapat makanan</span>
        </div>
      </div>
      <div class="plan" id="plan"><div class="empty">Menunggu data meja…</div></div>
      <div class="statuslist" id="statuslist"></div>
    </div>
  </section>

  {{-- 2. Ringkasan rentang waktu --}}
  <div class="sec"><h2 id="range_title">Ringkasan</h2><span>Pilih rentang waktu di kanan atas</span></div>
  <section class="kpis">
    <div class="kpi"><span class="ico">{!! $svg('users') !!}</span><div><div class="v" id="visitors">-</div><div class="l">Pelanggan</div></div></div>
    <div class="kpi"><span class="ico red">{!! $svg('fire') !!}</span><div><div class="v" id="busiest">-</div><div class="l" id="busiest_label">Jam tersibuk</div></div></div>
    <div class="kpi"><span class="ico amber">{!! $svg('dish') !!}</span><div><div class="v" id="food_wait">-</div><div class="l">Rata-rata makanan datang</div></div></div>
    <div class="kpi soon"><span class="ico green">{!! $svg('clean') !!}</span><div><div class="v">-</div><div class="l">Rata-rata meja dibersihkan <i>segera</i></div></div></div>
  </section>
  <p class="alert err" id="error" hidden></p>

  <section class="wide">
    <div class="card"><h2 id="series_title">Pelanggan per jam</h2><div class="chart"><canvas id="c_series"></canvas></div></div>
    <div class="card">
      <h2>Meja paling sering ditempati</h2>
      <div class="table-wrap"><table><thead><tr><th>Meja</th><th>Dipakai</th><th>Lama duduk</th><th>Makanan datang</th></tr></thead>
        <tbody id="table_rows"><tr><td colspan="4">-</td></tr></tbody></table></div>
    </div>
  </section>

  <p class="foot">Privasi: tanpa pengenalan wajah, video tidak disimpan. Orang yang keluar lalu masuk lagi dihitung kunjungan baru.</p>
</main>
@endsection
@push('scripts')
<script>
// 127.0.0.1 only works on this Mac; from a phone/laptop the engine is on the same host as this page.
const ENGINE = (raw => {
  if (!raw) return '';
  const u = new URL(raw), local = ['127.0.0.1', 'localhost'];
  if (local.includes(u.hostname) && !local.includes(location.hostname)) u.hostname = location.hostname;
  return u.origin;
})(@json($engineUrl));
let ENGINE_Q = '';  // signed ?exp=&sig= from /live, so logged-in users need no second password
const engine = path => `${ENGINE}${path}${ENGINE_Q ? (path.includes('?') ? '&' : '?') + ENGINE_Q : ''}`;
const css = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim();
const fmtDur = s => s == null ? '-' : s < 60 ? `${Math.round(s)} dtk` : s < 3600 ? `${(s / 60).toFixed(1)} mnt` : `${(s / 3600).toFixed(1)} jam`;
const fmtMin = s => s < 60 ? 'baru duduk' : s < 3600 ? `${Math.floor(s / 60)} mnt` : `${Math.floor(s / 3600)} j ${Math.floor(s % 3600 / 60)} m`;
const fmtTime = t => String(t ?? '').slice(11, 16);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
const tableName = n => esc(String(n).replace(/^meja_/, 'Meja '));
const STATUS = {kosong: 'Kosong', menunggu_makanan: 'Menunggu makanan', terisi: 'Sudah dapat makanan'};
const TITLES = @json($ranges);
Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
let range = 'today';
const charts = {};

function barChart(id, labels, datasets, opts = {}) {
  if (!Array.isArray(datasets[0]?.data)) datasets = [{data: datasets}];  // plain values = one series
  const box = document.getElementById(id).parentElement;  // no data -> friendly message instead of empty axes
  box.classList.toggle('is-empty', datasets.every(d => d.data.every(v => !v)));
  box.dataset.empty = opts.empty || 'Belum ada data untuk rentang waktu ini.';
  const colors = [css('--series-1'), css('--series-2')];
  const cfg = {
    type: 'bar',
    data: {labels, datasets: datasets.map((d, i) => ({label: d.label, data: d.data, borderRadius: 6, borderSkipped: 'start',
                                                      maxBarThickness: 28, backgroundColor: opts.colors || colors[i]}))},
    options: {
      indexAxis: opts.horizontal ? 'y' : 'x', maintainAspectRatio: false, animation: false,
      plugins: {legend: {display: datasets.length > 1, labels: {color: css('--text-secondary'), usePointStyle: true, pointStyle: 'rectRounded'}},
                tooltip: {callbacks: {label: c => opts.fmt ? opts.fmt(c.parsed[opts.horizontal ? 'x' : 'y']) : `${c.formattedValue}`}}},
      scales: {
        x: {grid: {display: !!opts.horizontal, color: css('--grid')}, border: {display: false}, ticks: {color: css('--text-secondary'), maxRotation: 0, autoSkip: true}, beginAtZero: true},
        y: {grid: {display: !opts.horizontal, color: css('--grid')}, border: {display: false}, ticks: {color: css('--text-secondary'), precision: 0}, beginAtZero: true},
      },
    },
  };
  if (charts[id]) charts[id].destroy();
  charts[id] = new Chart(document.getElementById(id), cfg);
}

// Build <img> only when there is a real URL; fall back to text if it fails to load.
function showImage(boxId, url, cls, alt, fallback, immediate = false) {
  const box = document.getElementById(boxId);
  if (!box) return;
  const img = new Image();
  img.className = cls; img.alt = alt;
  img.onload = () => box.replaceChildren(img);
  img.onerror = () => { box.className = 'novideo'; box.textContent = fallback; };
  img.src = url;
  if (immediate) box.replaceChildren(img);  // MJPEG streams may never fire onload
}

async function getJSON(url) {
  const r = await fetch(url, {cache: 'no-store', headers: {Accept: 'application/json'}});
  if (r.status === 401 || r.redirected) { location.reload(); throw new Error('sesi habis'); }
  if (!r.ok) throw new Error((await r.json().catch(() => ({}))).message || r.statusText);
  return r.json();
}

// Floor plan + status list. Positions are 0..1 of the camera image, so the plan looks like the camera view.
function renderPlan(tables, available) {
  const plan = document.getElementById('plan'), list = document.getElementById('statuslist');
  plan.classList.toggle('stale', !available);
  tables = [...tables].sort((a, b) => String(a.name).localeCompare(String(b.name), 'id', {numeric: true}));
  if (!available || !tables.length) {
    plan.innerHTML = `<div class="empty">${available
      ? 'Belum ada meja yang dikenali. Meja muncul otomatis setelah kamera melihatnya beberapa saat.'
      : 'Denah muncul saat kamera aktif.'}</div>`;
    list.innerHTML = '';
    return;
  }
  plan.innerHTML = tables.map(t => {
    const [x1, y1, x2, y2] = t.box.map(v => Math.min(1, Math.max(0, v)) * 100);
    const info = t.status === 'kosong' ? 'Kosong' : `${t.guests || '?'} tamu · ${fmtMin(t.seated_seconds)}`;
    return `<div class="tbl s-${esc(t.status)}" style="left:${x1}%;top:${y1}%;width:${x2 - x1}%;height:${y2 - y1}%"
                 title="${tableName(t.name)}: ${esc(STATUS[t.status] || t.status)}"><b>${tableName(t.name)}</b><span>${esc(info)}</span></div>`;
  }).join('');
  list.innerHTML = tables.map(t => `<div><i class="sw s-${esc(t.status)}"></i>${tableName(t.name)}<em>${esc(
    t.status === 'kosong' ? 'Kosong' : `${STATUS[t.status]} · ${fmtMin(t.seated_seconds)}`)}</em></div>`).join('');
}

async function loadStats() {
  const err = document.getElementById('error');
  try {
    const s = await getJSON(`{{ route('stats') }}?range=${range}`);
    err.hidden = true;
    const hourly = s.bucket === 'hour';
    document.getElementById('range_title').textContent = `Ringkasan · ${TITLES[range]}`;
    document.getElementById('visitors').textContent = s.visitors;
    document.getElementById('food_wait').textContent = fmtDur(s.avg_food_wait_seconds);
    const peakIdx = s.series.in.reduce((best, v, i, arr) => v > arr[best] ? i : best, 0);
    document.getElementById('busiest_label').textContent = hourly ? 'Jam tersibuk' : 'Hari tersibuk';
    document.getElementById('busiest').textContent = !s.series.in[peakIdx] ? '-'
      : hourly ? `${s.series.labels[peakIdx]}:00` : s.series.labels[peakIdx].slice(5).split('-').reverse().join('/');

    const max = Math.max(1, ...s.tables.map(t => t.sessions));
    document.getElementById('table_rows').innerHTML = s.tables.map(t =>
      `<tr><td><b>${tableName(t.table)}</b></td><td><div class="barcell">${esc(t.sessions)}×<div class="bar" style="width:${100 * t.sessions / max}%"></div></div></td>` +
      `<td>${fmtDur(t.avg_seated_seconds)}</td><td>${fmtDur(t.avg_wait_seconds)}</td></tr>`).join('')
      || '<tr><td colspan="4" class="note">Belum ada meja yang ditempati pada rentang ini.</td></tr>';

    document.getElementById('series_title').textContent = hourly ? 'Pelanggan per jam' : 'Pelanggan per hari';
    barChart('c_series', s.series.labels.map(l => hourly ? `${l}:00` : l.slice(5).split('-').reverse().join('/')),
             [{label: 'Masuk', data: s.series.in}, {label: 'Keluar', data: s.series.out}], {empty: 'Belum ada pelanggan pada rentang ini.'});

  } catch (e) {
    err.textContent = `Gagal memuat statistik: ${e.message}`;
    err.hidden = false;
  }
}

async function loadLive() {
  try {
    const l = await getJSON(`{{ route('live') }}`);
    ENGINE_Q = l.engine_query || '';
    const on = !!l.available;
    document.getElementById('live_dot').classList.toggle('on', on);
    document.getElementById('live_label').textContent = on ? 'LIVE' : 'OFFLINE';
    document.getElementById('live_note').textContent = on
      ? (l.fps ? `Diperbarui otomatis · ${l.fps.toFixed(1)} FPS` : 'Mesin analitik aktif')
      : (l.updated_at ? `Data live terakhir pukul ${fmtTime(l.updated_at)}` : 'Mesin analitik belum mengirim data');
    document.getElementById('offline_banner').hidden = on;
    if (!on) document.getElementById('offline_text').textContent = l.updated_at
      ? `Data live terakhir pukul ${fmtTime(l.updated_at)}. Jalankan mesin analitik atau cek koneksi kamera.`
      : 'Mesin analitik belum pernah mengirim data. Jalankan: bash scripts/uji.sh';
    document.getElementById('live_kpis').classList.toggle('stale', !on);
    const tables = on ? l.tables || [] : [], total = tables.length;
    document.getElementById('people_now').textContent = on ? (l.people_now ?? 0) : '-';
    document.getElementById('tables_occupied').innerHTML = !on ? '-' : total ? `${l.tables_occupied ?? 0}<small> / ${total}</small>` : (l.tables_occupied ?? 0);
    document.getElementById('tables_free').textContent = on && total ? tables.filter(t => t.status === 'kosong').length : '-';
    document.getElementById('tables_waiting_food').textContent = on ? (l.tables_waiting_food ?? 0) : '-';
    renderPlan(tables, on);
    if (on && ENGINE && !document.querySelector('#video_box img')) {
      document.getElementById('video_box').className = '';
      showImage('video_box', engine('/video'), 'video', 'Video live dengan kotak deteksi', 'Video live tidak bisa dibuka dari perangkat ini.', true);
    }
  } catch (e) { /* engine or server restarting: try again next tick */ }
}

document.querySelectorAll('.tabs button').forEach(b => b.addEventListener('click', () => {
  range = b.dataset.range;
  document.getElementById('export_link').href = `{{ route('export') }}?range=${range}`;
  document.querySelectorAll('.tabs button').forEach(x => x.setAttribute('aria-pressed', x === b));
  loadStats();
}));
addEventListener('themechange', loadStats);  // chart colors are read from CSS when drawn
loadStats(); loadLive();
setInterval(loadStats, 15000);
setInterval(loadLive, 3000);
</script>
@endpush
