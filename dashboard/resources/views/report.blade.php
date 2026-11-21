@extends('layout')
@section('title', 'Laporan · RCIS')
@push('head')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
  .tools { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
  .stats { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); background: var(--surface); border: 1px solid var(--line);
           border-radius: 16px; box-shadow: var(--lift); }
  .stats > div { padding: 18px 20px; border-left: 1px solid var(--line); min-width: 0; }
  .stats > div:first-child { border-left: 0; }
  .stats .v { font: 750 30px/1.05 "Bricolage Grotesque", sans-serif; font-variant-numeric: tabular-nums; }
  .stats .v small { font-size: 16px; color: var(--ink-3); font-weight: 650; margin-left: 2px; }
  .stats .l { color: var(--ink-2); font-size: 13.5px; margin-top: 6px; display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
  @media (max-width: 1000px) { .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .stats > div { border-left: 0; border-top: 1px solid var(--line); } .stats > div:nth-child(-n+2) { border-top: 0; }
    .stats > div:nth-child(even) { border-left: 1px solid var(--line); } }

  .chart { position: relative; height: 260px; }
  .chart.is-empty canvas { visibility: hidden; }
  .chart.is-empty::after { content: attr(data-empty); position: absolute; inset: 0; display: grid; place-items: center;
                           text-align: center; padding: 16px; color: var(--ink-3); background: var(--surface-2); border-radius: 12px; }

  .two { display: grid; gap: 20px; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); align-items: start; }
  @media (max-width: 1000px) { .two { grid-template-columns: 1fr; } }
  #table_rows tr { cursor: pointer; }
  #table_rows tr:hover td { background: var(--surface-2); }
  #table_rows tr[aria-selected="true"] td { background: var(--basil-soft); }
  #table_rows td:first-child { font-weight: 600; }
  .usebar { display: flex; align-items: center; gap: 10px; }
  .usebar span { height: 6px; border-radius: 3px; background: var(--basil); min-width: 3px; }

  .history { display: grid; gap: 14px; }
  .visit { display: grid; gap: 0; border-left: 2px solid var(--line-strong); margin-left: 6px; padding-left: 16px; }
  .step { position: relative; display: flex; gap: 12px; padding: 6px 0; font-size: 14px; }
  .step::before { content: ""; position: absolute; left: -22px; top: 13px; width: 10px; height: 10px; border-radius: 50%;
                  background: var(--surface); border: 2px solid var(--c, var(--ink-3)); }
  .step time { font-variant-numeric: tabular-nums; font-weight: 600; width: 44px; flex: none; }
  .step em { font-style: normal; color: var(--ink-3); }
  .bars { display: grid; gap: 8px; }
  .bars div { display: grid; grid-template-columns: 120px minmax(0, 1fr) 44px; align-items: center; gap: 10px; font-size: 14px; }
  .bars i { height: 8px; border-radius: 4px; background: var(--c, var(--basil)); min-width: 3px; }
  .bars b { text-align: right; font-variant-numeric: tabular-nums; }
  .mini { display: flex; flex-wrap: wrap; gap: 8px 24px; margin-bottom: 12px; color: var(--ink-2); font-size: 14px; }
  .mini b { font: 700 22px/1 "Bricolage Grotesque", sans-serif; color: var(--ink); margin-right: 4px; }
  .empty { padding: 26px 16px; text-align: center; color: var(--ink-3); background: var(--surface-2); border-radius: 12px; }
