@extends('layout')
@section('title', 'Laporan · RCIS')
@push('head')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
  .tools { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
  .stats { display: grid; grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr); background: var(--surface); border: 1px solid var(--line);
           border-radius: 10px; }
  .stats > div { padding: 16px 18px; border-left: 1px solid var(--line); min-width: 0; }
  .stats > div:first-child { border-left: 0; }
  .stats .v { font-size: 28px; line-height: 1.05; }
  .stats .v small { font-size: 14px; color: var(--ink-3); font-weight: 500; margin-left: 3px; letter-spacing: 0; }
  .stats .l { color: var(--ink-2); font-size: 13.5px; margin-top: 6px; display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
  @media (max-width: 1000px) { .stats { grid-auto-flow: row; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .stats > div { border-left: 0; border-top: 1px solid var(--line); } .stats > div:nth-child(-n+2) { border-top: 0; }
    .stats > div:nth-child(even) { border-left: 1px solid var(--line); } }

  /* U9: change against the previous period; colour only where up/down means better/worse */
  .stats .hint { color: var(--ink-3); font-size: 12px; margin-top: 2px; line-height: 1.35; }
  .delta { font-size: 12.5px; color: var(--ink-3); margin-top: 4px; font-variant-numeric: tabular-nums; }
  .delta.good { color: var(--basil); } .delta.bad { color: var(--chili); }
  .chart { position: relative; height: 260px; }
  .chart.is-empty canvas { visibility: hidden; }
  .chart.is-empty::after { content: attr(data-empty); position: absolute; inset: 0; display: grid; place-items: center;
                           text-align: center; padding: 16px; color: var(--ink-3); background: var(--surface-2); border-radius: 8px; }

  .two { display: grid; gap: 20px; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); align-items: start; }
  @media (max-width: 1000px) { .two { grid-template-columns: 1fr; } }
  #table_rows tr { cursor: pointer; }
  #table_rows tr:hover td { background: var(--surface-2); }
  #table_rows tr[aria-expanded="true"] td { background: var(--basil-soft); }
  #table_rows td:first-child { font-weight: 600; }
  #table_rows .chev { display: inline-block; width: 16px; color: var(--ink-3); transition: transform .2s var(--ease); }
  #table_rows tr[aria-expanded="true"] .chev { transform: rotate(90deg); color: var(--basil); }
  #table_rows tr.detail, #table_rows tr.detail:hover td { cursor: default; background: var(--surface-2); }
  #table_rows tr.detail td { padding: 14px 18px 16px 34px; }
  #table_rows .more { color: var(--basil); font-size: 13px; font-weight: 600; margin-left: 8px; }
  .usebar { display: flex; align-items: center; gap: 10px; }
  .usebar span { height: 6px; border-radius: 3px; background: var(--basil); min-width: 3px; transition: width .7s var(--ease); }

  .history { display: grid; gap: 14px; }
  .visit { display: grid; gap: 0; border-left: 2px solid var(--line-strong); margin-left: 6px; padding-left: 16px; }
  .step { position: relative; display: flex; gap: 12px; padding: 6px 0; font-size: 14px; animation: rise .3s var(--ease) both;
          animation-delay: calc(var(--k, 0) * 60ms); }
  .step::before { content: ""; position: absolute; left: -22px; top: 13px; width: 10px; height: 10px; border-radius: 50%;
                  background: var(--surface); border: 2px solid var(--c, var(--ink-3)); }
  .step time { font-variant-numeric: tabular-nums; font-weight: 600; width: 44px; flex: none; }
  .step em { font-style: normal; color: var(--ink-3); }
  .bars { display: grid; gap: 8px; }
  .bars div { display: grid; grid-template-columns: 120px minmax(0, 1fr) 44px; align-items: center; gap: 10px; font-size: 14px; }
  .bars i { height: 8px; border-radius: 4px; background: var(--c, var(--basil)); min-width: 3px; transition: width .8s var(--ease); }
  .bars b { text-align: right; font-variant-numeric: tabular-nums; }
  .foodbox { display: grid; gap: 10px; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); }
  .foodbox > div { background: var(--surface-2); border-radius: 8px; padding: 12px 14px; display: grid; gap: 4px; }
  .foodbox b { font-size: 22px; font-weight: 600; line-height: 1.1; font-variant-numeric: tabular-nums; }
  .foodbox span { font-size: 13px; color: var(--ink-3); }
  .mini { display: flex; flex-wrap: wrap; gap: 8px 24px; margin-bottom: 12px; color: var(--ink-2); font-size: 14px; }
  .mini b { font-size: 20px; font-weight: 600; line-height: 1; font-variant-numeric: tabular-nums; color: var(--ink); margin-right: 5px; }
  .empty { padding: 26px 16px; text-align: center; color: var(--ink-3); background: var(--surface-2); border-radius: 8px; }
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
      @if (count($tabs) > 1)
      <div class="seg" role="group" aria-label="Lokasi">
        @foreach ($tabs as $key => $label)
          <button data-lokasi="{{ $key }}" aria-pressed="{{ $key === $active ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
      </div>
      @endif
      <div class="seg" role="group" aria-label="Rentang waktu">
        @foreach ($ranges as $key => $label)
          <button data-range="{{ $key }}" aria-pressed="{{ $key === $range ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
      </div>
      <a class="btn" id="export_link" href="{{ route('export', ['range' => $range]) }}">@include('icon', ['n' => 'download']) Unduh rekap</a>
    </div>
  </div>

  <p class="alert err" id="error" hidden></p>

  @if ($active === 'ruang_makan')
  @php($on = fn ($code) => in_array($code, $ticked, true))
  {{-- Only features judged 80-100% right are shown (ready in config rcis.features); the rest returns once ready --}}
  <section class="stats" aria-label="Ringkasan">
    <div><div class="v num" id="sessions">-</div><div class="l" title="Berapa kali meja diduduki tamu.">Meja terpakai</div></div>
    @if ($on('R7'))<div><div class="v num" id="seated">-</div><div class="l" title="Dari duduk sampai meja ditinggal.">Rata-rata lama duduk</div><div class="delta" id="d_seated"></div></div>@endif
    @if ($on('R11'))<div><div class="v num" id="party">-</div><div class="l" title="Jumlah orang terbanyak yang duduk bersamaan di satu meja.">Rata-rata orang per meja</div></div>@endif
    @if ($on('R2'))<div><div class="v num" id="peak">-</div><div class="l" title="Orang terbanyak yang terlihat kamera pada saat yang sama.">Paling ramai sekaligus</div></div>@endif
    @if ($on('R1'))<div><div class="v num" id="visitors">-</div><div class="l" id="visitors_label">Pelanggan datang</div><div class="delta" id="d_visitors"></div></div>
    <div><div class="v num" id="busiest">-</div><div class="l" id="busiest_label" title="Jam dengan pelanggan masuk paling banyak.">Jam paling ramai</div></div>@endif
    @if ($on('R6'))<div><div class="v num" id="food_wait">-</div><div class="l" title="Dari tamu duduk sampai makanan tiba di meja.">Rata-rata makanan datang</div><div class="delta" id="d_food_wait"></div></div>
    <div><div class="v num" id="score">-</div><div class="l" id="score_label">Skor layanan</div><div class="delta" id="d_score"></div></div>@endif
    @if ($on('R14'))<div><div class="v num" id="cleaned">-</div><div class="l" title="Dari tamu pergi sampai piring sisa diangkat.">Rata-rata meja dibersihkan</div><div class="delta" id="d_cleaned"></div></div>@endif
  </section>

  @if ($on('R11'))
  <section class="panel">
    <div class="panelhead"><div><h2>Ukuran rombongan</h2><p>Berapa orang duduk bersama di satu meja.</p></div></div>
    <div class="bars" id="group_bars"></div>
  </section>
  @endif

  @if ($on('R1'))
  <section class="panel">
    <div class="panelhead"><div><h2 id="series_title">Pelanggan per jam</h2></div></div>
    <div class="chart"><canvas id="c_series" aria-label="Grafik pelanggan masuk dan keluar"></canvas></div>
  </section>
  @endif

  @if ($on('R6'))
  <section class="panel">
    <div class="panelhead"><div><h2>Makanan</h2></div></div>
    <div class="foodbox">
      <div title="Meja yang makanannya sudah terlihat di meja"><b id="food_served">-</b><span>Sudah dapat</span></div>
      <div title="Masih menunggu, atau piring tertutup sehingga tidak terlihat kamera"><b id="food_not_seen">-</b><span>Belum terlihat</span></div>
      <div><b id="food_avg">-</b><span>Rata-rata tunggu</span></div>
      <div><b id="food_fast">-</b><span>Tercepat</span></div>
      <div><b id="food_slow">-</b><span>Terlama</span></div>
    </div>
  </section>
  @endif

  <section class="panel">
    <div class="panelhead"><div><h2>Meja dan riwayatnya</h2><p>Klik meja untuk melihat riwayatnya.</p></div></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Meja</th><th>Dipakai</th><th>Rata-rata lama duduk</th>@if ($on('R6'))<th>Rata-rata makanan datang</th>@endif</tr></thead>
      <tbody id="table_rows"><tr><td colspan="4" class="muted">Memuat…</td></tr></tbody>
    </table></div>
  </section>

  @if (in_array('R28', $ticked, true))
  <section class="two">
    <div class="panel">
      <div class="panelhead"><div><h2>Jenis kelamin pengunjung</h2><p>Perkiraan dari bentuk badan.</p></div></div>
      <div class="bars" id="gender_bars"></div>
    </div>
    <div class="panel">
      <div class="panelhead"><div><h2>Kelompok usia pengunjung</h2><p>Perkiraan dari bentuk badan.</p></div></div>
      <div class="bars" id="age_bars"></div>
    </div>
  </section>
  <section class="panel">
    <div class="panelhead"><div><h2 id="mix_title">Komposisi tamu per jam</h2></div></div>
    <div class="two">
      <div class="chart"><canvas id="c_mix_age" aria-label="Grafik kelompok usia tamu"></canvas></div>
      <div class="chart"><canvas id="c_mix_gender" aria-label="Grafik jenis kelamin tamu"></canvas></div>
    </div>
  </section>
  @endif
  @endif

  @if ($active === 'dapur' && ! array_intersect(['D3', 'D4'], $ticked))
  <div class="empty">Laporan dapur tampil setelah D4 (piring keluar per jam) dicentang di CCTV dapur.</div>
  @elseif ($active === 'dapur')
  <section class="panel">
    <div class="panelhead"><div><h2 id="kitchen_title">Piring keluar dari dapur per jam</h2></div></div>
    <p class="mini"><span><b id="plates">-</b>piring keluar</span><span><b id="plate_wait">-</b>rata-rata menunggu diantar</span><span class="delta" id="d_plates"></span></p>
    <div class="chart"><canvas id="c_kitchen" aria-label="Grafik piring keluar dari dapur"></canvas></div>
  </section>
  @endif

  @if ($active === 'parkiran' && ! in_array('P1', $ticked, true))
  <div class="empty">Laporan parkiran tampil setelah P1 (kendaraan masuk/keluar per jam) dicentang di CCTV parkiran.</div>
  @elseif ($active === 'parkiran')
  <section class="panel">
    <div class="panelhead"><div><h2 id="parking_title">Kendaraan masuk dan keluar per jam</h2></div></div>
    <p class="mini" id="parking_types"></p>
    <p class="delta" id="d_vehicles"></p>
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
const DINING = @json($active === 'ruang_makan');  // other tabs have no dining elements
const FOOD = @json(in_array('R6', $ticked, true));  // R6 ongoing: no food column / step
const GROUPS = @json(\App\Services\StatsService::GROUPS);
let range = @json($range), picked = null;
const charts = {};
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
let entrance = !calm;  // first load and range switch animate; the 30 s refresh only morphs to the new values

