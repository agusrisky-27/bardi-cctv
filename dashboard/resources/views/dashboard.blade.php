@extends('layout')
@section('title', 'Beranda · RCIS')
@push('head')
<style>
  .camtabs { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; min-width: 0; max-width: 100%; }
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
  .rail { display: grid; gap: 10px; grid-template-columns: repeat(auto-fill, minmax(176px, 1fr)); }
  .slip { --c: var(--saffron); position: relative; background: var(--paper); border: 1px solid var(--line);
          border-left: 4px solid var(--c); border-radius: 8px; padding: 10px 12px; display: grid; gap: 2px; }
  .slip.new { animation: drop .35s var(--ease) both; }
  @keyframes drop { from { opacity: 0; transform: translateY(-8px) rotate(-1deg); } }
  .slip.late { --c: var(--chili); }
  .slip.served { --c: var(--blue); }
  .slip .top { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
  .slip .who { font-size: 17px; font-weight: 600; line-height: 1.2; }
  .slip .top b { font-size: 17px; font-weight: 600; color: var(--c); font-variant-numeric: tabular-nums; white-space: nowrap; }
  .slip .what { font-size: 12.5px; font-weight: 600; color: var(--c); }
  .slip .time { color: var(--ink-3); font-size: 12.5px; }
  .slip.calm { --c: var(--basil); grid-column: 1 / -1; display: flex; gap: 10px; align-items: center; padding: 9px 12px; }
  .slip.calm .i { width: 20px; height: 20px; color: var(--basil); flex: none; }
  .slip.calm > div { display: flex; flex-wrap: wrap; align-items: baseline; gap: 2px 10px; }
  .slip.calm b { font-size: 14.5px; font-weight: 600; }
  .slip.calm span { color: var(--ink-3); font-size: 13.5px; }
  .soon { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; color: var(--ink-3); font-size: 13px; }

  /* Now: one strip of live numbers */
  /* cells draw their own right/bottom line, the box clips the outer ones: tidy at any width and any wrap */
  .strip, .daystrip { display: flex; flex-wrap: wrap; overflow: hidden;
           background: var(--surface); border: 1px solid var(--line); border-radius: 10px; }
  .strip > div, .daystrip > div { flex: 1 1 var(--min, 150px); padding: 13px 16px; min-width: 0; box-shadow: 1px 0 0 var(--line), 0 1px 0 var(--line); }
  .strip .v { font-size: 27px; line-height: 1; }
  .strip .v small { font-size: 15px; color: var(--ink-3); font-weight: 500; }
  .strip .l { color: var(--ink-2); font-size: 13px; margin-top: 5px; display: flex; align-items: center; gap: 7px; font-weight: 500; }
  .strip .l i { width: 9px; height: 9px; border-radius: 3px; background: var(--c, var(--ink-3)); }
  .strip.stale .v { color: var(--ink-3); }
  .daystrip { --min: 220px; background: var(--surface-2); }
  .daystrip > div { padding: 11px 16px; display: flex; flex-wrap: wrap; align-items: baseline; gap: 2px 10px; }
  .daystrip .v { font-size: 20px; line-height: 1.1; }
  .daystrip .l { color: var(--ink-2); font-size: 13px; font-weight: 500; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .daystrip .hint { flex-basis: 100%; margin-top: 2px; }
  @media (max-width: 560px) { .strip { --min: 40%; } .strip > div { padding: 11px 13px; } .strip .v { font-size: 24px; } }

  .floor { display: grid; gap: 18px; grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr); align-items: stretch; }
  .floor > .panel { display: flex; flex-direction: column; min-height: 0; }
  .floor > .panel .panelhead { align-items: center; gap: 6px 10px; }
  .floor > .panel.floor-side .legend { gap: 4px 10px; font-size: 12px; }
  /* right panel = exactly as tall as the camera panel (no empty black area); its content scrolls up/down when many tables */
  @media (min-width: 1081px) { .floor > .panel.floor-side { contain: size; } }
  .sidebody { flex: 1 1 0; min-height: 0; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; padding-right: 2px; }
  .planwrap { flex: none; border-radius: 8px; }
  /* real floor plan: every table exactly where and as big as its box in the camera picture; aspect = the cropped picture */
  .plan { position: relative; width: 100%; aspect-ratio: var(--ar, 16 / 9); min-height: 115px; background: var(--surface-2); border-radius: 8px; overflow: hidden;
          background-image: linear-gradient(var(--grid) 1px, transparent 1px), linear-gradient(90deg, var(--grid) 1px, transparent 1px);
          background-size: 20px 20px; }
  .plan .empty { position: absolute; inset: 0; display: grid; place-items: center; text-align: center; padding: 16px; color: var(--ink-3); }
  .tbl { position: absolute; container-type: size; overflow: visible; border-radius: 7px; border: 1.5px solid var(--c);
         background: color-mix(in srgb, var(--cs) 85%, transparent); display: grid; place-items: center; align-content: center; gap: 3px;
         transition: background-color .3s, border-color .3s, box-shadow .2s; }
  .tbl.s-kosong { border-style: dashed; background: color-mix(in srgb, var(--cs) 35%, transparent); }
  .tbl:hover { z-index: 5; box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 30%, transparent); }
  .tbl .no { position: absolute; top: 3px; left: 3px; padding: 0 5px; border-radius: 4px; background: var(--surface); border: 1px solid var(--c);
             font-size: 11px; font-weight: 700; line-height: 16px; color: var(--ink); }
  .tbl .dots { display: flex; flex-wrap: wrap; justify-content: center; gap: 3px; max-width: 90%; }
  .tbl .dots i { width: 8px; height: 8px; border-radius: 50%; background: var(--c); box-shadow: 0 0 0 2px var(--surface); }
  .tbl .cnt { font-size: 12px; font-weight: 600; color: var(--ink); white-space: nowrap; }
  /* small (far) table: the count moves to a bubble on its corner, so "2" is still readable */
  .tbl .badge { position: absolute; top: -7px; right: -7px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px;
                background: var(--blue); color: #fff; font-size: 11px; font-weight: 700; line-height: 18px; text-align: center;
                box-shadow: 0 0 0 2px var(--surface-2); }
  @container (min-width: 71px) and (min-height: 47px) { .tbl .badge { display: none; } }
  @container (max-width: 70px) or (max-height: 46px) { .tbl .cnt { display: none; } }
  @container (max-width: 34px) or (max-height: 28px) { .tbl .dots { display: none; } .tbl .no { top: 50%; left: 50%; transform: translate(-50%, -50%); } }
  .plan.stale .tbl { opacity: .45; filter: grayscale(.7); }
  .tgrid { flex: none; display: grid; gap: 6px 8px; grid-template-columns: repeat(2, minmax(0, 1fr)); grid-auto-flow: column; }
  .tcard { border-left: 3px solid var(--c); background: var(--cs); border-radius: 6px; padding: 6px 9px; min-width: 0;
           display: flex; align-items: baseline; gap: 6px; font-size: 12.5px; transition: background-color .3s; }
  .tcard b { font-weight: 600; white-space: nowrap; }
  .tcard span { color: var(--ink-2); font-size: 12px; margin-left: auto; text-align: right; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .tgrid.stale .tcard { opacity: .45; filter: grayscale(.7); }
  .strip .hint, .daystrip .hint { color: var(--ink-3); font-size: 12px; margin-top: 4px; line-height: 1.35; }
  @media (max-width: 1080px) {
    .floor { grid-template-columns: 1fr; }
    .sidebody { flex: none; overflow: visible; }
    .planwrap { flex: none; min-height: 0; }
    .plan { height: auto; aspect-ratio: 16 / 10; min-height: 190px; }
  }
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
  .legend .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--blue); }
  .sw { width: 10px; height: 10px; border-radius: 3px; border: 1.5px solid var(--c); background: var(--cs); flex: none; }
  .s-kosong { --c: var(--basil); --cs: var(--basil-soft); }
  .s-menunggu_makanan { --c: var(--saffron); --cs: var(--saffron-soft); }
  .s-terlambat { --c: var(--chili); --cs: var(--chili-soft); }
  .s-terisi { --c: var(--blue); --cs: var(--blue-soft); }
  .s-penuh { --c: var(--chili); --cs: var(--chili-soft); }
  .banner.full { background: var(--chili-soft); border-color: color-mix(in srgb, var(--chili) 30%, transparent); }
  .banner.full .i { color: var(--chili); }
  .strip .warn .v { color: var(--chili); }
  
  .privacy { color: var(--ink-3); font-size: 13px; display: flex; gap: 8px; align-items: center; }
  .privacy .i { width: 16px; height: 16px; }

  /* Per-CCTV tabs: settings form and the features without a Beranda section */
  .campanel { display: grid; gap: 16px; }
  .floor.solo { grid-template-columns: minmax(0, 1fr); max-width: 980px; }
  .camform { display: grid; gap: 16px; }
  .camform .locpick { max-width: 320px; }
  .camrow { display: flex; flex-wrap: wrap; gap: 12px 20px; align-items: end; }
  .camrow label:first-child { flex: 1 1 260px; max-width: 360px; }
  .recal-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
  .te-dialog { border: 1px solid var(--line-strong); border-radius: 12px; background: var(--surface); color: var(--ink);
               padding: 18px; width: min(920px, 94vw); max-height: 92vh; overflow: auto; }
  .te-dialog::backdrop { background: rgba(0,0,0,.65); }
  .te-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 12px; }
  .te-head p { color: var(--ink-3); font-size: 13px; margin-top: 2px; }
  .te-stage { position: relative; width: 100%; aspect-ratio: 16 / 9; background: #111413; border: 1px solid var(--line);
              border-radius: 8px; overflow: hidden; user-select: none; touch-action: none; cursor: crosshair; }
  .te-stage img { width: 100%; height: 100%; object-fit: fill; display: block; pointer-events: none; }
  .te-box { position: absolute; border: 2px solid var(--basil); background: color-mix(in srgb, var(--basil) 20%, transparent);
            border-radius: 4px; pointer-events: none; }
  .te-box span { position: absolute; left: 2px; top: 2px; font-size: 11px; font-weight: 600; padding: 1px 5px;
                 border-radius: 3px; background: var(--surface); color: var(--ink); }
  .te-del { position: absolute; right: -8px; top: -8px; width: 20px; height: 20px; border-radius: 50%; border: 1px solid var(--line-strong);
            background: var(--chili); color: #fff; font: 700 12px/1 sans-serif; cursor: pointer; pointer-events: auto;
            display: grid; place-items: center; }
  .te-draft { position: absolute; border: 2px dashed var(--saffron); background: color-mix(in srgb, var(--saffron) 18%, transparent); pointer-events: none; }
  .te-foot { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-top: 12px; }
  .cleanrow { display: grid; gap: 10px; grid-template-columns: minmax(0, 2fr) repeat(3, minmax(0, 1fr)); padding: 4px 0; }
  @media (max-width: 640px) { .cleanrow { grid-template-columns: 1fr 1fr; } }
  .camform fieldset { border: 1px solid var(--line); border-radius: 8px; padding: 12px 16px 14px; display: grid; gap: 4px; }
  .camform legend { font-weight: 600; font-size: 13.5px; padding: 0 6px; color: var(--ink-2); }
  .check { display: flex; align-items: center; gap: 10px; font-size: 14.5px; font-weight: 400; color: var(--ink); padding: 7px 0; cursor: pointer; }
  .check .tag { margin-left: auto; }
  .check.is-ongoing { color: var(--ink-3); cursor: default; }
  .planbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px 12px; margin-bottom: 10px; }
  .recal { margin: 0; }
  .settings > summary { cursor: pointer; font-weight: 600; list-style: none; display: flex; align-items: center; gap: 8px; }
  .settings > summary::-webkit-details-marker { display: none; }
  .settings > summary::after { content: "▾"; color: var(--ink-3); }
  .settings[open] > summary { margin-bottom: 16px; }