</style>
@endpush
@section('content')
<main class="page">
  <div class="pagehead">
    <div>
      <h1>Laporan</h1>
      <p id="range_note">Rekap pelanggan dan layanan.</p>
    </div>
    <div class="tools">
      <div class="seg" role="group" aria-label="Rentang waktu">
        @foreach ($ranges as $key => $label)
          <button data-range="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
      </div>
      <a class="btn" id="export_link" href="{{ route('export', ['range' => 'today']) }}">@include('icon', ['n' => 'download']) Unduh rekap</a>
    </div>
  </div>

  <p class="alert err" id="error" hidden></p>

  <section class="stats" aria-label="Ringkasan">
    <div><div class="v num" id="visitors">-</div><div class="l">Pelanggan datang</div></div>
    <div><div class="v num" id="busiest">-</div><div class="l" id="busiest_label">Jam paling ramai</div></div>
    <div><div class="v num" id="food_wait">-</div><div class="l">Rata-rata makanan datang</div></div>
    <div><div class="v num" id="seated">-</div><div class="l">Rata-rata lama duduk</div></div>
    <div><div class="v num" id="cleaned">-</div><div class="l">Rata-rata meja dibersihkan</div></div>
  </section>

  <section class="panel">
    <div class="panelhead"><div><h2 id="series_title">Pelanggan per jam</h2><p>Jumlah pelanggan yang masuk dan keluar. Staf tidak dihitung.</p></div></div>
    <div class="chart"><canvas id="c_series" aria-label="Grafik pelanggan masuk dan keluar"></canvas></div>
  </section>

  <section class="two">
    <div class="panel">
      <div class="panelhead"><div><h2>Meja paling sering dipakai</h2><p>Klik meja untuk melihat riwayatnya.</p></div></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Meja</th><th>Dipakai</th><th>Lama duduk</th><th>Makanan datang</th></tr></thead>
        <tbody id="table_rows"><tr><td colspan="4" class="muted">Memuat…</td></tr></tbody>
      </table></div>
    </div>
    <div class="panel">
      <div class="panelhead"><div><h2 id="history_title">Riwayat meja</h2><p>Jam duduk, makanan datang, dan pergi. Berguna saat ada komplain.</p></div></div>
      <div class="history" id="history"><div class="empty">Pilih meja di tabel.</div></div>
    </div>
  </section>

  @if (in_array('R28', $ticked, true))
  <section class="two">
    <div class="panel">
      <div class="panelhead"><div><h2>Jenis kelamin pengunjung</h2><p>Tebakan dari bentuk badan, bukan wajah. Staf tidak dihitung.</p></div></div>
      <div class="bars" id="gender_bars"></div>
    </div>
    <div class="panel">
      <div class="panelhead"><div><h2>Kelompok usia pengunjung</h2><p>Tebakan kasar: lansia masih sering tidak tertebak.</p></div></div>
      <div class="bars" id="age_bars"></div>
    </div>
  </section>
  @endif

  @if (array_intersect(['D3', 'D4'], $ticked))
  <section class="panel">
    <div class="panelhead"><div><h2 id="kitchen_title">Piring keluar dari dapur per jam</h2><p>Piring yang diambil pelayan dari meja saji.</p></div></div>
    <p class="mini"><span><b id="plates">-</b>piring keluar</span><span><b id="plate_wait">-</b>rata-rata menunggu diantar</span></p>
    <div class="chart"><canvas id="c_kitchen" aria-label="Grafik piring keluar dari dapur"></canvas></div>
  </section>
  @endif

  @if (in_array('P1', $ticked, true))
  <section class="panel">
    <div class="panelhead"><div><h2 id="parking_title">Kendaraan masuk dan keluar per jam</h2><p>Dihitung di garis gerbang parkiran. Plat nomor tidak dibaca.</p></div></div>
    <p class="mini" id="parking_types"></p>
    <div class="chart"><canvas id="c_parking" aria-label="Grafik kendaraan masuk dan keluar"></canvas></div>
  </section>
  @endif
</main>
@endsection
@push('scripts')
<script>
const TITLES = @json($ranges);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
const tableName = n => esc(String(n).replace(/^meja_/, 'Meja '));
const css = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim();
const dur = s => s == null ? '-' : s < 60 ? `${Math.round(s)}<small>dtk</small>` : s < 3600 ? `${Math.round(s / 60)}<small>mnt</small>` : `${(s / 3600).toFixed(1)}<small>jam</small>`;
const durText = s => s == null ? '-' : s < 60 ? `${Math.round(s)} dtk` : s < 3600 ? `${Math.round(s / 60)} mnt` : `${(s / 3600).toFixed(1)} jam`;
const hm = t => String(t ?? '').slice(11, 16);
let range = 'today', picked = null;
const charts = {};

