@extends('layout')
@section('title', 'Dashboard · CCTV Restoran')
@push('head')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
  .pagehead { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; justify-content: space-between; }
  .pagehead p { margin: 2px 0 0; color: var(--text-muted); font-size: 13px; }
  .toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
  .tabs { display: flex; gap: 2px; background: var(--surface-2); border: 1px solid var(--border); border-radius: 10px; padding: 3px; width: fit-content; max-width: 100%; overflow-x: auto; }
  .tabs button { border: 0; background: none; color: var(--text-secondary); padding: 6px 12px; border-radius: 7px; font: inherit; font-weight: 500; cursor: pointer; white-space: nowrap; }
  .tabs button:hover { color: var(--text-primary); }
  .tabs button[aria-pressed="true"] { background: var(--surface-1); color: var(--text-primary); box-shadow: 0 1px 3px rgb(0 0 0 / .12); }
  .section-title { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; margin: 8px 0 -4px; }
  .section-title h2 { margin: 0; font-size: 15px; color: var(--text-primary); }
  .section-title span { color: var(--text-muted); font-size: 12px; }
  .two { display: grid; gap: 16px; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
  @media (max-width: 900px) { .two { grid-template-columns: 1fr; } }
  .cardhead { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 12px; }
  .cardhead h2 { margin: 0; }
  .pill { display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; letter-spacing: .06em;
          padding: 3px 9px; border-radius: 999px; background: var(--surface-2); color: var(--text-muted); }
  .pill.on { background: var(--live-soft); color: var(--live); }
  .dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; flex: none; }
  .pill.on .dot { animation: pulse 1.6s ease-in-out infinite; }
  @keyframes pulse { 50% { opacity: .35; } }
  .video { width: 100%; aspect-ratio: 16 / 9; background: #000; border-radius: 10px; object-fit: contain; display: block; }
  .novideo { aspect-ratio: 16 / 9; display: grid; place-items: center; text-align: center; padding: 16px;
             background: var(--surface-2); border: 1px dashed var(--border); border-radius: 10px; color: var(--text-muted); }
  .kpis .tile { position: relative; overflow: hidden; }
  .kpis .tile::before { content: ""; position: absolute; inset: 0 auto 0 0; width: 3px; background: var(--accent); opacity: .7; }
  .kpis .tile.free::before { background: var(--ok); }
  .kpis .tile.wait::before { background: var(--warn); }
  .kpis .tile.busy::before { background: var(--live); }
  .v small { font-size: 15px; color: var(--text-muted); font-weight: 600; }

  /* Floor plan: each table drawn where the camera sees it */
  .legend { display: flex; flex-wrap: wrap; gap: 6px 14px; font-size: 12px; color: var(--text-secondary); margin-bottom: 10px; }
  .legend span { display: inline-flex; align-items: center; gap: 6px; }
  .sw { width: 12px; height: 12px; border-radius: 4px; border: 2px solid; flex: none; }
  .s-kosong { --c: var(--ok); --cs: var(--ok-soft); }
  .s-menunggu_makanan { --c: var(--warn); --cs: var(--warn-soft); }
  .s-terisi { --c: var(--live); --cs: var(--live-soft); }
  .sw.s-kosong, .sw.s-menunggu_makanan, .sw.s-terisi { border-color: var(--c); background: var(--cs); }
  .plan { position: relative; aspect-ratio: 16 / 9; background: var(--surface-2); border-radius: 10px; overflow: hidden;
          border: 1px solid var(--border);
          background-image: linear-gradient(var(--grid) 1px, transparent 1px), linear-gradient(90deg, var(--grid) 1px, transparent 1px);
          background-size: 10% 10%; }
  .plan .empty { position: absolute; inset: 0; display: grid; place-items: center; text-align: center; padding: 16px; color: var(--text-muted); }
  .tbl { position: absolute; border: 2px solid var(--c); background: var(--cs); border-radius: 8px; min-width: 64px; min-height: 40px;
         display: grid; align-content: center; justify-items: center; text-align: center; padding: 2px 4px; color: var(--text-primary);
         transition: background-color .3s, border-color .3s; }
  .tbl b { font-size: 12px; line-height: 1.2; }
  .tbl span { font-size: 11px; color: var(--text-secondary); line-height: 1.2; }
  .plan.stale .tbl { opacity: .45; }
  .statuslist { display: grid; gap: 6px; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); margin-top: 12px; }
  .statuslist div { display: flex; align-items: center; gap: 8px; padding: 6px 8px; border-radius: 8px; background: var(--surface-2); font-size: 12px; }
  .statuslist .sw { width: 10px; height: 10px; }
  .statuslist em { font-style: normal; color: var(--text-muted); margin-left: auto; text-align: right; }

  .chart { position: relative; height: 240px; }
  .heat { width: 100%; border-radius: 10px; display: block; }
  .bar { height: 6px; border-radius: 3px; background: var(--series-1); min-width: 2px; }
  td .barcell { display: grid; gap: 3px; }