</style>
@endpush
@section('content')
@php
  // ongoing (config rcis.features ready=false): food status and the waiter count wait until they are reliable
  $food = config('rcis.features.ruang_makan.R6.ready', true);
  $staff = config('rcis.features.ruang_makan.R19.ready', true);
@endphp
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
    // numbers in the "now" strip per ticked feature
    $cols = array_sum(array_intersect_key(['R2' => $staff ? 2 : 1, 'R4' => 2, 'R6' => 1, 'D1' => 1, 'D2' => 1, 'P2' => 1, 'P8' => 3], array_flip($f)));
    $plan = in_array('R4', $f, true);
    // 'uji coba' features (config rcis.features trial): shown, but numbers are not proven yet
    $uji = fn (string $code) => in_array($code, $trial, true) ? ' <span class="tag trial">uji coba</span>' : '';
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
        <h2>Pemberitahuan meja &amp; makanan</h2>
        <p>Menunggu makanan (kuning/merah ≥ <span data-live="late_min">20</span> mnt) dan meja yang sudah dapat makanan (biru).</p>
      </div>
      <div class="rail" data-live="tasks" aria-live="polite">
        <div class="slip calm">@include('icon', ['n' => 'check'])<div><b>Menunggu data kamera</b><span>Pemberitahuan meja muncul otomatis di sini.</span></div></div>
      </div>
    </section>
    @endif

    @if (in_array('P3', $f, true))
    <div class="banner full" data-live="full_banner" hidden>
      @include('icon', ['n' => 'alert'])
      <div><b>Parkir penuh{!! $uji('P3') !!}</b><span>Semua slot terisi. Peringatan juga dikirim ke Telegram.</span></div>
    </div>
    @endif

    @if (in_array('P7', $f, true))
    <div class="banner full" data-live="night_banner" hidden>
      @include('icon', ['n' => 'alert'])
      <div><b>Kendaraan di luar jam buka</b><span><span data-live="night_count">0</span> kendaraan terlihat saat restoran tutup. Foto buram dikirim ke Telegram.</span></div>
    </div>
    @endif

    @if ($cols)
    <section class="strip" data-live="strip" aria-label="Kondisi sekarang" style="--cols: {{ $cols }}">
      @if (in_array('R2', $f, true))
        @if ($staff)
          <div style="--c: var(--basil)"><div class="v num" data-live="guests_now">-</div><div class="l"><i></i>Tamu di ruangan</div><div class="hint">Tamu terlihat di ruangan saat ini.</div></div>
          <div style="--c: var(--plum, #8b5cf6)"><div class="v num" data-live="staff_now">-</div><div class="l"><i></i>Pelayan di ruangan</div><div class="hint">Pelayan terlihat di ruangan saat ini.</div></div>
        @else
          <div><div class="v num" data-live="people_now">-</div><div class="l">Orang di dalam</div><div class="hint">Tamu &amp; pelayan terlihat saat ini.</div></div>
        @endif
      @endif
      @if (in_array('P8', $f, true))
        <div><div class="v num" data-live="veh_motor">-</div><div class="l">Motor</div></div>
        <div style="--c: var(--blue)"><div class="v num" data-live="veh_mobil">-</div><div class="l"><i></i>Mobil</div></div>
        <div style="--c: var(--saffron)"><div class="v num" data-live="veh_besar">-</div><div class="l"><i></i>Bus / truk</div></div>
      @endif
      @if (in_array('P2', $f, true))<div style="--c: var(--blue)"><div class="v num" data-live="slot_used">-</div><div class="l"><i></i>Slot parkir terisi{!! $uji('P2') !!}</div><div class="hint">Slot terisi / total slot.</div></div>@endif
      @if (in_array('D1', $f, true))<div><div class="v num" data-live="people_now">-</div><div class="l">Pegawai di dapur</div></div>@endif
      @if (in_array('D2', $f, true))<div data-live="empty_cell"><div class="v num" data-live="kitchen_empty">-</div><div class="l">Menit dapur kosong</div></div>@endif
      @if (in_array('R4', $f, true))<div style="--c: var(--blue)"><div class="v num" data-live="tables_occupied">-</div><div class="l"><i></i>Meja terisi</div></div>@endif
      @if (in_array('R6', $f, true))<div style="--c: var(--saffron)"><div class="v num" data-live="tables_waiting_food">-</div><div class="l"><i></i>Menunggu makanan</div><div class="hint">Piring belum ada di meja.</div></div>@endif
      @if (in_array('R4', $f, true))<div style="--c: var(--basil)"><div class="v num" data-live="tables_free">-</div><div class="l"><i></i>Meja kosong</div><div class="hint">Siap untuk tamu baru.</div></div>@endif
    </section>
    @endif

    @if ($loc === 'parkiran' && in_array('P1', $f, true))
    <section class="daystrip" aria-label="Kendaraan hari ini" style="--cols: 2">
      <div><div class="v num" data-today="veh_in">-</div><div class="l">Kendaraan masuk hari ini</div><div class="hint" data-today-mix="in">-</div></div>
      <div><div class="v num" data-today="veh_out">-</div><div class="l">Kendaraan keluar hari ini</div><div class="hint" data-today-mix="out">-</div></div>
    </section>
    @endif

    {{-- today: seated customers (R11) and, once ready, guests at the door (R1). Gender/age only on Laporan (user 2026-11-28) --}}
    @php $today = array_values(array_intersect(['R11', 'R1'], $f)); @endphp
    @if ($loc === 'ruang_makan' && $today)
    <section class="daystrip" aria-label="Pelanggan hari ini" style="--cols: {{ (in_array('R11', $today, true) ? 2 : 0) + (in_array('R1', $today, true) ? 1 : 0) }}">
      @if (in_array('R11', $today, true))
        <div><div class="v num" data-today="customers">-</div><div class="l">Pelanggan duduk hari ini</div><div class="hint">Tamu yang duduk di meja sejak 00:00.</div></div>
        <div><div class="v num" data-today="parties">-</div><div class="l">Meja terlayani hari ini</div><div class="hint">1 = satu kelompok tamu duduk sampai pergi.</div></div>
      @endif
      @if (in_array('R1', $today, true))
        <div><div class="v num" data-today="visitors">-</div><div class="l">Pengunjung hari ini</div><div class="hint" data-today-hint="visitors">Semua yang masuk sejak 00:00, tanpa pelayan.</div></div>
      @endif
    </section>
    @endif

    <section class="floor{{ $plan ? '' : ' solo' }}">
      <div class="panel">
        <div class="panelhead"><h2>Kamera</h2><p>CCTV {{ $c['id'] }}{{ $loc ? ' · '.$locations[$loc] : '' }}</p></div>
        @if ($loc === 'dapur' && $kitchenVideo && ! $c['engine'])  {{-- sample only without any engine: never one clip then another --}}
          <video class="video" data-kitchen src="{{ route('kitchen-video') }}" muted loop playsinline preload="none" aria-label="Contoh rekaman dapur"></video>
          <div class="kitchen-note">
            <p><span class="tag">Contoh</span> Rekaman CCTV counter dan dapur sebuah kafe, belum dianalisis. Kamera dapur restoran ini belum dipasang.</p>
          </div>
        @else
          <div data-live="video" class="novideo">{{ $c['engine'] ? 'Menunggu mesin analitik…' : 'Video belum diatur: isi RCIS_ENGINE_URL di pengaturan dashboard.' }}</div>
        @endif
      </div>

      @if (in_array('R4', $f, true))
      <div class="panel floor-side">
        <div class="panelhead">
          <h2>Denah meja</h2>
          @can('admin')
          {{-- tables moved or pushed together: the engine finds them again within seconds instead of the 5-minute refresh --}}
          <div class="recal-actions">
            <button type="button" class="btn ghost small" data-open-te="{{ $c['id'] }}">Atur kotak meja</button>
            <form method="post" action="{{ route('cameras.recalibrate', $c['id']) }}" class="recal">
              @csrf
              <button class="btn ghost small" title="Pakai setelah meja dipindah atau disatukan. Nomor meja yang hanya bergeser sedikit tetap sama.">Kenali ulang meja</button>
            </form>
          </div>
          @endcan
        </div>
        <div class="planbar">
          <div class="legend">
            <span><i class="sw s-kosong"></i>Kosong</span>
            @if ($food)
            <span><i class="sw s-menunggu_makanan"></i>Menunggu</span>
            <span><i class="sw s-terlambat"></i>Terlambat</span>
            <span><i class="sw s-terisi"></i>Makan</span>
            @else
            <span><i class="sw s-terisi"></i>Terisi</span>
            @endif
            <span><i class="dot"></i>1 orang duduk</span>
          </div>
        </div>
        <div class="sidebody">
          <div class="planwrap"><div class="plan" data-live="plan"><div class="empty">Menunggu data meja…</div></div></div>
          <div class="tgrid" data-live="tlist"></div>
        </div>
      </div>
      @endif

    </section>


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
const KITCHEN_EMPTY = @json((float) config('rcis.kitchen_empty_minutes'));

