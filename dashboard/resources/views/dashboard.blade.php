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

  .banner { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; border-radius: 8px;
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
          border: 1px solid var(--line); border-radius: 2px 2px 8px 8px; padding: 16px 14px 14px; }
  .slip.new { animation: drop .35s var(--ease) both; }
  @keyframes drop { from { opacity: 0; transform: translateY(-8px) rotate(-1deg); } }
  .slip::before { content: ""; position: absolute; top: -10px; left: 50%; width: 30px; height: 12px; margin-left: -15px;
                  border-radius: 3px; background: var(--line-strong); }
  .slip::after { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 4px; border-radius: 3px 3px 0 0; background: var(--c); }
  .slip.late { --c: var(--chili); }
  .slip .what { font-size: 13px; font-weight: 600; color: var(--c); }
  .slip .who { font-size: 24px; font-weight: 600; line-height: 1.15; letter-spacing: -.015em; margin-top: 4px; }
  .slip .time { display: flex; align-items: baseline; justify-content: space-between; margin-top: 16px; padding-top: 12px;
                border-top: 1px dashed var(--line-strong); color: var(--ink-3); font-size: 13px; }
  .slip .time b { font-size: 20px; font-weight: 600; line-height: 1; color: var(--ink); font-variant-numeric: tabular-nums; }
  .slip.calm { --c: var(--basil); flex-basis: 100%; max-width: 520px; display: flex; gap: 12px; align-items: center; }
  .slip.calm .i { width: 26px; height: 26px; color: var(--basil); }
  .slip.calm b { display: block; font-size: 15px; font-weight: 600; }
  .slip.calm span { color: var(--ink-3); font-size: 13.5px; }
  .soon { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; color: var(--ink-3); font-size: 13px; }

  /* Now: one strip of four numbers */
  .strip { display: grid; grid-template-columns: repeat(var(--cols, 4), minmax(0, 1fr)); background: var(--surface); border: 1px solid var(--line);
           border-radius: 10px; }
  .strip > div { padding: 16px 20px; border-left: 1px solid var(--line); min-width: 0; }
  .strip > div:first-child { border-left: 0; }
  .strip .v { font-size: 30px; line-height: 1; }
  .strip .v small { font-size: 16px; color: var(--ink-3); font-weight: 500; }
  .strip .l { color: var(--ink-2); font-size: 13.5px; margin-top: 6px; display: flex; align-items: center; gap: 7px; }
  .strip .l i { width: 9px; height: 9px; border-radius: 3px; background: var(--c, var(--ink-3)); }
  .strip.stale .v { color: var(--ink-3); }
  @media (max-width: 760px) { .strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .strip > div:nth-child(3) { border-left: 0; } .strip > div:nth-child(n+3) { border-top: 1px solid var(--line); } }

  .floor { display: grid; gap: 20px; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); align-items: start; }
  @media (max-width: 1080px) { .floor { grid-template-columns: 1fr; } }
  .video { width: 100%; aspect-ratio: 16 / 9; background: #000; border-radius: 8px; object-fit: contain; display: block; }
  .novideo { aspect-ratio: 16 / 9; display: grid; place-items: center; text-align: center; padding: 20px;
             background: var(--surface-2); border-radius: 8px; color: var(--ink-3); }
  .planned { aspect-ratio: 16 / 9; border-radius: 8px; border: 1.5px dashed var(--line-strong); padding: 26px;
             display: grid; align-content: center; gap: 12px; background: var(--surface-2); }
  .planned h3 { font-size: 18px; display: flex; align-items: center; gap: 10px; }
  .kitchen-note { display: grid; gap: 6px; margin-top: 12px; font-size: 14px; }
  .kitchen-note p:first-child { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }

  .legend { display: flex; flex-wrap: wrap; gap: 6px 14px; font-size: 12.5px; color: var(--ink-2); }
  .legend span { display: inline-flex; align-items: center; gap: 6px; }
  .sw { width: 10px; height: 10px; border-radius: 3px; border: 1.5px solid var(--c); background: var(--cs); flex: none; }
  .s-kosong { --c: var(--basil); --cs: var(--basil-soft); }
  .s-menunggu_makanan { --c: var(--saffron); --cs: var(--saffron-soft); }
  .s-terlambat { --c: var(--chili); --cs: var(--chili-soft); }
  .s-terisi { --c: var(--blue); --cs: var(--blue-soft); }
  .s-penuh { --c: var(--chili); --cs: var(--chili-soft); }
  .banner.full { background: var(--chili-soft); border-color: color-mix(in srgb, var(--chili) 30%, transparent); }
  .banner.full .i { color: var(--chili); }
  .strip .warn .v { color: var(--chili); }
  .plan { position: relative; aspect-ratio: 16 / 9; background: var(--surface-2); border-radius: 8px; overflow: hidden;
          background-image: linear-gradient(var(--grid) 1px, transparent 1px), linear-gradient(90deg, var(--grid) 1px, transparent 1px);
          background-size: 24px 24px; }
  .planwrap { overflow-x: auto; overscroll-behavior-x: contain; border-radius: 8px; -webkit-overflow-scrolling: touch; }
  .planwrap .plan { min-width: 720px; }  /* phone: swipe left/right to see the tables on the right */
  .planhint { display: none; font-size: 12.5px; color: var(--ink-3); margin-top: 6px; }
  @media (max-width: 760px) { .planhint { display: block; } }
  .plan .empty { position: absolute; inset: 0; display: grid; place-items: center; text-align: center; padding: 20px; color: var(--ink-3); background: var(--surface-2); }
  .tbl { position: absolute; border: 1.5px solid var(--c); background: var(--cs); border-radius: 6px; min-width: 70px; min-height: 44px;
         display: grid; align-content: center; justify-items: center; text-align: center; padding: 3px 6px; transition: background-color .3s, border-color .3s; }
  .tbl b { font-size: 12.5px; font-weight: 600; line-height: 1.2; }
  .tbl span { font-size: 11.5px; color: var(--ink-2); line-height: 1.25; }
  .plan.stale .tbl { opacity: .45; filter: grayscale(.7); }
  .tlist { display: grid; gap: 6px; margin-top: 14px; }
  .tlist div { display: flex; align-items: center; gap: 9px; padding: 7px 10px; border-radius: 6px; background: var(--surface-2); font-size: 14px; }
  .tlist b { font-weight: 600; }
  .tlist em { font-style: normal; color: var(--ink-3); margin-left: auto; text-align: right; font-size: 13px; }
  .privacy { color: var(--ink-3); font-size: 13px; display: flex; gap: 8px; align-items: center; }
  .privacy .i { width: 16px; height: 16px; }

  /* Per-CCTV tabs: settings form and the features without a Beranda section */
  .campanel { display: grid; gap: 22px; }
  .floor.solo { grid-template-columns: minmax(0, 1fr); max-width: 980px; }
  .camform { display: grid; gap: 16px; }
  .camform .locpick { max-width: 320px; }
  .camrow { display: flex; flex-wrap: wrap; gap: 12px 20px; align-items: end; }
  .camrow label:first-child { flex: 1 1 260px; max-width: 360px; }
  .cleanrow { display: grid; gap: 10px; grid-template-columns: minmax(0, 2fr) repeat(3, minmax(0, 1fr)); padding: 4px 0; }
  @media (max-width: 640px) { .cleanrow { grid-template-columns: 1fr 1fr; } }
  .camform fieldset { border: 1px solid var(--line); border-radius: 8px; padding: 12px 16px 14px; display: grid; gap: 4px; }
  .camform legend { font-weight: 600; font-size: 13.5px; padding: 0 6px; color: var(--ink-2); }
  .check { display: flex; align-items: center; gap: 10px; font-size: 14.5px; font-weight: 400; color: var(--ink); padding: 7px 0; cursor: pointer; }
  .check .tag { margin-left: auto; }
  .settings > summary { cursor: pointer; font-weight: 600; list-style: none; display: flex; align-items: center; gap: 8px; }
  .settings > summary::-webkit-details-marker { display: none; }
  .settings > summary::after { content: "▾"; color: var(--ink-3); }
  .settings[open] > summary { margin-bottom: 16px; }
  .featgrid { display: grid; gap: 10px; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); }
  .camtabs { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
  .feat { display: grid; gap: 6px; padding: 14px 16px; border-radius: 8px; background: var(--surface-2); color: inherit; text-decoration: none; }
  .feat b { font-weight: 600; }
  .feat span { font-size: 13px; color: var(--ink-3); }
  a.feat:hover { outline: 2px solid var(--basil-soft); }
  a.feat span { color: var(--basil); font-weight: 600; }
  .feat .today { font-style: normal; font-size: 20px; font-weight: 600; font-variant-numeric: tabular-nums; }
</style>
@endpush
@section('content')
<main class="page">
  <div class="pagehead">
    <div>
      <h1>Beranda</h1>
      <p class="status"><span class="livepill" id="live_pill"><i></i><span id="live_label">Offline</span></span><span id="live_note">Menghubungkan ke kamera…</span></p>
    </div>
    <div class="camtabs">
      <div class="seg" role="tablist" aria-label="Pilih CCTV">
        @foreach ($cameras as $c)
          <button role="tab" data-cam="{{ $c['id'] }}" aria-pressed="{{ $c['id'] === $active ? 'true' : 'false' }}">CCTV {{ $c['id'] }} · {{ $c['name'] ?: ($c['location'] ? $locations[$c['location']] : 'belum diatur') }}</button>
        @endforeach
      </div>
      @if ($nextCam)<a class="btn ghost small" href="?cam={{ $nextCam }}">+ Tambah CCTV</a>@endif
    </div>
  </div>
  @if (session('status'))<p class="alert ok">{{ session('status') }}</p>@endif
  @if ($errors->any())<p class="alert err">{{ $errors->first() }}</p>@endif

  <div class="banner" id="offline_banner" hidden>
    @include('icon', ['n' => 'alert'])
    <div><b>Kamera belum aktif</b><span id="offline_text">Angka di halaman ini muncul lagi setelah mesin analitik tersambung ke kamera.</span></div>
  </div>

  @foreach ($cameras as $c)
  @php
    $f = $c['features'];
    $loc = $c['location'];
    $others = $loc ? array_filter(array_intersect_key($catalog[$loc], array_flip($f)), fn ($x) => $x['show'] !== 'beranda') : [];
    // numbers in the "now" strip per ticked feature
    $cols = array_sum(array_intersect_key(['R2' => 1, 'R4' => 2, 'R6' => 1, 'D1' => 1, 'D2' => 1, 'D3' => 2, 'P8' => 3, 'P2' => 1], array_flip($f)));
    $plan = in_array('R4', $f, true) || in_array('P2', $f, true);
  @endphp
  <div class="campanel" data-campanel="{{ $c['id'] }}" data-engine="{{ $c['engine'] }}" @if ($c['id'] !== $active) hidden @endif>
    @if (! $loc)
      @can('admin')
        <section class="panel">
          <div class="panelhead"><div><h2>Atur CCTV {{ $c['id'] }}</h2><p>Pilih di mana kamera ini dipasang, lalu centang angka yang ingin dilihat. Cukup sekali, bisa diubah kapan saja.</p></div></div>
          @include('camera-form', ['c' => $c])
        </section>
      @else
        <div class="banner">@include('icon', ['n' => 'cam'])<div><b>CCTV ini belum diatur</b><span>Minta admin memilih lokasi dan fitur untuk CCTV {{ $c['id'] }}.</span></div></div>
      @endcan
    @endif

    @if (in_array('R6', $f, true))
    <section class="rail-wrap">
      <div class="railhead">
        <h2>Perlu ditangani sekarang</h2>
        <p>Meja yang menunggu makanan. Merah = lewat <span data-live="late_min">20</span> menit, sama seperti peringatan Telegram.</p>
      </div>
      <div class="rail" data-live="tasks" aria-live="polite">
        <div class="slip calm">@include('icon', ['n' => 'check'])<div><b>Menunggu data kamera</b><span>Tugas muncul otomatis di sini.</span></div></div>
      </div>
    </section>
    @endif

    @if (in_array('P3', $f, true))
    <div class="banner full" data-live="full_banner" hidden>
      @include('icon', ['n' => 'alert'])
      <div><b>Parkir penuh</b><span>Semua slot terisi. Peringatan juga dikirim ke Telegram.</span></div>
    </div>
    @endif

    @if ($cols)
    <section class="strip" data-live="strip" aria-label="Kondisi sekarang" style="--cols: {{ $cols }}">
      @if (in_array('R2', $f, true))<div><div class="v num" data-live="people_now">-</div><div class="l">Orang di dalam</div></div>@endif
      @if (in_array('P8', $f, true))
        <div><div class="v num" data-live="veh_motor">-</div><div class="l">Motor</div></div>
        <div style="--c: var(--blue)"><div class="v num" data-live="veh_mobil">-</div><div class="l"><i></i>Mobil</div></div>
        <div style="--c: var(--saffron)"><div class="v num" data-live="veh_besar">-</div><div class="l"><i></i>Bus / truk</div></div>
      @endif
      @if (in_array('P2', $f, true))<div style="--c: var(--blue)"><div class="v num" data-live="slots_used">-</div><div class="l"><i></i>Slot terisi</div></div>@endif
      @if (in_array('D1', $f, true))<div><div class="v num" data-live="people_now">-</div><div class="l">Pegawai di dapur</div></div>@endif
      @if (in_array('D2', $f, true))<div data-live="empty_cell"><div class="v num" data-live="kitchen_empty">-</div><div class="l">Menit dapur kosong</div></div>@endif
      @if (in_array('D3', $f, true))
        <div style="--c: var(--saffron)"><div class="v num" data-live="plates_waiting">-</div><div class="l"><i></i>Piring menunggu diantar</div></div>
        <div data-live="plate_cell"><div class="v num" data-live="plate_wait_max">-</div><div class="l">Menit piring terlama</div></div>
      @endif
      @if (in_array('R4', $f, true))<div style="--c: var(--blue)"><div class="v num" data-live="tables_occupied">-</div><div class="l"><i></i>Meja terisi</div></div>@endif
      @if (in_array('R6', $f, true))<div style="--c: var(--saffron)"><div class="v num" data-live="tables_waiting_food">-</div><div class="l"><i></i>Menunggu makanan</div></div>@endif
      @if (in_array('R4', $f, true))<div style="--c: var(--basil)"><div class="v num" data-live="tables_free">-</div><div class="l"><i></i>Meja kosong</div></div>@endif
    </section>
    @endif

    <section class="floor{{ $plan ? '' : ' solo' }}">
      <div class="panel">
        <div class="panelhead"><h2>Kamera</h2><p>CCTV {{ $c['id'] }}{{ $loc ? ' · '.$locations[$loc] : '' }}</p></div>
        @if ($loc === 'dapur' && $kitchenVideo)
          <video class="video" data-kitchen src="{{ route('kitchen-video') }}" muted loop playsinline preload="none" aria-label="Contoh rekaman dapur"></video>
          <div class="kitchen-note">
            <p><span class="tag">Contoh</span> Rekaman CCTV counter dan dapur sebuah kafe, belum dianalisis. Kamera dapur restoran ini belum dipasang.</p>
          </div>
        @else
          <div data-live="video" class="novideo">{{ $c['engine'] ? 'Menunggu mesin analitik…' : 'Video belum diatur: isi RCIS_ENGINE_URL di pengaturan dashboard.' }}</div>
        @endif
      </div>

      @if (in_array('R4', $f, true))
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
        <div class="planwrap"><div class="plan" data-live="plan"><div class="empty">Menunggu data meja…</div></div></div>
        <p class="planhint">Geser denah ke kiri/kanan untuk melihat semua meja.</p>
        <div class="tlist" data-live="tlist"></div>
      </div>
      @endif

      @if (in_array('P2', $f, true))
      <div class="panel">
        <div class="panelhead">
          <h2>Slot parkir</h2>
          <div class="legend"><span><i class="sw s-kosong"></i>Kosong</span><span><i class="sw s-terisi"></i>Terisi</span></div>
        </div>
        <div class="planwrap"><div class="plan" data-live="slots"><div class="empty">Menunggu data parkir…</div></div></div>
        <p class="planhint">Geser ke kiri/kanan untuk melihat semua slot.</p>
      </div>
      @endif
    </section>

    @if ($others)
    <section class="panel">
      <div class="panelhead"><div><h2>Fitur lain di CCTV ini</h2><p>Angka hari ini. Grafik dan perbandingan lengkap ada di Laporan.</p></div></div>
      <div class="featgrid">
        @foreach ($others as $code => $x)
          @if ($x['show'] === 'laporan')
            <a class="feat" href="{{ route('report', ['lokasi' => $loc]) }}"><b>{{ $x['label'] }}</b><em class="today" data-stat="{{ $code }}">-</em><span>Lihat di Laporan</span></a>
          @elseif ($x['show'] === 'telegram')
            <div class="feat"><b>{{ $x['label'] }}</b><span>{{ $code === 'R15' ? 'Dikirim ke Telegram sesuai jadwal. Cek status hari ini dengan /bersih.' : 'Dikirim ke Telegram saat terjadi, sekali per kejadian.' }}</span></div>
          @else
            <div class="feat"><b>{{ $x['label'] }}</b><span><span class="tag">Segera</span> Belum dihitung mesin.</span></div>
          @endif
        @endforeach
      </div>
    </section>
    @endif

    @if ($loc)
      @can('admin')
        <details class="panel settings">
          <summary>Ubah pengaturan CCTV {{ $c['id'] }}</summary>
          @include('camera-form', ['c' => $c])
        </details>
      @endcan
    @endif
  </div>
  @endforeach

  <p class="privacy">@include('icon', ['n' => 'lock']) Tanpa pengenalan wajah. Video tidak disimpan, yang tersimpan hanya angka dan jam.</p>
</main>
@endsection
@push('scripts')
<script>
// 127.0.0.1 only works on this Mac; from a phone/laptop the engine is on the same host as this page.
const engineBase = raw => {
  if (!raw) return '';
  const u = new URL(raw), local = ['127.0.0.1', 'localhost'];
  if (local.includes(u.hostname) && !local.includes(location.hostname)) u.hostname = location.hostname;
  return u.origin;
};
let ENGINE_Q = '';  // signed ?exp=&sig= from /live, so logged-in users need no second password
let active = @json($active);
const panelOf = n => document.querySelector(`[data-campanel="${n}"]`);
const part = (p, name) => p.querySelector(`[data-live="${name}"]`);
const calm = matchMedia('(prefers-reduced-motion: reduce)');
function tween(el, to) {
  const from = Number(el.textContent), id = el._tw = (el._tw || 0) + 1;  // a newer value cancels a running count
  if (calm.matches || !Number.isInteger(to) || !Number.isInteger(from) || el.textContent === '' || from === to) { el.textContent = to; return; }
  const t0 = performance.now(), step = now => {
    if (el._tw !== id) return;
    const k = Math.min(1, (now - t0) / 500), e = 1 - (1 - k) ** 3;
    el.textContent = Math.round(from + (to - from) * e);
    if (k < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}
const setText = (p, name, v) => { const el = part(p, name); if (el) tween(el, v); };
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
const tableName = n => esc(String(n).replace(/^meja_/, 'Meja '));
const fmtTime = t => String(t ?? '').slice(11, 16);
const mins = s => Math.floor((s || 0) / 60);
const fmtSeat = s => s < 60 ? 'baru duduk' : s < 3600 ? `${mins(s)} mnt` : `${Math.floor(s / 3600)} j ${Math.floor(s % 3600 / 60)} m`;
let LATE = 20;
const GREET = @json((float) config('services.telegram.greet_minutes'));  // R13
const KITCHEN_EMPTY = @json((float) config('rcis.kitchen_empty_minutes')), PLATE_LATE = @json((float) config('rcis.plate_late_minutes'));

// kosong / menunggu_makanan / terisi from the engine; "terlambat" = waiting longer than the Telegram limit
const statusOf = t => t.status === 'menunggu_makanan' && mins(t.seated_seconds) >= LATE ? 'terlambat' : t.status;
const LABEL = {kosong: 'Kosong', menunggu_makanan: 'Menunggu makanan', terlambat: 'Terlambat', terisi: 'Sedang makan'};

function renderTasks(p, tables, on) {
  const box = part(p, 'tasks');
  if (!box) return;  // R6 not ticked for this CCTV
  // R13: seated GREET minutes and no waiter has stopped at the table yet (engine 'greeted'; missing = old engine)
  const greet = t => t.status !== 'kosong' && t.greeted === false && mins(t.seated_seconds) >= GREET;
  const waiting = tables.filter(t => t.status === 'menunggu_makanan' || greet(t)).sort((a, b) => b.seated_seconds - a.seated_seconds);
  if (!on || !waiting.length) {
    box.dataset.seen = '';
    box.innerHTML = `<div class="slip calm"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
      <div><b>${on ? 'Semua meja aman' : 'Belum ada data kamera'}</b><span>${on ? 'Tidak ada meja yang menunggu makanan.' : 'Tugas muncul otomatis saat kamera aktif.'}</span></div></div>`;
    return;
  }
  const seen = new Set((box.dataset.seen || '').split('|'));
  box.dataset.seen = waiting.map(t => t.name).join('|');
  box.innerHTML = waiting.map(t => {
    const hi = greet(t), late = !hi && statusOf(t) === 'terlambat', fresh = !seen.has(String(t.name));
    const since = new Date(Date.now() - t.seated_seconds * 1000).toTimeString().slice(0, 5);
    return `<article class="slip${hi || late ? ' late' : ''}${fresh ? ' new' : ''}"><div class="what">${hi ? 'Belum disapa' : late ? 'Makanan terlambat' : 'Menunggu makanan'}</div>
      <div class="who">${tableName(t.name)}</div>
      <div class="time"><span>duduk ${since}${t.guests ? ` · ${esc(t.guests)} tamu` : ''}</span><b>${mins(t.seated_seconds)} mnt</b></div></article>`;
  }).join('');
}

function renderPlan(p, tables, on) {
  const plan = part(p, 'plan'), list = part(p, 'tlist');
  if (!plan) return;  // R4 not ticked for this CCTV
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
    // eating: how long the food took; waiting: how long they have waited so far
    const when = t.status === 'kosong' ? '' : t.food_wait_seconds != null ? ` · makanan datang setelah ${Math.max(1, mins(t.food_wait_seconds))} mnt`
      : t.status === 'menunggu_makanan' ? ` · sudah ${fmtSeat(t.seated_seconds)}` : ' · ' + fmtSeat(t.seated_seconds);
    return `<div><i class="sw s-${st}"></i><b>${tableName(t.name)}</b><em>${LABEL[st]}${when}</em></div>`; }).join('');
}

function renderSlots(p, slots, on) {
  const plan = part(p, 'slots');
  if (!plan) return;  // P2 not ticked for this CCTV
  plan.classList.toggle('stale', !on);
  if (!on || !slots.length) {
    plan.innerHTML = `<div class="empty">${on ? 'Belum ada slot. Gambar slot sekali dengan scripts/draw_zones.py (jenis "slot").' : 'Slot muncul saat kamera aktif.'}</div>`;
    return;
  }
  plan.innerHTML = slots.map(s => {
    const [x1, y1, x2, y2] = s.box.map(v => Math.min(1, Math.max(0, v)) * 100), st = s.occupied ? 'terisi' : 'kosong';
    return `<div class="tbl s-${st}" style="left:${x1}%;top:${y1}%;width:${x2 - x1}%;height:${y2 - y1}%"><b>${esc(s.name)}</b><span>${s.occupied ? 'Terisi' : 'Kosong'}</span></div>`;
  }).join('');
}

const TODAY = {  // feature code -> today's number from /stats?range=today (Laporan "Hari ini")
  R1: s => `${s.visitors} pengunjung`,
  R7: s => s.avg_seated_seconds == null ? 'belum ada data' : `rata-rata ${Math.max(1, mins(s.avg_seated_seconds))} mnt`,
  R11: s => `${s.groups?.total ?? 0} rombongan`,
  R14: s => s.avg_clean_seconds == null ? 'belum ada data' : `rata-rata ${Math.max(1, mins(s.avg_clean_seconds))} mnt`,
  R28: s => `${s.gender?.male ?? 0} pria · ${s.gender?.female ?? 0} wanita · ${s.age?.anak ?? 0} anak`,
  D4: s => `${s.kitchen?.plates ?? 0} piring`,
  P1: s => `${Object.values(s.parking?.in || {}).reduce((a, b) => a + b, 0)} kendaraan masuk`,
};
async function loadToday() {
  const cells = document.querySelectorAll('[data-stat]');
  if (!cells.length) return;
  try {
    const r = await fetch(`${@json(route('stats'))}?range=today`, {cache: 'no-store', headers: {Accept: 'application/json'}});
    if (!r.ok) return;
    const s = await r.json();
    cells.forEach(el => { const f = TODAY[el.dataset.stat]; el.textContent = f ? f(s) : ''; });
  } catch (e) { /* keep the last numbers */ }
}
loadToday(); setInterval(loadToday, 60000);

async function loadLive() {
  const cam = active, p = panelOf(cam);
  try {
    const r = await fetch(`${@json(route('live'))}?cam=${cam}`, {cache: 'no-store', headers: {Accept: 'application/json'}});
    if (r.status === 401 || r.redirected) return location.reload();
    const l = await r.json();
    if (cam !== active) return;  // tab changed while waiting
    ENGINE_Q = l.engine_query || ''; LATE = l.food_late_minutes || 20;
    setText(p, 'late_min', LATE);
    const on = !!l.available, tables = on ? l.tables || [] : [], total = tables.length;
    document.getElementById('live_pill').classList.toggle('on', on);
    document.getElementById('live_label').textContent = on ? 'Live' : 'Offline';
    document.getElementById('live_note').textContent = on
      ? `CCTV ${cam} aktif${l.fps ? ` · ${l.fps.toFixed(0)} FPS` : ''}`
      : (l.updated_at ? `Data terakhir CCTV ${cam} pukul ${fmtTime(l.updated_at)}` : `Mesin analitik CCTV ${cam} belum mengirim data`);
    document.getElementById('offline_banner').hidden = on;
    if (!on) document.getElementById('offline_text').textContent = l.updated_at
      ? `Data terakhir pukul ${fmtTime(l.updated_at)}. Nyalakan mesin analitik atau cek koneksi kamera.`
      : 'Mesin analitik untuk CCTV ini belum pernah mengirim data.';
    part(p, 'strip')?.classList.toggle('stale', !on);
    setText(p, 'people_now', on ? (l.people_now ?? 0) : '-');
    const occ = part(p, 'tables_occupied');
    if (occ) occ.innerHTML = !on ? '-' : total ? `${l.tables_occupied ?? 0}<small>/${total}</small>` : (l.tables_occupied ?? 0);
    const veh = l.counts || {};  // kitchen / parking CCTV numbers (counts_json)
    setText(p, 'veh_motor', on ? (veh.motor ?? 0) : '-');
    setText(p, 'veh_mobil', on ? (veh.mobil ?? 0) : '-');
    setText(p, 'veh_besar', on ? (veh.bus ?? 0) + (veh.truk ?? 0) : '-');
    setText(p, 'tables_waiting_food', on ? (l.tables_waiting_food ?? 0) : '-');
    setText(p, 'slots_used', on ? `${veh.slot_used ?? 0}/${veh.slot_total ?? 0}` : '-');
    setText(p, 'kitchen_empty', on ? mins(veh.empty_seconds) : '-');
    setText(p, 'plates_waiting', on ? (veh.plates_waiting ?? 0) : '-');
    setText(p, 'plate_wait_max', on ? mins(veh.plate_wait_max) : '-');
    part(p, 'empty_cell')?.classList.toggle('warn', on && mins(veh.empty_seconds) >= KITCHEN_EMPTY);
    part(p, 'plate_cell')?.classList.toggle('warn', on && mins(veh.plate_wait_max) >= PLATE_LATE);
    const banner = part(p, 'full_banner');
    if (banner) banner.hidden = !(on && veh.full);
    renderSlots(p, veh.slots || [], on);
    setText(p, 'tables_free', on && total ? tables.filter(t => t.status === 'kosong').length : '-');
    renderTasks(p, tables, on);
    renderPlan(p, tables, on);
    const sample = p.querySelector('[data-kitchen]');
    if (on && sample) {  // this CCTV's engine is running: its real stream replaces the sample clip
      sample.pause(); p.querySelector('.kitchen-note')?.remove();
      sample.outerHTML = '<div data-live="video" class="novideo">Menunggu mesin analitik…</div>';
    }
    const box = part(p, 'video'), base = engineBase(p.dataset.engine);
    if (on && box && base && !box.querySelector('img')) {
      const img = new Image();
      img.className = 'video'; img.alt = `Video CCTV ${cam} dengan kotak deteksi`;
      img.onerror = () => { box.className = 'novideo'; box.textContent = 'Video tidak bisa dibuka dari perangkat ini.'; };
      img.src = `${base}/video${ENGINE_Q ? '?' + ENGINE_Q : ''}`;
      box.className = ''; box.replaceChildren(img);  // MJPEG streams may never fire onload
    }
  } catch (e) { /* engine or server restarting: try again next tick */ }
}

function showCam(n) {
  active = n;
  document.querySelectorAll('[data-cam]').forEach(b => b.setAttribute('aria-pressed', Number(b.dataset.cam) === n));
  document.querySelectorAll('[data-campanel]').forEach(p => {
    const on = Number(p.dataset.campanel) === n;
    p.hidden = !on;
    const box = part(p, 'video');  // hidden tab: close its stream, the engine only encodes video while someone watches
    if (!on && box?.querySelector('img')) { box.replaceChildren(); box.className = 'novideo'; box.textContent = 'Menunggu mesin analitik…'; }
    const kv = p.querySelector('[data-kitchen]');
    if (kv) on ? kv.play().catch(() => {}) : kv.pause();
  });
  history.replaceState(null, '', `?cam=${n}`);
  loadLive();
}
document.querySelectorAll('[data-cam]').forEach(b => b.addEventListener('click', () => showCam(Number(b.dataset.cam))));

// Settings form: only the chosen location's features are shown and sent
document.querySelectorAll('[data-camform]').forEach(form => {
  const sel = form.querySelector('[data-locselect]');
  const sync = () => {
    form.querySelectorAll('fieldset[data-loc]').forEach(fs => { fs.hidden = fs.disabled = fs.dataset.loc !== sel.value; });
    form.querySelector('.pickhint').hidden = !!sel.value;
  };
  sel.addEventListener('change', sync);
  sync();
});

showCam(active);
setInterval(loadLive, 3000);
</script>
@endpush