</style>
@endpush
@section('content')
<main>
  <div class="pagehead">
    <div>
      <h1>Dashboard restoran</h1>
      <p>Semua data anonim dari kamera, diperbarui otomatis. Tidak ada pengenalan wajah.</p>
    </div>
    <div class="toolbar">
      <div class="tabs" role="group" aria-label="Rentang waktu">
        @foreach ($ranges as $key => $label)
          <button data-range="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
      </div>
      <a class="btn" id="export_link" href="{{ route('export', ['range' => 'today']) }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
        Unduh rekap (CSV)
      </a>
    </div>
  </div>

  {{-- 1. Right now --}}
  <div class="section-title"><h2>Kondisi sekarang</h2><span id="live_note">Mesin analitik belum mengirim data.</span></div>
  <section class="tiles kpis">
    <div class="tile"><div class="v" id="people_now">-</div><div class="l">Orang di dalam</div></div>
    <div class="tile busy"><div class="v" id="tables_occupied">-</div><div class="l">Meja ada tamu</div></div>
    <div class="tile free"><div class="v" id="tables_free">-</div><div class="l">Meja kosong</div></div>
    <div class="tile wait"><div class="v" id="tables_waiting_food">-</div><div class="l">Meja menunggu makanan</div></div>
  </section>

  <section class="two">
    <div class="card">
      <div class="cardhead"><h2>Denah meja</h2><span class="pill" id="live_dot"><span class="dot"></span><span id="live_label">OFFLINE</span></span></div>
      <div class="legend">
        <span><i class="sw s-kosong"></i>Kosong</span>
        <span><i class="sw s-menunggu_makanan"></i>Ada tamu, menunggu makanan</span>
        <span><i class="sw s-terisi"></i>Ada tamu, makanan sudah datang</span>
      </div>
      <div class="plan" id="plan"><div class="empty">Menunggu data meja…</div></div>
      <div class="statuslist" id="statuslist"></div>
      <p class="note">Meja dikenali otomatis dari kamera (tidak perlu digambar), posisinya di denah sama dengan di gambar kamera.
        Meja dianggap "ada tamu" setelah orang duduk sebentar, jadi orang yang hanya lewat tidak dihitung.</p>
    </div>
    <div class="card">
      <div class="cardhead"><h2>Live CCTV</h2></div>
      <div id="video_box" class="novideo">
        {{ $engineUrl ? 'Menunggu mesin analitik (bash scripts/run_engine.sh)…' : 'Video live belum diatur: isi RCIS_ENGINE_URL di .env Laravel.' }}
      </div>
      <p class="note">Kotak hijau di video = meja yang dikenali. Angka di bawah orang = lama di ruangan.</p>
    </div>
  </section>

  {{-- 2. Selected period --}}
  <div class="section-title"><h2 id="range_title">Ringkasan</h2><span>Pilih rentang waktu di kanan atas.</span></div>
  <section class="card">
    <div class="tiles kpis">
      <div class="tile"><div class="v" id="visitors">-</div><div class="l">Pengunjung</div></div>
      <div class="tile"><div class="v" id="groups_total">-</div><div class="l">Rombongan duduk di meja</div></div>
      <div class="tile"><div class="v" id="avg_dwell">-</div><div class="l">Rata-rata lama di restoran</div></div>
      <div class="tile wait"><div class="v" id="food_wait">-</div><div class="l">Rata-rata tunggu makanan</div></div>
      <div class="tile"><div class="v" id="peak_people">-</div><div class="l">Paling ramai (orang sekaligus)</div></div>
    </div>
    <p class="note">Orang yang keluar lalu masuk lagi dihitung sebagai kunjungan baru, karena sistem tidak mengenali identitas.</p>
    <p class="note err" id="error" hidden></p>
  </section>

  <section class="grid">
    <div class="card">
      <h2>Meja paling sering dipakai</h2>
      <div class="table-wrap"><table><thead><tr><th>Meja</th><th>Dipakai</th><th>Lama duduk</th><th>Tunggu makanan</th></tr></thead>
        <tbody id="table_rows"><tr><td colspan="4">-</td></tr></tbody></table></div>
      <p class="note">"Dipakai" = berapa kali meja diduduki rombongan. Lama duduk muncul setelah tamu pergi.</p>
    </div>
    <div class="card"><h2 id="series_title">Pengunjung masuk / keluar per jam</h2><div class="chart"><canvas id="c_series"></canvas></div></div>
    <div class="card">
      <h2 id="doors_title">Pintu paling ramai</h2>
      <div class="chart" style="height:200px"><canvas id="c_doors"></canvas></div>
      <p class="note" id="doors_note"></p>
    </div>
    <div class="card">
      <h2>Jenis rombongan</h2>
      <div class="chart" style="height:200px"><canvas id="c_groups"></canvas></div>
      <p class="note">Dari jumlah orang yang duduk bersama di satu meja. Tidak menebak usia atau hubungan.</p>
    </div>
    <div class="card">
      <h2>Tunggu makanan per jenis rombongan (menit)</h2>
      <div class="chart" style="height:200px"><canvas id="c_wait"></canvas></div>
      <p class="note">Dari tamu duduk sampai piring berisi makanan muncul di meja.</p>
    </div>
    <div class="card">
      <h2>Area ruangan</h2>
      <div class="table-wrap"><table><thead><tr><th>Area</th><th>Rombongan</th><th>Lama duduk</th><th>Tunggu makanan</th></tr></thead>
        <tbody id="area_rows"><tr><td colspan="4">-</td></tr></tbody></table></div>
      <p class="note">Ruangan dibagi otomatis dari posisi meja di gambar. "Depan" = paling dekat kamera.</p>
    </div>
    <div class="card">
      <h2>Laki-laki / perempuan</h2>
      <div class="chart" style="height:160px"><canvas id="c_gender"></canvas></div>
      <p class="note">Perkiraan statistik dari model, akurasi terbatas. Tidak mengenali siapa pun.</p>
    </div>
    <div class="card">
      <h2>Log alert keamanan</h2>
      <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Jenis</th><th>Zona</th><th>Foto (wajah diburamkan)</th></tr></thead>
        <tbody id="alert_rows"><tr><td colspan="4">-</td></tr></tbody></table></div>
    </div>
    @if ($engineUrl)
      <div class="card"><h2>Heatmap posisi</h2><div id="heat_box" class="note">Heatmap belum ada.</div>
        <p class="note">Warna makin terang = makin sering ada orang di titik itu.</p></div>
    @endif
  </section>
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
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
const tableName = n => esc(String(n).replace(/^meja_/, 'Meja '));
const SIDE = {kiri: 'Kiri', kanan: 'Kanan', depan: 'Depan', belakang: 'Belakang'};
const ALERT = {restricted_zone: 'Zona terlarang', loitering: 'Berdiam terlalu lama', after_hours: 'Di luar jam operasional'};
const STATUS = {kosong: 'Kosong', menunggu_makanan: 'Menunggu makanan', terisi: 'Makanan sudah datang'};
const TITLES = @json($ranges);
const GROUPS = @json(\App\Services\StatsService::GROUPS);
Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
let range = 'today';
const charts = {};