// kosong / menunggu_makanan / terisi from the engine; "terlambat" = waiting longer than the Telegram limit.
// R6 still ongoing (food not reliable yet): a table is only kosong or terisi.
const FOOD = @json($food);
const statusOf = t => !FOOD ? (t.status === 'kosong' ? 'kosong' : 'terisi')
  : t.status === 'menunggu_makanan' && mins(t.seated_seconds) >= LATE ? 'terlambat' : t.status;
const LABEL = {kosong: 'Kosong', menunggu_makanan: 'Menunggu makanan', terlambat: 'Terlambat', terisi: FOOD ? 'Sedang makan' : 'Terisi'};
const SHORT = {kosong: 'Kosong', menunggu_makanan: 'Menunggu', terlambat: 'Terlambat', terisi: FOOD ? 'Makan' : 'Terisi'};

function renderTasks(p, tables, on) {
  const box = part(p, 'tasks');
  if (!box) return;  // R6 not ticked for this CCTV
  const waiting = tables.filter(t => t.status === 'menunggu_makanan').sort((a, b) => b.seated_seconds - a.seated_seconds);
  const served = tables.filter(t => t.status === 'terisi' && t.food_wait_seconds != null).sort((a, b) => (a.seated_seconds || 0) - (b.seated_seconds || 0));
  if (!on || (!waiting.length && !served.length)) {
    box.dataset.seen = '';
    box.innerHTML = `<div class="slip calm"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
      <div><b>${on ? 'Semua meja aman' : 'Belum ada data kamera'}</b><span>${on ? 'Belum ada meja yang menunggu atau baru mendapat makanan.' : 'Pemberitahuan muncul otomatis saat kamera aktif.'}</span></div></div>`;
    return;
  }
  const seen = new Set((box.dataset.seen || '').split('|'));
  box.dataset.seen = [...waiting, ...served].map(t => t.name).join('|');
  const waitCards = waiting.map(t => {
    const late = statusOf(t) === 'terlambat', fresh = !seen.has(String(t.name));
    const since = new Date(Date.now() - t.seated_seconds * 1000).toTimeString().slice(0, 5);
    return `<article class="slip${late ? ' late' : ''}${fresh ? ' new' : ''}">
      <div class="top"><span class="who">${tableName(t.name)}</span><b>${mins(t.seated_seconds)} mnt</b></div>
      <div class="what">${late ? 'Makanan terlambat' : 'Menunggu makanan'}</div>
      <div class="time">duduk ${since}${t.guests ? ` · ${esc(t.guests)} tamu` : ''}</div></article>`;
  });
  const servedCards = served.map(t => {
    const waitM = Math.max(1, mins(t.food_wait_seconds)), fresh = !seen.has(String(t.name));
    return `<article class="slip served${fresh ? ' new' : ''}">
      <div class="top"><span class="who">${tableName(t.name)}</span><b>${waitM} mnt</b></div>
      <div class="what">Sudah dapat makanan</div>
      <div class="time">tiba setelah ${waitM} mnt${t.guests ? ` · ${esc(t.guests)} tamu` : ''}</div></article>`;
  });
  box.innerHTML = [...waitCards, ...servedCards].join('');
}

