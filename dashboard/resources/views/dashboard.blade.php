@extends('layout')
@section('title', 'Beranda · RCIS')
@push('head')
<style>
  .status { display: inline-flex; align-items: center; gap: 8px; font-size: 13.5px; color: var(--ink-3); }
  .livepill { display: inline-flex; align-items: center; gap: 7px; font-weight: 600; font-size: 12.5px; padding: 3px 10px;
              border-radius: 999px; background: var(--surface); border: 1px solid var(--line); color: var(--ink-3); }
  .livepill i { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
  .livepill.on { color: var(--basil); border-color: color-mix(in srgb, var(--basil) 35%, var(--line)); background: var(--basil-soft); }
  .livepill.on i { animation: beat 1.8s ease-in-out infinite; }
  @keyframes beat { 50% { opacity: .3; } }

  .banner { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; border-radius: 12px;
            background: var(--saffron-soft); border: 1px solid color-mix(in srgb, var(--saffron) 30%, transparent); }
  .banner .i { color: var(--saffron); margin-top: 2px; }
  .banner b { display: block; }
  .banner span { color: var(--ink-2); font-size: 14px; }

  /* Task rail: open tasks look like kitchen order slips clipped to a rail */
  .rail-wrap { display: grid; gap: 12px; }
  .railhead { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 8px 16px; }
  .railhead p { color: var(--ink-3); font-size: 13.5px; }
  .rail { display: flex; gap: 14px; overflow-x: auto; padding: 10px 2px 6px; scroll-snap-type: x proximity;
          border-top: 3px solid var(--line-strong); }
  .slip { --c: var(--saffron); position: relative; flex: 0 0 236px; scroll-snap-align: start; background: var(--paper);
          border: 1px solid var(--line); border-radius: 3px 3px 14px 14px; padding: 18px 16px 16px; box-shadow: var(--lift); }
  .slip::before { content: ""; position: absolute; top: -10px; left: 50%; width: 30px; height: 12px; margin-left: -15px;
                  border-radius: 3px; background: var(--line-strong); }
  .slip::after { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 4px; border-radius: 3px 3px 0 0; background: var(--c); }
  .slip.late { --c: var(--chili); }
  .slip .what { font-size: 13px; font-weight: 600; color: var(--c); }
  .slip .who { font: 750 27px/1.1 "Bricolage Grotesque", sans-serif; margin-top: 4px; }
  .slip .time { display: flex; align-items: baseline; justify-content: space-between; margin-top: 16px; padding-top: 12px;
                border-top: 1px dashed var(--line-strong); color: var(--ink-3); font-size: 13px; }
  .slip .time b { font: 650 22px/1 "Bricolage Grotesque", sans-serif; color: var(--ink); font-variant-numeric: tabular-nums; }
  .slip.calm { --c: var(--basil); flex-basis: 100%; max-width: 520px; display: flex; gap: 12px; align-items: center; }
  .slip.calm .i { width: 26px; height: 26px; color: var(--basil); }
  .slip.calm b { display: block; font: 650 18px/1.2 "Bricolage Grotesque", sans-serif; }
  .slip.calm span { color: var(--ink-3); font-size: 13.5px; }
  .soon { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; color: var(--ink-3); font-size: 13px; }

  /* Now: one strip of four numbers */
  .strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); background: var(--surface); border: 1px solid var(--line);
           border-radius: 16px; box-shadow: var(--lift); }
  .strip > div { padding: 18px 22px; border-left: 1px solid var(--line); min-width: 0; }
  .strip > div:first-child { border-left: 0; }
  .strip .v { font: 750 34px/1 "Bricolage Grotesque", sans-serif; font-variant-numeric: tabular-nums; }
  .strip .v small { font-size: 18px; color: var(--ink-3); font-weight: 650; }
  .strip .l { color: var(--ink-2); font-size: 13.5px; margin-top: 6px; display: flex; align-items: center; gap: 7px; }
  .strip .l i { width: 9px; height: 9px; border-radius: 3px; background: var(--c, var(--ink-3)); }
  .strip.stale .v { color: var(--ink-3); }
  @media (max-width: 760px) { .strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .strip > div:nth-child(3) { border-left: 0; } .strip > div:nth-child(n+3) { border-top: 1px solid var(--line); } }

  .floor { display: grid; gap: 20px; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); align-items: start; }
  @media (max-width: 1080px) { .floor { grid-template-columns: 1fr; } }
  .video { width: 100%; aspect-ratio: 16 / 9; background: #000; border-radius: 12px; object-fit: contain; display: block; }
  .novideo { aspect-ratio: 16 / 9; display: grid; place-items: center; text-align: center; padding: 20px;
             background: var(--surface-2); border-radius: 12px; color: var(--ink-3); }
  .planned { aspect-ratio: 16 / 9; border-radius: 12px; border: 1.5px dashed var(--line-strong); padding: 26px;
             display: grid; align-content: center; gap: 12px; background: var(--surface-2); }
  .planned h3 { font-size: 18px; display: flex; align-items: center; gap: 10px; }
  .kitchen-note { display: grid; gap: 6px; margin-top: 12px; font-size: 14px; }
  .kitchen-note p:first-child { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }

  .legend { display: flex; flex-wrap: wrap; gap: 6px 14px; font-size: 12.5px; color: var(--ink-2); }
  .legend span { display: inline-flex; align-items: center; gap: 6px; }
  .sw { width: 11px; height: 11px; border-radius: 4px; border: 2px solid var(--c); background: var(--cs); flex: none; }
  .s-kosong { --c: var(--basil); --cs: var(--basil-soft); }
  .s-menunggu_makanan { --c: var(--saffron); --cs: var(--saffron-soft); }
  .s-terlambat { --c: var(--chili); --cs: var(--chili-soft); }
  .s-terisi { --c: var(--blue); --cs: var(--blue-soft); }
  .plan { position: relative; aspect-ratio: 16 / 9; background: var(--surface-2); border-radius: 12px; overflow: hidden;
          background-image: linear-gradient(var(--grid) 1px, transparent 1px), linear-gradient(90deg, var(--grid) 1px, transparent 1px);
          background-size: 24px 24px; }
  .plan .empty { position: absolute; inset: 0; display: grid; place-items: center; text-align: center; padding: 20px; color: var(--ink-3); background: var(--surface-2); }
  .tbl { position: absolute; border: 2px solid var(--c); background: var(--cs); border-radius: 10px; min-width: 70px; min-height: 44px;
         display: grid; align-content: center; justify-items: center; text-align: center; padding: 3px 6px; transition: background-color .3s, border-color .3s; }
  .tbl b { font: 650 13px/1.2 "Bricolage Grotesque", sans-serif; }
  .tbl span { font-size: 11.5px; color: var(--ink-2); line-height: 1.25; }
  .plan.stale .tbl { opacity: .45; filter: grayscale(.7); }
  .tlist { display: grid; gap: 6px; margin-top: 14px; }
  .tlist div { display: flex; align-items: center; gap: 9px; padding: 8px 11px; border-radius: 10px; background: var(--surface-2); font-size: 14px; }
  .tlist b { font-weight: 600; }
  .tlist em { font-style: normal; color: var(--ink-3); margin-left: auto; text-align: right; font-size: 13px; }
  .privacy { color: var(--ink-3); font-size: 13px; display: flex; gap: 8px; align-items: center; }
  .privacy .i { width: 16px; height: 16px; }
</style>
@endpush
@section('content')
<main class="page">
  <div class="pagehead">
    <div>
      <h1>Beranda</h1>
      <p class="status"><span class="livepill" id="live_pill"><i></i><span id="live_label">Offline</span></span><span id="live_note">Menghubungkan ke kamera…</span></p>
    </div>
  </div>

  <div class="banner" id="offline_banner" hidden>
    @include('icon', ['n' => 'alert'])
    <div><b>Kamera belum aktif</b><span id="offline_text">Angka di halaman ini muncul lagi setelah mesin analitik tersambung ke kamera.</span></div>
  </div>

  <section class="rail-wrap" aria-labelledby="tasks_title">
    <div class="railhead">
      <h2 id="tasks_title">Perlu ditangani sekarang</h2>
      <p>Meja yang menunggu makanan. Merah = lewat <span id="late_min">20</span> menit, sama seperti peringatan Telegram.</p>
    </div>
    <div class="rail" id="tasks" aria-live="polite">
      <div class="slip calm">@include('icon', ['n' => 'check'])<div><b>Menunggu data kamera</b><span>Tugas muncul otomatis di sini.</span></div></div>
    </div>
    <p class="soon"><span class="tag">Segera</span> Tamu yang belum disapa pelayan dan meja yang belum dibersihkan juga akan muncul di papan ini.</p>
  </section>

  <section class="strip" id="live_strip" aria-label="Kondisi sekarang">
    <div><div class="v num" id="people_now">-</div><div class="l">Orang di dalam</div></div>
    <div style="--c: var(--blue)"><div class="v num" id="tables_occupied">-</div><div class="l"><i></i>Meja terisi</div></div>
    <div style="--c: var(--saffron)"><div class="v num" id="tables_waiting_food">-</div><div class="l"><i></i>Menunggu makanan</div></div>
    <div style="--c: var(--basil)"><div class="v num" id="tables_free">-</div><div class="l"><i></i>Meja kosong</div></div>
  </section>

  <section class="floor">
    <div class="panel">
      <div class="panelhead">
        <h2>Kamera</h2>
        <div class="seg" role="tablist" aria-label="Pilih CCTV">
          <button role="tab" data-cam="1" aria-pressed="true">CCTV 1 · Ruang makan</button>
          <button role="tab" data-cam="2" aria-pressed="false">CCTV 2 · Dapur</button>
        </div>
      </div>
      <div data-campanel="1">
        <div id="video_box" class="novideo">
          {{ $engineUrl ? 'Menunggu mesin analitik…' : 'Video belum diatur: isi RCIS_ENGINE_URL di pengaturan dashboard.' }}
        </div>
      </div>
      <div data-campanel="2" hidden>
        @if ($kitchenVideo)
          <video class="video" id="kitchen_video" src="{{ route('kitchen-video') }}" muted loop playsinline preload="none"
                 aria-label="Contoh rekaman dapur"></video>
          <div class="kitchen-note">
            <p><span class="tag">Contoh</span> Rekaman CCTV counter dan dapur sebuah kafe, belum dianalisis. Kamera dapur restoran ini belum dipasang.</p>
            <p class="muted">Nanti kamera ini mencatat jumlah piring keluar per hari dan berapa lama makanan menunggu di meja saji sebelum diantar. Status pesanan untuk pembeli memakai tablet dapur (tombol Mulai dan Selesai).</p>
          </div>
        @else
          <div class="planned">
            <h3>@include('icon', ['n' => 'cam']) CCTV dapur belum dipasang <span class="tag">Segera</span></h3>
            <p class="muted">Kamera ini akan mencatat jumlah piring keluar per hari dan berapa lama makanan menunggu di meja saji sebelum diantar.</p>
          </div>
        @endif
      </div>
    </div>

    <div class="panel">
      <div class="panelhead">
        <h2>Denah meja</h2>
        <div class="legend">
          <span><i class="sw s-kosong"></i>Kosong</span>
          <span><i class="sw s-menunggu_makanan"></i>Menunggu</span>
          <span><i class="sw s-terlambat"></i>Terlambat</span>
          <span><i class="sw s-terisi"></i>Makan</span>
        </div>
      </div>
      <div class="plan" id="plan"><div class="empty">Menunggu data meja…</div></div>
      <div class="tlist" id="tlist"></div>
    </div>
  </section>

  <p class="privacy">@include('icon', ['n' => 'lock']) Tanpa pengenalan wajah. Video tidak disimpan, yang tersimpan hanya angka dan jam.</p>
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
const engine = path => `${ENGINE}${path}${ENGINE_Q ? '?' + ENGINE_Q : ''}`;
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
const tableName = n => esc(String(n).replace(/^meja_/, 'Meja '));
const fmtTime = t => String(t ?? '').slice(11, 16);
const mins = s => Math.floor((s || 0) / 60);
const fmtSeat = s => s < 60 ? 'baru duduk' : s < 3600 ? `${mins(s)} mnt` : `${Math.floor(s / 3600)} j ${Math.floor(s % 3600 / 60)} m`;
let LATE = 20;

// kosong / menunggu_makanan / terisi from the engine; "terlambat" = waiting longer than the Telegram limit
const statusOf = t => t.status === 'menunggu_makanan' && mins(t.seated_seconds) >= LATE ? 'terlambat' : t.status;
const LABEL = {kosong: 'Kosong', menunggu_makanan: 'Menunggu makanan', terlambat: 'Terlambat', terisi: 'Sedang makan'};

function renderTasks(tables, on) {
  const box = document.getElementById('tasks');
  const waiting = tables.filter(t => t.status === 'menunggu_makanan').sort((a, b) => b.seated_seconds - a.seated_seconds);
  if (!on || !waiting.length) {
    box.innerHTML = `<div class="slip calm"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
      <div><b>${on ? 'Semua meja aman' : 'Belum ada data kamera'}</b><span>${on ? 'Tidak ada meja yang menunggu makanan.' : 'Tugas muncul otomatis saat kamera aktif.'}</span></div></div>`;
    return;
  }
  box.innerHTML = waiting.map(t => {
    const late = statusOf(t) === 'terlambat';
    const since = new Date(Date.now() - t.seated_seconds * 1000).toTimeString().slice(0, 5);
    return `<article class="slip${late ? ' late' : ''}"><div class="what">${late ? 'Makanan terlambat' : 'Menunggu makanan'}</div>
      <div class="who">${tableName(t.name)}</div>
      <div class="time"><span>duduk ${since}${t.guests ? ` · ${esc(t.guests)} tamu` : ''}</span><b>${mins(t.seated_seconds)} mnt</b></div></article>`;
  }).join('');
}

function renderPlan(tables, on) {
  const plan = document.getElementById('plan'), list = document.getElementById('tlist');
  plan.classList.toggle('stale', !on);
  tables = [...tables].sort((a, b) => String(a.name).localeCompare(String(b.name), 'id', {numeric: true}));
  if (!on || !tables.length) {
    plan.innerHTML = `<div class="empty">${on ? 'Belum ada meja yang dikenali. Meja muncul otomatis setelah kamera melihatnya beberapa saat.' : 'Denah muncul saat kamera aktif.'}</div>`;
    list.innerHTML = '';
    return;
  }
  plan.innerHTML = tables.map(t => {
    const [x1, y1, x2, y2] = t.box.map(v => Math.min(1, Math.max(0, v)) * 100), st = statusOf(t);
    const info = t.status === 'kosong' ? 'Kosong' : `${t.guests || '?'} tamu · ${fmtSeat(t.seated_seconds)}`;
    return `<div class="tbl s-${st}" style="left:${x1}%;top:${y1}%;width:${x2 - x1}%;height:${y2 - y1}%" title="${tableName(t.name)}: ${LABEL[st]}">
      <b>${tableName(t.name)}</b><span>${esc(info)}</span></div>`;
  }).join('');
  list.innerHTML = tables.map(t => { const st = statusOf(t);
    return `<div><i class="sw s-${st}"></i><b>${tableName(t.name)}</b><em>${LABEL[st]}${t.status === 'kosong' ? '' : ' · ' + fmtSeat(t.seated_seconds)}</em></div>`; }).join('');
}

async function loadLive() {
  try {
    const r = await fetch(@json(route('live')), {cache: 'no-store', headers: {Accept: 'application/json'}});
    if (r.status === 401 || r.redirected) return location.reload();
    const l = await r.json();
    ENGINE_Q = l.engine_query || ''; LATE = l.food_late_minutes || 20;
    document.getElementById('late_min').textContent = LATE;
    const on = !!l.available, tables = on ? l.tables || [] : [], total = tables.length;
    document.getElementById('live_pill').classList.toggle('on', on);
    document.getElementById('live_label').textContent = on ? 'Live' : 'Offline';
    document.getElementById('live_note').textContent = on
      ? `Kamera aktif${l.fps ? ` · ${l.fps.toFixed(0)} FPS` : ''}`
      : (l.updated_at ? `Data terakhir pukul ${fmtTime(l.updated_at)}` : 'Mesin analitik belum mengirim data');
    document.getElementById('offline_banner').hidden = on;
    if (!on) document.getElementById('offline_text').textContent = l.updated_at
      ? `Data terakhir pukul ${fmtTime(l.updated_at)}. Nyalakan mesin analitik atau cek koneksi kamera.`
      : 'Mesin analitik belum pernah mengirim data.';
    document.getElementById('live_strip').classList.toggle('stale', !on);
    document.getElementById('people_now').textContent = on ? (l.people_now ?? 0) : '-';
    document.getElementById('tables_occupied').innerHTML = !on ? '-' : total ? `${l.tables_occupied ?? 0}<small>/${total}</small>` : (l.tables_occupied ?? 0);
    document.getElementById('tables_waiting_food').textContent = on ? (l.tables_waiting_food ?? 0) : '-';
    document.getElementById('tables_free').textContent = on && total ? tables.filter(t => t.status === 'kosong').length : '-';
    renderTasks(tables, on);
    renderPlan(tables, on);
    if (on && ENGINE && !document.querySelector('#video_box img')) {
      const box = document.getElementById('video_box'), img = new Image();
      img.className = 'video'; img.alt = 'Video CCTV 1 dengan kotak deteksi';
      img.onerror = () => { box.className = 'novideo'; box.textContent = 'Video tidak bisa dibuka dari perangkat ini.'; };
      img.src = engine('/video');
      box.className = ''; box.replaceChildren(img);  // MJPEG streams may never fire onload
    }
  } catch (e) { /* engine or server restarting: try again next tick */ }
}

document.querySelectorAll('[data-cam]').forEach(b => b.addEventListener('click', () => {
  document.querySelectorAll('[data-cam]').forEach(x => x.setAttribute('aria-pressed', x === b));
  document.querySelectorAll('[data-campanel]').forEach(p => p.hidden = p.dataset.campanel !== b.dataset.cam);
  const kv = document.getElementById('kitchen_video');  // play the sample only while its tab is open
  if (kv) b.dataset.cam === '2' ? kv.play().catch(() => {}) : kv.pause();
}));
loadLive();
setInterval(loadLive, 3000);
</script>
@endpush