// "12" / "4.5<small>mnt</small>" counts up from 0; anything else ("19:00", "-") is set as is
function countUp(el, html) {
  const m = /^(\d+(?:\.\d+)?)(.*)$/s.exec(String(html));
  if (!entrance || !m) { el.innerHTML = html; return; }
  const to = Number(m[1]), dp = (m[1].split('.')[1] || '').length, t0 = performance.now();
  const step = now => {
    const k = Math.min(1, (now - t0) / 900), e = 1 - (1 - k) ** 4;
    el.innerHTML = (to * e).toFixed(dp) + m[2];
    if (k < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}
// widths start at 0 and grow on the next frame (only on entrance)
const grow = root => entrance && requestAnimationFrame(() => requestAnimationFrame(() =>
  root?.querySelectorAll('[data-w]').forEach(el => el.style.width = el.dataset.w)));
const w = v => entrance ? `width:0" data-w="${v}` : `width:${v}`;

async function getJSON(url) {
  const r = await fetch(url, {cache: 'no-store', headers: {Accept: 'application/json'}});
  if (r.status === 401 || r.redirected) { location.reload(); throw new Error('sesi habis'); }
  if (!r.ok) throw new Error((await r.json().catch(() => ({}))).message || r.statusText);
  return r.json();
}

// sets: [[label, values, css color var], ...]; missing canvas = that section is not shown
function drawChart(id, labels, sets, empty, stacked = false) {
  const canvas = document.getElementById(id);
  if (!canvas) return;
  const box = canvas.parentElement;
  box.classList.toggle('is-empty', !sets.some(([, v]) => v.some(Boolean)));
  box.dataset.empty = empty;
  const old = charts[id];
  if (old && !entrance && old.data.labels.length === labels.length) {  // refresh: bars move to the new values
    old.data.labels = labels;
    sets.forEach(([, data], i) => old.data.datasets[i].data = data);
    return old.update();
  }
  old?.destroy();
  const font = {family: 'IBM Plex Sans', size: 12}, tick = {color: css('--ink-3'), font};
  charts[id] = new Chart(canvas, {
    type: 'bar',
    data: {labels, datasets: sets.map(([label, data, color]) =>
      ({label, data, backgroundColor: css(color), hoverBackgroundColor: css(color), borderRadius: 3, maxBarThickness: 22,
        categoryPercentage: .7, barPercentage: .9}))},
    options: {maintainAspectRatio: false, interaction: {mode: 'index', intersect: false},
      // bars rise left to right, the second series a beat after the first
      animation: entrance ? {duration: 700, easing: 'easeOutQuart',
        delay: c => c.type === 'data' && c.mode === 'default' ? c.dataIndex * 22 + c.datasetIndex * 120 : 0} : false,
      plugins: {
        legend: {align: 'end', labels: {color: css('--ink-2'), boxWidth: 8, boxHeight: 8, useBorderRadius: true, borderRadius: 2, font}},
        tooltip: {backgroundColor: css('--ink'), titleColor: css('--surface'), bodyColor: css('--surface'), titleFont: {...font, weight: 600},
                  bodyFont: font, padding: 10, cornerRadius: 6, boxWidth: 8, boxHeight: 8, boxPadding: 4, usePointStyle: true}},
      scales: {x: {stacked, grid: {display: false}, border: {color: css('--line-strong')}, ticks: {...tick, maxRotation: 0, autoSkip: true}},
               y: {stacked, grid: {color: css('--grid')}, border: {display: false, dash: [3, 3]}, ticks: {...tick, precision: 0, padding: 8}, beginAtZero: true}}},
  });
}

// U9: "▲ 12% dari minggu lalu" (counts) or "▼ 3 mnt ..." (durations). better: 'up' | 'down' | null (no colour)
function delta(id, now, prev, label, {dur: isDur = false, pts = false, better = null} = {}) {
  const el = document.getElementById(id);
  if (!el) return;
  el.className = 'delta';
  if (now == null || prev == null || (!isDur && !pts && !prev)) { el.textContent = prev === 0 && now ? `▲ naik ${label} (sebelumnya 0)` : ''; return; }
  const diff = now - prev;
  if (Math.abs(diff) < (isDur ? 30 : 0.5)) { el.textContent = label.replace(/^dari/, 'sama dengan'); return; }
  const text = isDur ? durText(Math.abs(diff)) : pts ? `${Math.round(Math.abs(diff))} poin` : `${Math.round(100 * Math.abs(diff) / prev)}%`;
  el.textContent = `${diff > 0 ? '▲' : '▼'} ${text} ${label}`;
  if (better) el.classList.add((diff > 0) === (better === 'up') ? 'good' : 'bad');
}

async function loadStats() {
  const err = document.getElementById('error');
  try {
    const s = await getJSON(`{{ route('stats') }}?range=${range}`);
    err.hidden = true;
    const hourly = s.bucket === 'hour';
    const label = l => hourly ? `${l}:00` : l.slice(5).split('-').reverse().join('/');
    document.getElementById('range_note').textContent = `Rekap ${@json(strtolower($tabs[$active]))}, ${TITLES[range].toLowerCase()}.`;
    const labels = s.series.labels.map(label), per = hourly ? 'per jam' : 'per hari';
    const $ = id => document.getElementById(id);
    const put = (id, html) => { const el = $(id); if (el) countUp(el, html); };  // missing = feature not shown
    if (DINING) {
      put('sessions', esc(s.tables.reduce((n, t) => n + t.sessions, 0)));
      put('seated', dur(s.avg_seated_seconds));
      put('party', s.avg_party == null ? '-' : `${s.avg_party}<small>orang</small>`);
      put('peak', `${esc(s.peak_people)}<small>orang</small>`);
      put('visitors', esc(s.visitors));
      if ($('visitors_label')) $('visitors_label').title = s.visitors_source === 'pintu'  // door line = exact; else estimate
        ? 'Dihitung saat melewati garis pintu. Staf tidak dihitung.' : 'Perkiraan dari jejak orang (belum ada garis pintu). Staf tidak dihitung.';
      put('food_wait', dur(s.avg_food_wait_seconds));
      put('cleaned', dur(s.avg_clean_seconds));
      put('food_served', esc(s.food.served));
      put('food_not_seen', esc(s.food.not_seen));
      put('food_avg', dur(s.avg_food_wait_seconds));
      put('food_fast', dur(s.food.fastest_seconds));
      put('food_slow', dur(s.food.slowest_seconds));
      const sv = s.service, part = v => v == null ? '-' : v;  // R24
      put('score', sv.score == null ? '-' : `${sv.score}<small>/100</small>`);
      if ($('score_label')) $('score_label').title = `Tunggu makanan ${part(sv.food)} (40%), tamu disapa ${part(sv.greet)} (30%), meja dibersihkan ${part(sv.clean)} (30%)`;
      if ($('busiest')) {
        const peak = s.series.in.reduce((best, v, i, a) => v > a[best] ? i : best, 0);
        $('busiest_label').textContent = hourly ? 'Jam paling ramai' : 'Hari paling ramai';
        $('busiest').textContent = s.series.in[peak] ? label(s.series.labels[peak]) : '-';
        $('series_title').textContent = hourly ? 'Pelanggan per jam' : 'Pelanggan per hari';
      }
      drawChart('c_series', labels, [['Masuk', s.series.in, '--basil'], ['Keluar', s.series.out, '--line-strong']],
        'Belum ada pelanggan pada rentang ini.');
    }
    drawChart('c_kitchen', labels, [['Piring keluar', s.kitchen.series, '--saffron']], 'Belum ada piring keluar pada rentang ini.');
    drawChart('c_parking', labels, [['Masuk', s.parking.series.in, '--blue'], ['Keluar', s.parking.series.out, '--line-strong']],
      'Belum ada kendaraan lewat gerbang pada rentang ini.');
    const setHTML = (id, html) => { const el = document.getElementById(id); if (el) el.innerHTML = html; };
    setHTML('kitchen_title', `Piring keluar dari dapur ${per}`);
    setHTML('parking_title', `Kendaraan masuk dan keluar ${per}`);
    const plates = document.getElementById('plates');
    if (plates) { countUp(plates, esc(s.kitchen.plates)); countUp(document.getElementById('plate_wait'), dur(s.kitchen.avg_wait_seconds)); }
    const p = s.previous;
    delta('d_visitors', s.visitors, p.visitors, p.label, {better: 'up'});
    delta('d_food_wait', s.avg_food_wait_seconds, p.avg_food_wait_seconds, p.label, {dur: true, better: 'down'});
    delta('d_seated', s.avg_seated_seconds, p.avg_seated_seconds, p.label, {dur: true});  // longer stay is neither good nor bad
    delta('d_cleaned', s.avg_clean_seconds, p.avg_clean_seconds, p.label, {dur: true, better: 'down'});
    delta('d_score', s.service.score, p.score, p.label, {pts: true, better: 'up'});
    delta('d_plates', s.kitchen.plates, p.plates, p.label);
    delta('d_vehicles', Object.values(s.parking.in).reduce((a, b) => a + b, 0), p.vehicles_in, `kendaraan masuk ${p.label}`);
    setHTML('mix_title', `Komposisi tamu ${per}`);
    drawChart('c_mix_age', labels, [['Anak', s.mix.age.anak, '--saffron'], ['Dewasa', s.mix.age.dewasa, '--basil']],
      'Belum ada tamu yang usianya tertebak.', true);
    drawChart('c_mix_gender', labels, [['Laki-laki', s.mix.gender.male, '--blue'], ['Perempuan', s.mix.gender.female, '--chili']],
      'Belum ada tamu yang jenis kelaminnya tertebak.', true);
    const types = Object.keys({...s.parking.in, ...s.parking.out});
    setHTML('parking_types', types.map(t => `<span><b>${esc(s.parking.in[t] ?? 0)}</b>${esc(t)} masuk · ${esc(s.parking.out[t] ?? 0)} keluar</span>`).join('')
      || '<span>Belum ada kendaraan lewat gerbang.</span>');
    const bars = (rows, total) => rows.map(([name, n, color]) =>
      `<div style="--c: var(${color})"><span>${name}</span><i style="${w(`${total ? Math.round(100 * n / total) : 0}%`)}"></i><b>${esc(n)}</b></div>`).join('');
    const g = s.gender, a = s.age, gt = g.male + g.female + g.unknown, at = a.anak + a.dewasa + a.unknown;
    setHTML('gender_bars', bars([['Laki-laki', g.male, '--blue'], ['Perempuan', g.female, '--chili'], ['Tidak diketahui', g.unknown, '--line-strong']], gt));
    setHTML('age_bars', bars([['Anak', a.anak, '--saffron'], ['Dewasa', a.dewasa, '--basil'], ['Tidak diketahui', a.unknown, '--line-strong']], at));
    grow(document.getElementById('gender_bars')); grow(document.getElementById('age_bars'));
    const gr = s.groups, groupRows = Object.entries(GROUPS).map(([k, name]) => [name, gr[k] ?? 0, '--blue']);
    setHTML('group_bars', gr.total ? bars(groupRows, gr.total) : '<div class="empty">Belum ada meja yang selesai dipakai pada rentang ini.</div>');
    grow(document.getElementById('group_bars'));

    if (DINING) {
      const max = Math.max(1, ...s.tables.map(t => t.sessions));
      document.getElementById('table_rows').innerHTML = s.tables.map(t =>
        `<tr data-table="${esc(t.table)}" tabindex="0" aria-expanded="false"><td><span class="chev">▸</span>${tableName(t.table)}<span class="more">riwayat</span></td>
         <td><div class="usebar"><span style="${w(`${Math.round(70 * t.sessions / max)}px`)}"></span>${esc(t.sessions)}×</div></td>
         <td>${durText(t.avg_seated_seconds)}</td>${FOOD ? `<td>${durText(t.avg_wait_seconds)}</td>` : ''}</tr>`).join('')
        || '<tr><td colspan="4" class="muted">Belum ada meja yang dipakai pada rentang ini.</td></tr>';
      grow(document.getElementById('table_rows'));
      if (picked) loadHistory(picked, true);
    }
    entrance = false;
  } catch (e) {
    err.textContent = `Gagal memuat laporan: ${e.message}`;
    err.hidden = false;
  }
}

async function loadHistory(table, quiet = false) {
  // one table open at a time; clicking the open table again closes it
  const open = document.querySelector('#table_rows tr.detail');
  if (open) open.remove();
  document.querySelectorAll('#table_rows tr[data-table]').forEach(r => r.setAttribute('aria-expanded', 'false'));
  if (!quiet && picked === table && open) { picked = null; return; }
  picked = table;
  const row = [...document.querySelectorAll('#table_rows tr[data-table]')].find(r => r.dataset.table === table);
  if (!row) return;
  row.setAttribute('aria-expanded', 'true');
  row.insertAdjacentHTML('afterend', '<tr class="detail"><td colspan="4"><div class="history"><div class="empty">Memuat riwayat…</div></div></td></tr>');
  const box = row.nextElementSibling.querySelector('.history');
  try {
    const h = await getJSON(`{{ url('meja') }}/${encodeURIComponent(table)}?range=${range}`);
    box.innerHTML = h.sessions.map(v => {
      const seated = v.left_at ? (new Date(v.left_at.replace(' ', 'T')) - new Date(v.seated_at.replace(' ', 'T'))) / 1000 : null;
      return `<div class="visit">
        <div class="step" style="--c: var(--blue); --k: ${quiet ? -99 : 0}"><time>${hm(v.seated_at)}</time><span>Duduk${v.party_size ? ` <em>${esc(v.party_size)} orang</em>` : ''}</span></div>
        ${FOOD ? `<div class="step" style="--c: var(--saffron); --k: ${quiet ? -99 : 1}"><time>${v.food_arrived_at ? hm(v.food_arrived_at) : '–'}</time><span>${v.food_arrived_at
          ? `Makanan datang <em>setelah ${durText(v.wait_seconds)}</em>` : '<em>Makanan belum terlihat</em>'}</span></div>` : ''}
        <div class="step" style="--c: var(--basil); --k: ${quiet ? -99 : 2}"><time>${v.left_at ? hm(v.left_at) : '–'}</time><span>${v.left_at
          ? `Pergi <em>lama duduk ${durText(seated)}</em>` : '<em>Masih duduk</em>'}</span></div>
      </div>`;
    }).reverse().join('') || '<div class="empty">Meja ini belum dipakai pada rentang ini.</div>';
  } catch (e) {
    box.innerHTML = `<div class="empty">Gagal memuat riwayat: ${esc(e.message)}</div>`;
  }
}

const rows = document.getElementById('table_rows');
if (rows) rows.addEventListener('click', e => { const tr = e.target.closest('tr[data-table]'); if (tr) loadHistory(tr.dataset.table); });
if (rows) rows.addEventListener('keydown', e => { const tr = e.target.closest('tr[data-table]'); if (tr && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); loadHistory(tr.dataset.table); } });
document.querySelectorAll('[data-range]').forEach(b => b.addEventListener('click', () => {
  range = b.dataset.range;
  document.getElementById('export_link').href = `{{ route('export') }}?range=${range}`;
  document.querySelectorAll('[data-range]').forEach(x => x.setAttribute('aria-pressed', x === b));
  entrance = !calm;
  loadStats();
}));
// uji.sh demo: the location's CCTV runs, the others are paused (fanless Mac); real cameras: plain navigation
const DEMO_CAM = @json(config('rcis.demo') ? $camOf : (object) []);
async function demoWatch(loc) {
  if (!DEMO_CAM[loc]) return;
  try { await fetch(@json(route('demo.active')), {method: 'POST', headers: {'Content-Type': 'application/json', Accept: 'application/json',
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}, body: JSON.stringify({cam: DEMO_CAM[loc]})}); } catch (e) {}
}
demoWatch(@json($active));
document.querySelectorAll('[data-lokasi]').forEach(b => b.addEventListener('click', async () => {
  await demoWatch(b.dataset.lokasi);
  location.href = `{{ route('report') }}?lokasi=${b.dataset.lokasi}&range=${range}`;
}));
// chart colors are read from CSS when drawn: redraw without animation
addEventListener('themechange', () => { Object.values(charts).forEach(c => c.destroy()); for (const k in charts) delete charts[k]; loadStats(); });
loadStats();
setInterval(loadStats, 30000);
</script>
@endpush