function renderPlan(p, tables, on) {  // floor plan (where the tables are) + status list, 1–4 left / 5–8 right
  const plan = part(p, 'plan'), list = part(p, 'tlist');
  if (!plan) return;  // R4 not ticked for this CCTV
  plan.classList.toggle('stale', !on); list.classList.toggle('stale', !on);
  tables = [...tables].sort((a, b) => String(a.name).localeCompare(String(b.name), 'id', {numeric: true}));
  if (!on || !tables.length) {
    plan.innerHTML = `<div class="empty">${on ? 'Belum ada meja yang dikenali. Meja muncul otomatis setelah kamera melihatnya beberapa saat.' : 'Denah muncul saat kamera aktif.'}</div>`;
    list.innerHTML = '';
    return;
  }
  // crop to the tables with a little room; tables keep their real place and size from the camera picture (user 2026-11-28)
  const bx = tables.map(t => t.box.map(v => Math.min(1, Math.max(0, v))));
  const pad = 0.03, X1 = Math.max(0, Math.min(...bx.map(b => b[0])) - pad), Y1 = Math.max(0, Math.min(...bx.map(b => b[1])) - pad);
  const X2 = Math.min(1, Math.max(...bx.map(b => b[2])) + pad), Y2 = Math.min(1, Math.max(...bx.map(b => b[3])) + pad);
  plan.style.setProperty('--ar', `${((X2 - X1) * 16).toFixed(3)} / ${((Y2 - Y1) * 9).toFixed(3)}`);  // 16:9 camera
  const order = tables.map((t, k) => k).sort((i, j) => {  // big (near) tables first, small far ones on top of them
    const area = k => (bx[k][2] - bx[k][0]) * (bx[k][3] - bx[k][1]);
    return area(j) - area(i);
  });
  plan.innerHTML = order.map(k => {
    const t = tables[k], [a, b, c, d] = bx[k], st = statusOf(t);
    const n = t.status === 'kosong' ? 0 : +t.guests || 0;  // people seated at this table right now
    const L = (a - X1) / (X2 - X1) * 100, T = (b - Y1) / (Y2 - Y1) * 100, W = (c - a) / (X2 - X1) * 100, H = (d - b) / (Y2 - Y1) * 100;
    const dots = n ? `<span class="dots">${'<i></i>'.repeat(Math.min(n, 8))}</span><span class="cnt">${n} org</span><span class="badge">${n}</span>` : '';
    return `<div class="tbl s-${st}" style="left:${L}%;top:${T}%;width:${W}%;height:${H}%" title="${tableName(t.name)}: ${LABEL[st]}${n ? `, ${n} orang duduk` : ''}">`
      + `<span class="no">${esc(String(t.name).replace(/^meja_/, ''))}</span>${dots}</div>`;
  }).join('');
  list.style.gridTemplateRows = `repeat(${Math.ceil(tables.length / 2)}, auto)`;
  list.innerHTML = tables.map(t => {
    const st = statusOf(t);
    const full = t.status === 'kosong' ? 'Kosong' : FOOD && t.food_wait_seconds != null ? `${LABEL[st]} · makanan ${Math.max(1, mins(t.food_wait_seconds))} mnt`
      : `${LABEL[st]} · ${fmtSeat(t.seated_seconds)}`;
    const who = t.status !== 'kosong' && +t.guests ? `${+t.guests} org · ` : '';
    const brief = t.status === 'kosong' ? 'Kosong' : FOOD && t.food_wait_seconds != null ? `${SHORT[st]} · ${Math.max(1, mins(t.food_wait_seconds))} mnt`
      : `${SHORT[st]} · ${who}${fmtSeat(t.seated_seconds)}`;
    return `<div class="tcard s-${st}" title="${tableName(t.name)}: ${esc(full)}"><b>${tableName(t.name)}</b><span>${esc(brief)}</span></div>`;
  }).join('');
}