async function getJSON(url) {
  const r = await fetch(url, {cache: 'no-store', headers: {Accept: 'application/json'}});
  if (r.status === 401 || r.redirected) { location.reload(); throw new Error('sesi habis'); }
  if (!r.ok) throw new Error((await r.json().catch(() => ({}))).message || r.statusText);
  return r.json();
}

// sets: [[label, values, css color var], ...]; missing canvas = that section is not shown
function drawChart(id, labels, sets, empty) {
  const canvas = document.getElementById(id);
  if (!canvas) return;
  const box = canvas.parentElement;
  box.classList.toggle('is-empty', !sets.some(([, v]) => v.some(Boolean)));
  box.dataset.empty = empty;
  charts[id]?.destroy();
  const tick = {color: css('--ink-3'), font: {family: 'Instrument Sans'}};
  charts[id] = new Chart(canvas, {
    type: 'bar',
    data: {labels, datasets: sets.map(([label, data, color]) =>
      ({label, data, backgroundColor: css(color), borderRadius: 5, maxBarThickness: 26}))},
    options: {maintainAspectRatio: false, animation: false,
      plugins: {legend: {labels: {color: css('--ink-2'), usePointStyle: true, pointStyle: 'rectRounded', font: {family: 'Instrument Sans'}}}},
      scales: {x: {grid: {display: false}, border: {display: false}, ticks: {...tick, maxRotation: 0, autoSkip: true}},
               y: {grid: {color: css('--grid')}, border: {display: false}, ticks: {...tick, precision: 0}, beginAtZero: true}}},
  });
}

async function loadStats() {
  const err = document.getElementById('error');
  try {
    const s = await getJSON(`{{ route('stats') }}?range=${range}`);
    err.hidden = true;
    const hourly = s.bucket === 'hour';
    const label = l => hourly ? `${l}:00` : l.slice(5).split('-').reverse().join('/');
    document.getElementById('range_note').textContent = `Rekap pelanggan dan layanan, ${TITLES[range].toLowerCase()}.`;
    document.getElementById('visitors').textContent = s.visitors;
    document.getElementById('food_wait').innerHTML = dur(s.avg_food_wait_seconds);
    document.getElementById('seated').innerHTML = dur(s.avg_seated_seconds);
    document.getElementById('cleaned').innerHTML = dur(s.avg_clean_seconds);
    const peak = s.series.in.reduce((best, v, i, a) => v > a[best] ? i : best, 0);
    document.getElementById('busiest_label').textContent = hourly ? 'Jam paling ramai' : 'Hari paling ramai';
    document.getElementById('busiest').textContent = s.series.in[peak] ? label(s.series.labels[peak]) : '-';
    document.getElementById('series_title').textContent = hourly ? 'Pelanggan per jam' : 'Pelanggan per hari';
    const labels = s.series.labels.map(label), per = hourly ? 'per jam' : 'per hari';
    drawChart('c_series', labels, [['Masuk', s.series.in, '--basil'], ['Keluar', s.series.out, '--line-strong']],
      'Belum ada pelanggan pada rentang ini.');
    drawChart('c_kitchen', labels, [['Piring keluar', s.kitchen.series, '--saffron']], 'Belum ada piring keluar pada rentang ini.');
    drawChart('c_parking', labels, [['Masuk', s.parking.series.in, '--blue'], ['Keluar', s.parking.series.out, '--line-strong']],
      'Belum ada kendaraan lewat gerbang pada rentang ini.');
    const setHTML = (id, html) => { const el = document.getElementById(id); if (el) el.innerHTML = html; };
    setHTML('kitchen_title', `Piring keluar dari dapur ${per}`);
    setHTML('parking_title', `Kendaraan masuk dan keluar ${per}`);
    setHTML('plates', esc(s.kitchen.plates));
    setHTML('plate_wait', dur(s.kitchen.avg_wait_seconds));
    const types = Object.keys({...s.parking.in, ...s.parking.out});
    setHTML('parking_types', types.map(t => `<span><b>${esc(s.parking.in[t] ?? 0)}</b>${esc(t)} masuk · ${esc(s.parking.out[t] ?? 0)} keluar</span>`).join('')
      || '<span>Belum ada kendaraan lewat gerbang.</span>');
    const bars = (rows, total) => rows.map(([name, n, color]) =>
      `<div style="--c: var(${color})"><span>${name}</span><i style="width:${total ? Math.round(100 * n / total) : 0}%"></i><b>${esc(n)}</b></div>`).join('');
    const g = s.gender, a = s.age, gt = g.male + g.female + g.unknown, at = a.anak + a.dewasa + a.lansia + a.unknown;
    setHTML('gender_bars', bars([['Laki-laki', g.male, '--blue'], ['Perempuan', g.female, '--chili'], ['Tidak diketahui', g.unknown, '--line-strong']], gt));
    setHTML('age_bars', bars([['Anak', a.anak, '--saffron'], ['Dewasa', a.dewasa, '--basil'], ['Lansia', a.lansia, '--blue'], ['Tidak diketahui', a.unknown, '--line-strong']], at));

    const max = Math.max(1, ...s.tables.map(t => t.sessions));
    document.getElementById('table_rows').innerHTML = s.tables.map(t =>
      `<tr data-table="${esc(t.table)}" tabindex="0" aria-selected="${t.table === picked}"><td>${tableName(t.table)}</td>
       <td><div class="usebar"><span style="width:${Math.round(70 * t.sessions / max)}px"></span>${esc(t.sessions)}×</div></td>
       <td>${durText(t.avg_seated_seconds)}</td><td>${durText(t.avg_wait_seconds)}</td></tr>`).join('')
      || '<tr><td colspan="4" class="muted">Belum ada meja yang dipakai pada rentang ini.</td></tr>';
    if (picked) loadHistory(picked);
  } catch (e) {
    err.textContent = `Gagal memuat laporan: ${e.message}`;
    err.hidden = false;
  }
}