function barChart(id, labels, datasets, opts = {}) {
  if (!Array.isArray(datasets[0]?.data)) datasets = [{data: datasets}];  // plain values = one series
  const colors = [css('--series-1'), css('--series-2')];
  const cfg = {
    type: 'bar',
    data: {labels, datasets: datasets.map((d, i) => ({label: d.label, data: d.data, borderRadius: 5, borderSkipped: 'start',
                                                      maxBarThickness: 28, backgroundColor: opts.colors || colors[i]}))},
    options: {
      indexAxis: opts.horizontal ? 'y' : 'x', maintainAspectRatio: false, animation: false,
      plugins: {legend: {display: datasets.length > 1, labels: {color: css('--text-secondary'), usePointStyle: true, pointStyle: 'rectRounded'}},
                tooltip: {callbacks: {label: c => opts.fmt ? opts.fmt(c.parsed[opts.horizontal ? 'x' : 'y']) : `${c.formattedValue}`}}},
      scales: {
        x: {grid: {display: !!opts.horizontal, color: css('--grid')}, border: {display: false}, ticks: {color: css('--text-secondary')}, beginAtZero: true},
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
  if (!tables.length) {
    plan.innerHTML = `<div class="empty">${available
      ? 'Belum ada meja yang dikenali. Meja muncul otomatis setelah kamera melihatnya beberapa saat.'
      : 'Mesin analitik mati, denah tidak diperbarui.'}</div>`;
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
    document.getElementById('range_title').textContent = `Ringkasan · ${TITLES[range]}`;
    document.getElementById('visitors').textContent = s.visitors;
    document.getElementById('groups_total').textContent = s.groups.total;
    document.getElementById('peak_people').textContent = s.peak_people;
    document.getElementById('avg_dwell').textContent = fmtDur(s.visitors ? s.avg_dwell_seconds : null);
    document.getElementById('food_wait').textContent = fmtDur(s.avg_food_wait_seconds);

    const max = Math.max(1, ...s.tables.map(t => t.sessions));
    document.getElementById('table_rows').innerHTML = s.tables.map(t =>
      `<tr><td>${tableName(t.table)}</td><td><div class="barcell">${esc(t.sessions)}×<div class="bar" style="width:${100 * t.sessions / max}%"></div></div></td>` +
      `<td>${fmtDur(t.avg_seated_seconds)}</td><td>${fmtDur(t.avg_wait_seconds)}</td></tr>`).join('')
      || '<tr><td colspan="4">Belum ada meja yang dipakai</td></tr>';

    const hourly = s.bucket === 'hour';
    document.getElementById('series_title').textContent = hourly ? 'Pengunjung masuk / keluar per jam' : 'Pengunjung masuk / keluar per hari';
    barChart('c_series', s.series.labels.map(l => hourly ? `${l}:00` : l.slice(5)),
             [{label: 'Masuk', data: s.series.in}, {label: 'Keluar', data: s.series.out}]);

    // Named doors when drawn; otherwise the side of the image where people first appeared
    if (s.doors.length) {
      document.getElementById('doors_title').textContent = 'Pintu paling ramai';
      document.getElementById('doors_note').textContent = 'Jumlah orang melintasi garis pintu.';
      barChart('c_doors', s.doors.map(d => d.door), [{label: 'Masuk', data: s.doors.map(d => d.in)},
                                                     {label: 'Keluar', data: s.doors.map(d => d.out)}], {horizontal: true});
    } else {
      const sides = Object.keys(SIDE);
      document.getElementById('doors_title').textContent = 'Pengunjung datang dari arah mana';
      document.getElementById('doors_note').textContent = 'Arah = sisi gambar kamera tempat orang pertama kali terlihat.';
      barChart('c_doors', sides.map(k => SIDE[k]), sides.map(k => s.entry_sides[k] || 0), {horizontal: true});
    }

    const keys = Object.keys(GROUPS);
    barChart('c_groups', keys.map(k => GROUPS[k]), keys.map(k => s.groups[k]), {horizontal: true});
    barChart('c_wait', keys.map(k => GROUPS[k]), keys.map(k => s.wait_by_group[k] == null ? 0 : +(s.wait_by_group[k] / 60).toFixed(1)),
             {horizontal: true, fmt: v => `${v} menit`});
    document.getElementById('area_rows').innerHTML = s.areas.map(a =>
      `<tr><td>${esc(a.area)}</td><td>${esc(a.sessions)}</td><td>${fmtDur(a.avg_seated_seconds)}</td><td>${fmtDur(a.avg_wait_seconds)}</td></tr>`).join('')
      || '<tr><td colspan="4">Belum ada data meja</td></tr>';

    const g = s.gender, total = g.male + g.female + g.unknown;
    const pct = n => total ? ` (${Math.round(100 * n / total)}%)` : '';
    barChart('c_gender', [`Laki-laki${pct(g.male)}`, `Perempuan${pct(g.female)}`, `Tidak diketahui${pct(g.unknown)}`],
             [g.male, g.female, g.unknown], {horizontal: true, colors: [css('--series-1'), css('--series-2'), css('--neutral')]});

    const when = t => esc(String(t).slice(5, 16).replace('T', ' '));
    document.getElementById('alert_rows').innerHTML = s.alerts.map(a =>
      `<tr><td>${when(a.at)}</td><td>${esc(ALERT[a.type] || a.type)}</td><td>${esc(a.zone || '-')}</td>` +
      `<td>${a.snapshot && ENGINE ? `<a href="${esc(engine(`/alert-snapshot/${encodeURIComponent(a.snapshot)}`))}" target="_blank" rel="noopener">lihat</a>` : '-'}</td></tr>`).join('')
      || '<tr><td colspan="4">Tidak ada alert</td></tr>';
    if (ENGINE) showImage('heat_box', engine(`/heatmap.png?t=${Date.now()}`), 'heat', 'Heatmap area yang paling sering ditempati', 'Heatmap belum ada.');
  } catch (e) {
    err.textContent = `Gagal memuat statistik: ${e.message}`;
    err.hidden = false;
  }
}

async function loadLive() {
  try {
    const l = await getJSON(`{{ route('live') }}`);
    ENGINE_Q = l.engine_query || '';
    document.getElementById('live_dot').classList.toggle('on', l.available);
    document.getElementById('live_label').textContent = l.available ? 'LIVE' : 'OFFLINE';
    document.getElementById('live_note').textContent = l.available
      ? (l.fps ? `Diperbarui tiap beberapa detik · ${l.fps.toFixed(1)} FPS` : 'Mesin analitik aktif.')
      : (l.updated_at ? `Mesin analitik mati sejak ${String(l.updated_at).slice(0, 16).replace('T', ' ')}.` : 'Mesin analitik belum mengirim data.');
    const tables = l.tables || [], total = tables.length;
    document.getElementById('people_now').textContent = l.available ? (l.people_now ?? 0) : '-';
    document.getElementById('tables_occupied').innerHTML = !l.available ? '-' : total ? `${l.tables_occupied ?? 0}<small> / ${total}</small>` : (l.tables_occupied ?? 0);
    document.getElementById('tables_free').textContent = l.available && total ? tables.filter(t => t.status === 'kosong').length : '-';
    document.getElementById('tables_waiting_food').textContent = l.available ? (l.tables_waiting_food ?? 0) : '-';
    renderPlan(tables, l.available);
    if (l.available && ENGINE && !document.querySelector('#video_box img')) {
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