async function loadToday() {  // "Hari ini" strip: same numbers as Laporan > Hari ini, per CCTV
  for (const p of document.querySelectorAll('[data-campanel]')) {
    if (!p.querySelector('[data-today]')) continue;
    try {
      const r = await fetch(`${@json(route('stats'))}?range=today&cam=${p.dataset.campanel}`, {cache: 'no-store', headers: {Accept: 'application/json'}});
      if (!r.ok) continue;
      const s = await r.json(), pk = s.parking || {};
      const sum = o => Object.values(o || {}).reduce((x, y) => x + y, 0);
      const mix = o => Object.entries(o || {}).map(([k, v]) => `${v} ${k}`).join(' · ') || 'belum ada';
      const all = sel => p.querySelectorAll(sel);
      all('[data-today="veh_in"]').forEach(el => tween(el, sum(pk.in)));
      all('[data-today="veh_out"]').forEach(el => tween(el, sum(pk.out)));
      all('[data-today-mix="in"]').forEach(el => el.textContent = mix(pk.in));
      all('[data-today-mix="out"]').forEach(el => el.textContent = mix(pk.out));
      const put = (k, v) => all(`[data-today="${k}"]`).forEach(el => tween(el, v ?? 0));
      put('visitors', s.visitors); put('customers', s.customers); put('parties', s.parties);
      // no door line yet: counted from people's tracks after they leave, so an estimate (an ID switch can count twice)
      all('[data-today-hint="visitors"]').forEach(el => el.textContent = s.visitors_source === 'pintu'
        ? 'Lewat garis pintu sejak 00:00, tanpa pelayan.'
        : 'Perkiraan sejak 00:00 (garis pintu belum digambar).');
    } catch (e) { /* keep the last numbers */ }
  }
}
loadToday(); setInterval(loadToday, 60000);