async function loadHistory(table) {
  picked = table;
  document.querySelectorAll('#table_rows tr').forEach(r => r.setAttribute('aria-selected', r.dataset.table === table));
  document.getElementById('history_title').innerHTML = `Riwayat ${tableName(table)}`;
  const box = document.getElementById('history');
  try {
    const h = await getJSON(`{{ url('meja') }}/${encodeURIComponent(table)}?range=${range}`);
    box.innerHTML = h.sessions.map(v => {
      const seated = v.left_at ? (new Date(v.left_at.replace(' ', 'T')) - new Date(v.seated_at.replace(' ', 'T'))) / 1000 : null;
      return `<div class="visit">
        <div class="step" style="--c: var(--blue)"><time>${hm(v.seated_at)}</time><span>Duduk${v.party_size ? ` <em>${esc(v.party_size)} orang</em>` : ''}</span></div>
        <div class="step" style="--c: var(--saffron)"><time>${v.food_arrived_at ? hm(v.food_arrived_at) : '–'}</time><span>${v.food_arrived_at
          ? `Makanan datang <em>setelah ${durText(v.wait_seconds)}</em>` : '<em>Makanan belum terlihat</em>'}</span></div>
        <div class="step" style="--c: var(--basil)"><time>${v.left_at ? hm(v.left_at) : '–'}</time><span>${v.left_at
          ? `Pergi <em>lama duduk ${durText(seated)}</em>` : '<em>Masih duduk</em>'}</span></div>
      </div>`;
    }).reverse().join('') || '<div class="empty">Meja ini belum dipakai pada rentang ini.</div>';
  } catch (e) {
    box.innerHTML = `<div class="empty">Gagal memuat riwayat: ${esc(e.message)}</div>`;
  }
}

const rows = document.getElementById('table_rows');
rows.addEventListener('click', e => { const tr = e.target.closest('tr[data-table]'); if (tr) loadHistory(tr.dataset.table); });
rows.addEventListener('keydown', e => { const tr = e.target.closest('tr[data-table]'); if (tr && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); loadHistory(tr.dataset.table); } });
document.querySelectorAll('[data-range]').forEach(b => b.addEventListener('click', () => {
  range = b.dataset.range;
  document.getElementById('export_link').href = `{{ route('export') }}?range=${range}`;
  document.querySelectorAll('[data-range]').forEach(x => x.setAttribute('aria-pressed', x === b));
  loadStats();
}));
addEventListener('themechange', loadStats);  // chart colors are read from CSS when drawn
loadStats();
setInterval(loadStats, 30000);
</script>
@endpush