// uji.sh demo: only the CCTV on screen runs, the others are paused (fanless Mac). Real cameras: no-op.
function demoWatch(n) {
  if (!@json((bool) config('rcis.demo'))) return;
  fetch(@json(route('demo.active')), {method: 'POST', headers: {'Content-Type': 'application/json', Accept: 'application/json',
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}, body: JSON.stringify({cam: n})}).catch(() => {});
}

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
    setText(p, 'staff_now', on ? ((l.counts || {}).staff_now ?? 0) : '-');
    setText(p, 'guests_now', on ? (l.guests_now ?? (l.counts || {}).guests_now ?? Math.max(0, (l.people_now ?? 0) - ((l.counts || {}).staff_now ?? 0))) : '-');
    const occ = part(p, 'tables_occupied');
    if (occ) occ.innerHTML = !on ? '-' : total ? `${l.tables_occupied ?? 0}<small>/${total}</small>` : (l.tables_occupied ?? 0);
    const veh = l.counts || {};  // kitchen / parking CCTV numbers (counts_json)
    setText(p, 'veh_motor', on ? (veh.motor ?? 0) : '-');
    setText(p, 'veh_mobil', on ? (veh.mobil ?? 0) : '-');
    setText(p, 'veh_besar', on ? (veh.bus ?? 0) + (veh.truk ?? 0) : '-');
    setText(p, 'tables_waiting_food', on ? (l.tables_waiting_food ?? 0) : '-');
    setText(p, 'kitchen_empty', on ? mins(veh.empty_seconds) : '-');
    part(p, 'empty_cell')?.classList.toggle('warn', on && mins(veh.empty_seconds) >= KITCHEN_EMPTY);
    const banner = part(p, 'full_banner');
    if (banner) banner.hidden = !(on && veh.full);
    const night = part(p, 'night_banner');  // P7: the engine sets after_hours only while the restaurant is closed
    if (night) night.hidden = !(on && veh.after_hours > 0);
    setText(p, 'night_count', veh.after_hours ?? 0);
    const slot = part(p, 'slot_used');
    if (slot) slot.innerHTML = !on ? '-' : veh.slot_total ? `${veh.slot_used ?? 0}<small>/${veh.slot_total}</small>` : (veh.slot_used ?? 0);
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
  demoWatch(n);
  loadLive();
}
document.querySelectorAll('[data-cam]').forEach(b => b.addEventListener('click', () => showCam(Number(b.dataset.cam))));
demoWatch(active);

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
@can('admin')
<dialog id="te_dialog" class="te-dialog">
  <div class="te-head">
    <div><h2 id="te_title">Atur kotak meja</h2><p>Klik dan tarik di gambar untuk menambah kotak meja, atau klik × untuk menghapus.</p></div>
    <button type="button" class="btn ghost small" id="te_snap">Ambil foto baru</button>
  </div>
  <div class="te-stage" id="te_stage">
    <img id="te_img" alt="Foto kamera untuk patokan meja">
    <div id="te_boxes"></div>
    <div id="te_draft" class="te-draft" hidden></div>
  </div>
  <div class="te-foot">
    <span class="note" id="te_msg">Tarik di gambar untuk menggambar meja.</span>
    <div class="recal-actions">
      <button type="button" class="btn ghost small" id="te_clear">Hapus semua</button>
      <button type="button" class="btn ghost small" id="te_close">Batal</button>
      <button type="button" class="btn small" id="te_save">Simpan patokan meja</button>
    </div>
  </div>
</dialog>
<script>
(() => {
  const dlg = document.getElementById('te_dialog'), stage = document.getElementById('te_stage');
  const img = document.getElementById('te_img'), boxWrap = document.getElementById('te_boxes');
  const draft = document.getElementById('te_draft'), msg = document.getElementById('te_msg');
  if (!dlg || !stage) return;
  let cam = 1, boxes = [], drag = null;

  const snapUrl = n => {
    const p = document.querySelector(`[data-campanel="${n}"]`), base = engineBase(p?.dataset.engine);
    return base ? `${base}/snapshot.jpg?${ENGINE_Q ? ENGINE_Q + '&' : ''}t=${Date.now()}` : '';
  };
  const renderBoxes = () => {
    boxWrap.innerHTML = boxes.map((b, i) => `
      <div class="te-box" style="left:${b.x1*100}%;top:${b.y1*100}%;width:${(b.x2-b.x1)*100}%;height:${(b.y2-b.y1)*100}%">
        <span>${esc(b.name)}</span>
        <button type="button" class="te-del" data-del="${i}" aria-label="Hapus ${esc(b.name)}">×</button>
      </div>`).join('');
    boxWrap.querySelectorAll('[data-del]').forEach(el => el.addEventListener('click', ev => {
      ev.stopPropagation(); boxes.splice(Number(el.dataset.del), 1); renderBoxes();
    }));
  };
  const loadSnap = n => {
    const u = snapUrl(n);
    if (!u) { img.removeAttribute('src'); msg.textContent = 'Video mesin belum aktif; Anda tetap bisa menggambar kotak meja.'; return; }
    msg.textContent = 'Mengambil foto kamera…';
    img.onload = () => { msg.textContent = `${boxes.length} kotak meja siap. Tarik di gambar untuk menambah.`; };
    img.onerror = () => { img.removeAttribute('src'); msg.textContent = 'Foto belum tersedia (mesin CCTV belum aktif).'; };
    img.src = u;
  };
  document.querySelectorAll('[data-open-te]').forEach(btn => btn.addEventListener('click', () => {
    cam = Number(btn.dataset.openTe);
    document.getElementById('te_title').textContent = `Atur kotak meja · CCTV ${cam}`;
    const p = document.querySelector(`[data-campanel="${cam}"]`), cards = p ? [...p.querySelectorAll('.plan .t')] : [];
    boxes = cards.map((el, i) => {
      const s = el.style, x1 = parseFloat(s.left) / 100, y1 = parseFloat(s.top) / 100;
      const x2 = x1 + parseFloat(s.width) / 100, y2 = y1 + parseFloat(s.height) / 100;
      return {name: `meja_${i + 1}`, x1, y1, x2, y2};
    }).filter(b => Number.isFinite(b.x1) && b.x2 > b.x1 && b.y2 > b.y1);
    renderBoxes(); loadSnap(cam); dlg.showModal();
  }));
  const relPos = ev => {
    const r = stage.getBoundingClientRect();
    return {x: Math.min(1, Math.max(0, (ev.clientX - r.left) / r.width)), y: Math.min(1, Math.max(0, (ev.clientY - r.top) / r.height))};
  };
  stage.addEventListener('pointerdown', ev => {
    if (ev.target.closest('[data-del]')) return;
    drag = relPos(ev); stage.setPointerCapture(ev.pointerId);
    draft.hidden = false; draft.style.left = `${drag.x*100}%`; draft.style.top = `${drag.y*100}%`;
    draft.style.width = '0%'; draft.style.height = '0%';
  });
  stage.addEventListener('pointermove', ev => {
    if (!drag) return;
    const p = relPos(ev), x1 = Math.min(drag.x, p.x), y1 = Math.min(drag.y, p.y);
    draft.style.left = `${x1*100}%`; draft.style.top = `${y1*100}%`;
    draft.style.width = `${Math.abs(p.x - drag.x)*100}%`; draft.style.height = `${Math.abs(p.y - drag.y)*100}%`;
  });
  stage.addEventListener('pointerup', ev => {
    if (!drag) return;
    const p = relPos(ev), x1 = Math.min(drag.x, p.x), y1 = Math.min(drag.y, p.y);
    const x2 = Math.max(drag.x, p.x), y2 = Math.max(drag.y, p.y);
    drag = null; draft.hidden = true;
    if (x2 - x1 >= 0.02 && y2 - y1 >= 0.02) {
      boxes.push({name: `meja_${boxes.length + 1}`, x1, y1, x2, y2});
      renderBoxes();
    }
  });
  document.getElementById('te_snap').addEventListener('click', () => loadSnap(cam));
  document.getElementById('te_clear').addEventListener('click', () => { boxes = []; renderBoxes(); });
  document.getElementById('te_close').addEventListener('click', () => dlg.close());
  document.getElementById('te_save').addEventListener('click', async () => {
    msg.textContent = 'Menyimpan…';
    const res = await fetch(`/cctv/${cam}/meja`, {
      method: 'POST',
      headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
      body: JSON.stringify({tables: boxes}),
    });
    if (!res.ok) { msg.textContent = 'Gagal menyimpan kotak meja.'; return; }
    dlg.close(); loadLive();
  });
})();
</script>
@endcan
@endpush
