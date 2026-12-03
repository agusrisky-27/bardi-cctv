@extends('layout')
@section('title', 'Laporan · RCIS')
@push('head')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
  .tools { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
  .actions { display: flex; gap: 8px; flex-wrap: nowrap; }  /* Excel + PDF stay together, top right */
  .filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-top: -6px; }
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

  .two { display: grid; gap: 20px; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); align-items: stretch; }
  .two.swap { grid-template-columns: minmax(0, 2fr) minmax(0, 3fr); }
  .two > .panel { display: flex; flex-direction: column; }
  .two > .panel .donut-wrap { margin: auto 0; }
  .two > .panel .foodbox { flex: 1; }
  @media (max-width: 1000px) { .two, .two.swap { grid-template-columns: 1fr; } }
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
  .foodbox { display: grid; gap: 10px; grid-template-columns: repeat(auto-fit, minmax(108px, 1fr)); }
  .foodbox > div { background: var(--surface-2); border-radius: 8px; padding: 12px 14px; display: grid; gap: 4px; align-content: center; }
  .tag-unknown { gap: 5px; font-variant-numeric: tabular-nums; }
  .tag-unknown b { color: var(--ink); font-weight: 600; }
  .foodbox b { font-size: 22px; font-weight: 600; line-height: 1.1; font-variant-numeric: tabular-nums; display: flex; align-items: baseline; gap: 6px; }
  .foodbox span { font-size: 13px; color: var(--ink-3); }
  .gbar { height: 5px; border-radius: 3px; background: var(--line); overflow: hidden; margin-top: 4px; }
  .gbar i { display: block; height: 100%; background: var(--c, var(--basil)); border-radius: 3px; transition: width .7s var(--ease); }
  .mini { display: flex; flex-wrap: wrap; gap: 8px 24px; margin-bottom: 12px; color: var(--ink-2); font-size: 14px; }
  .mini b { font-size: 20px; font-weight: 600; line-height: 1; font-variant-numeric: tabular-nums; color: var(--ink); margin-right: 5px; }
  /* "Yang perlu diketahui": one card per finding = what (small), the value (big), why (sentence) */
  .insights { display: grid; gap: 10px; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin: 0; padding: 0; list-style: none; }
  .insights li { display: grid; gap: 4px; align-content: start; padding: 12px 14px; background: var(--surface-2); border-radius: 8px;
                 border-left: 3px solid var(--c, var(--basil)); font-size: 13px; line-height: 1.45; color: var(--ink-2); }
  .insights .ih { font-size: 12px; font-weight: 600; color: var(--c, var(--basil)); }
  .insights .iv { font-size: 22px; font-weight: 600; line-height: 1.15; color: var(--ink); font-variant-numeric: tabular-nums; }
  .insights b { font-weight: 600; color: var(--ink); font-variant-numeric: tabular-nums; }
  .insights button { all: unset; cursor: pointer; justify-self: start; margin-top: 4px; color: var(--c, var(--basil)); font-weight: 600; font-size: 12.5px; }
  .insights button:hover { text-decoration: underline; }
  .insights button:focus-visible { outline: 2px solid var(--c, var(--basil)); outline-offset: 2px; border-radius: 3px; }
  .insights .k-peak { --c: var(--saffron); } .insights .k-trend { --c: var(--blue); } .insights .k-table { --c: var(--ink-3); }
  .insights .k-note { grid-column: 1 / -1; --c: var(--saffron); background: var(--saffron-soft); }
  .donut-wrap { position: relative; height: 210px; }
  .donut-wrap.is-empty canvas, .donut-wrap.is-empty .donut-center { visibility: hidden; }
  .donut-wrap.is-empty::after { content: attr(data-empty); position: absolute; inset: 0; display: grid; place-items: center;
                                 text-align: center; padding: 16px; color: var(--ink-3); background: var(--surface-2); border-radius: 8px; }
  .donut-center { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; pointer-events: none; }
  .donut-center b { font-size: 24px; line-height: 1.05; font-variant-numeric: tabular-nums; color: var(--ink); }
  .donut-center span { font-size: 12px; color: var(--ink-3); margin-top: 2px; }
  .donut-leg { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px 16px; margin-top: 10px; font-size: 12.5px; color: var(--ink-2); }
  .donut-leg span { display: inline-flex; align-items: center; gap: 6px; font-variant-numeric: tabular-nums; }
  .donut-leg i { width: 9px; height: 9px; border-radius: 3px; background: var(--c); flex: none; }
  .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
  #c_seated { cursor: pointer; }
  #hour_log td.n, .panel th.n { text-align: right; font-variant-numeric: tabular-nums; }
  #hour_log tr.quiet td { color: var(--ink-3); }
  #hour_sessions:not(:empty) { margin-top: 14px; }
  .foodbox small { font-size: 13px; color: var(--ink-3); font-weight: 400; margin-left: 4px; }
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
    <div class="actions">
      <a class="btn" id="export_link" href="{{ route('export', ['range' => $range, 'cam' => $cam]) }}" title="File CSV, terbuka di Excel">@include('icon', ['n' => 'download']) Unduh Excel</a>
      @if ($active === 'ruang_makan')
      <a class="btn" id="pdf_link" href="{{ route('report.pdf', ['range' => $range, 'cam' => $cam]) }}" target="_blank" rel="noopener" title="Laporan rapi berbentuk tabel; dialog cetak terbuka, pilih Simpan sebagai PDF">@include('icon', ['n' => 'report']) Simpan PDF</a>
      @endif
    </div>
  </div>
  <div class="filters">
      @if (count($tabs) > 1)
      <div class="seg" role="group" aria-label="CCTV">
        @foreach ($tabs as $key => $label)
          <button data-cam="{{ $key }}" aria-pressed="{{ $key === $cam ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
      </div>
      @endif
      <div class="seg" role="group" aria-label="Rentang waktu">
        @foreach ($ranges as $key => $label)
          <button data-range="{{ $key }}" aria-pressed="{{ $key === $range ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
      </div>
  </div>

  <p class="alert err" id="error" hidden></p>

  @php($on = fn ($code) => in_array($code, $ticked, true))
  {{-- 'uji coba' features (config rcis.features trial): shown, numbers not proven yet --}}
  @php($uji = fn ($code) => in_array($code, $trial, true) ? ' <span class="tag trial">uji coba</span>' : '')
  @if ($active === 'ruang_makan')
  {{-- Only features judged 80-100% right are shown (ready in config rcis.features). Every number says how it is
       counted (hover) and how it compares with the same period before; the hour chart opens the tables behind it. --}}
  <section class="stats" aria-label="Ringkasan">
    @if ($visitorsOn)<div><div class="v num" id="visitors">-</div><div class="l" id="visitors_label">Pengunjung datang</div><div class="delta" id="d_visitors"></div></div>@endif
    @if ($on('R11'))
    <div><div class="v num" id="customers">-</div><div class="l" title="Orang yang duduk di meja (paling banyak orang duduk bersamaan per rombongan). Orang yang bolak-balik tanpa duduk lagi tidak dihitung dua kali.">Pelanggan duduk</div><div class="delta" id="d_customers"></div></div>
    <div><div class="v num" id="parties">-</div><div class="l" title="Satu kunjungan = satu kali meja diduduki, sendiri, berdua, atau rombongan (3 orang atau lebih).">Kunjungan meja</div><div class="delta" id="d_parties"></div></div>
    <div><div class="v num" id="party">-</div><div class="l" title="Pelanggan duduk dibagi kunjungan meja.">Orang per meja</div><div class="delta" id="d_party"></div></div>
    @endif
    @if ($on('R7'))<div><div class="v num" id="seated">-</div><div class="l" title="Dari duduk sampai meja ditinggal.">Rata-rata lama duduk</div><div class="delta" id="d_seated"></div></div>@endif
    <div><div class="v num" id="table_use">-</div><div class="l" title="Kunjungan meja dibagi jumlah meja yang terpakai pada rentang ini.">Tiap meja dipakai</div></div>
    @if ($on('R6'))<div><div class="v num" id="food_wait">-</div><div class="l" title="Dari tamu duduk sampai makanan tiba di meja.">Rata-rata makanan datang</div><div class="delta" id="d_food_wait"></div></div>
@endif
    @if ($on('R14'))<div><div class="v num" id="cleaned">-</div><div class="l" title="Dari tamu pergi sampai piring sisa diangkat.">Rata-rata meja dibersihkan</div><div class="delta" id="d_cleaned"></div></div>@endif
  </section>

  @if ($on('R11') || $on('R28'))
  <section class="two">
    <div class="panel">
      <div class="panelhead"><div><h2>Yang perlu diketahui</h2><p>Ringkasan otomatis dari data pada periode ini.</p></div></div>
      <ul class="insights" id="insights"><li class="muted">Memuat…</li></ul>
    </div>
    <div class="panel">
      <div class="panelhead">
        <div><h2 id="donut_title">Komposisi tamu</h2><p id="donut_sub">Jumlah tamu per kelompok.</p></div>
        @if ($on('R11') && $on('R28'))
        <div class="seg" role="tablist" aria-label="Pilih grafik bulat">
          <button type="button" role="tab" data-donut="gender" aria-pressed="true">Gender</button>
          <button type="button" role="tab" data-donut="age" aria-pressed="false">Usia</button>
          <button type="button" role="tab" data-donut="groups" aria-pressed="false">Rombongan</button>
        </div>
        @elseif ($on('R28'))
        <div class="seg" role="tablist" aria-label="Pilih grafik bulat">
          <button type="button" role="tab" data-donut="gender" aria-pressed="true">Gender</button>
          <button type="button" role="tab" data-donut="age" aria-pressed="false">Usia</button>
        </div>
        @endif
      </div>
      <div class="donut-wrap" data-empty="Belum ada data pada rentang ini.">
        <canvas id="c_donut" aria-label="Grafik proporsi tamu"></canvas>
        <div class="donut-center"><b id="donut_val">-</b><span id="donut_lbl">-</span></div>
      </div>
      <div class="donut-leg" id="donut_leg"></div>
    </div>
  </section>
  @else
  <section class="panel">
    <div class="panelhead"><div><h2>Yang perlu diketahui</h2><p>Ringkasan otomatis dari data pada periode ini.</p></div></div>
    <ul class="insights" id="insights"><li class="muted">Memuat…</li></ul>
  </section>
  @endif

  @if ($on('R11'))
  <section class="panel">
    <div class="panelhead">
      <div><h2 id="seated_title">Pelanggan duduk per jam</h2><p id="act_hint">Klik batang untuk melihat meja dan jamnya.</p></div>
      <div class="seg" role="tablist" aria-label="Tampilan aktivitas">
        <button type="button" role="tab" data-actview="chart" aria-pressed="true">Grafik</button>
        <button type="button" role="tab" data-actview="log" aria-pressed="false" id="log_title">Log per jam</button>
        @if ($on('R1'))
          <button type="button" role="tab" data-actview="door" aria-pressed="false" id="series_title">Tamu lewat pintu per jam</button>
        @endif
      </div>
    </div>
    <div id="act_chart">
      <div class="chart"><canvas id="c_seated" aria-label="Grafik pelanggan duduk dan kunjungan meja"></canvas></div>
      <div id="hour_sessions"></div>
    </div>
    <div id="act_log" hidden>
      <div class="table-wrap"><table>
        <thead><tr><th id="log_unit">Jam</th><th class="n">Pelanggan duduk</th><th class="n">Kunjungan meja</th>@if ($on('R1'))<th class="n">Masuk</th><th class="n">Keluar</th>@endif</tr></thead>
        <tbody id="hour_log"><tr><td colspan="5" class="muted">Memuat…</td></tr></tbody>
      </table></div>
    </div>
    @if ($on('R1'))
    <div id="act_door" hidden>
      <div class="chart"><canvas id="c_series" aria-label="Grafik tamu masuk dan keluar"></canvas></div>
    </div>
    @endif
  </section>

  @if ($on('R28') || $on('R6'))
  <section class="two swap">
    <div class="panel">
      <div class="panelhead"><div><h2>Datang berapa orang</h2><p>Ukuran rombongan yang duduk di satu meja.</p></div></div>
      <div class="foodbox" id="group_nums"></div>
    </div>
    @if ($on('R28'))
    <div class="panel">
      <div class="panelhead">
        <div><h2>Gender &amp; kelompok usia</h2><p>Perkiraan dari bentuk badan (staf tidak dihitung).</p></div>
        <span class="tag tag-unknown" title="Terlalu kecil atau tertutup di gambar">Tidak terbaca: <b id="n_unknown">-</b></span>
      </div>
      <div class="foodbox" id="demo_box">
        <div><b><span id="n_male">-</span></b><span>Laki-laki</span><div class="gbar" style="--c: var(--blue)"><i id="b_male" style="width:0"></i></div></div>
        <div><b><span id="n_female">-</span></b><span>Perempuan</span><div class="gbar" style="--c: var(--chili)"><i id="b_female" style="width:0"></i></div></div>
        <div><b><span id="n_dewasa">-</span></b><span>Dewasa</span><div class="gbar" style="--c: var(--basil)"><i id="b_dewasa" style="width:0"></i></div></div>
        <div><b><span id="n_anak">-</span></b><span>Anak-anak</span><div class="gbar" style="--c: var(--saffron)"><i id="b_anak" style="width:0"></i></div></div>
      </div>
    </div>
    @elseif ($on('R6'))
    <div class="panel">
      <div class="panelhead"><div><h2>Makanan</h2><p>Kecepatan penyajian dari tamu duduk sampai piring tiba.</p></div></div>
      <div class="foodbox">
        <div title="Meja yang makanannya sudah terlihat di meja"><b id="food_served">-</b><span>Sudah dapat</span></div>
        <div title="Masih menunggu, atau piring tertutup sehingga tidak terlihat kamera"><b id="food_not_seen">-</b><span>Belum terlihat</span></div>
        <div><b id="food_avg">-</b><span>Rata-rata tunggu</span></div>
        <div><b id="food_fast">-</b><span>Tercepat</span></div>
        <div><b id="food_slow">-</b><span>Terlama</span></div>
      </div>
    </div>
    @endif
  </section>
  @if ($on('R28') && $on('R6'))
  <section class="panel">
    <div class="panelhead"><div><h2>Makanan</h2><p>Kecepatan penyajian dari tamu duduk sampai piring tiba.</p></div></div>
    <div class="foodbox">
      <div title="Meja yang makanannya sudah terlihat di meja"><b id="food_served">-</b><span>Sudah dapat</span></div>
      <div title="Masih menunggu, atau piring tertutup sehingga tidak terlihat kamera"><b id="food_not_seen">-</b><span>Belum terlihat</span></div>
      <div><b id="food_avg">-</b><span>Rata-rata tunggu</span></div>
      <div><b id="food_fast">-</b><span>Tercepat</span></div>
      <div><b id="food_slow">-</b><span>Terlama</span></div>
    </div>
  </section>
  @endif
  @else
  <section class="panel">
    <div class="panelhead"><div><h2>Datang berapa orang</h2><p>Ukuran rombongan yang duduk di satu meja.</p></div></div>
    <div class="foodbox" id="group_nums"></div>
  </section>
  @endif
  @else
  @if ($on('R28'))
  <section class="panel">
    <div class="panelhead">
      <div><h2>Gender &amp; kelompok usia</h2><p>Perkiraan dari bentuk badan (staf tidak dihitung).</p></div>
      <span class="tag tag-unknown" title="Terlalu kecil atau tertutup di gambar">Tidak terbaca: <b id="n_unknown">-</b></span>
    </div>
    <div class="foodbox" id="demo_box">
      <div><b><span id="n_male">-</span></b><span>Laki-laki</span><div class="gbar" style="--c: var(--blue)"><i id="b_male" style="width:0"></i></div></div>
      <div><b><span id="n_female">-</span></b><span>Perempuan</span><div class="gbar" style="--c: var(--chili)"><i id="b_female" style="width:0"></i></div></div>
      <div><b><span id="n_dewasa">-</span></b><span>Dewasa</span><div class="gbar" style="--c: var(--basil)"><i id="b_dewasa" style="width:0"></i></div></div>
      <div><b><span id="n_anak">-</span></b><span>Anak-anak</span><div class="gbar" style="--c: var(--saffron)"><i id="b_anak" style="width:0"></i></div></div>
    </div>
  </section>
  @endif

  @if ($on('R1'))
  <section class="panel">
    <div class="panelhead"><div><h2 id="series_title">Tamu lewat pintu per jam</h2></div></div>
    <div class="chart"><canvas id="c_series" aria-label="Grafik tamu masuk dan keluar"></canvas></div>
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
  @endif

  <section class="panel">
    <div class="panelhead"><div><h2>Meja dan riwayatnya</h2><p>Klik meja untuk melihat riwayatnya.</p></div></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Meja</th><th>Dipakai</th><th>Rata-rata lama duduk</th>@if ($on('R6'))<th>Rata-rata makanan datang</th>@endif</tr></thead>
      <tbody id="table_rows"><tr><td colspan="4" class="muted">Memuat…</td></tr></tbody>
    </table></div>
  </section>

  @endif

  @if ($active === 'dapur' && ! array_intersect(['D1', 'D2', 'D3', 'D4', 'D11'], $ticked))
  <div class="empty">Laporan dapur tampil setelah fitur dapur (D1–D4) dicentang di CCTV ini.</div>
  @elseif ($active === 'dapur')
  <section class="stats" aria-label="Ringkasan dapur">
    @if ($on('D1'))
    <div><div class="v num" id="staff_avg">-</div><div class="l">Rata-rata pegawai di dapur</div><div class="hint" id="staff_max">-</div></div>
    @endif
    @if ($on('D11'))
    <div><div class="v num" id="kitchen_peak">-</div><div class="l">Jam dapur paling sibuk</div><div class="hint" id="kitchen_peak_hint">-</div></div>
    @endif
    @if ($on('D2'))
    <div><div class="v num" id="kitchen_empty">-</div><div class="l" title="Menit tanpa satu orang pun terlihat di dapur.">Dapur kosong</div></div>
    @endif
    @if ($on('D4'))
    <div><div class="v num" id="plates">-</div><div class="l">Piring keluar{!! $uji('D4') !!}</div><div class="delta" id="d_plates"></div></div>
    @endif
    @if ($on('D3'))
    <div><div class="v num" id="plate_wait">-</div><div class="l">Rata-rata menunggu diantar{!! $uji('D3') !!}</div></div>
    @endif
  </section>
  @if ($on('D1'))
  <section class="panel">
    <div class="panelhead"><div><h2 id="kitchen_staff_title">Rata-rata pegawai di dapur per jam</h2></div></div>
    <div class="chart"><canvas id="c_kitchen_staff" aria-label="Grafik rata-rata pegawai di dapur"></canvas></div>
  </section>
  @endif
  @if ($on('D4'))
  <section class="panel">
    <div class="panelhead"><div><h2><span id="kitchen_title">Piring keluar dari dapur per jam</span>{!! $uji('D4') !!}</h2></div></div>
    <div class="chart"><canvas id="c_kitchen" aria-label="Grafik piring keluar dari dapur"></canvas></div>
  </section>
  @endif
  @endif

  @if ($active === 'parkiran' && ! in_array('P1', $ticked, true))
  <div class="empty">Laporan parkiran tampil setelah P1 (kendaraan masuk/keluar per jam) dicentang di CCTV parkiran.</div>
  @elseif ($active === 'parkiran')
  <section class="stats" aria-label="Ringkasan parkiran">
    <div><div class="v num" id="veh_in_total">-</div><div class="l">Kendaraan masuk</div><div class="delta" id="d_vehicles"></div></div>
    <div><div class="v num" id="veh_out_total">-</div><div class="l">Kendaraan keluar</div></div>
    <div><div class="v num" id="veh_types_count">-</div><div class="l">Rincian jenis</div><div class="hint" id="parking_types">-</div></div>
    @if ($on('P9'))<div><div class="v num" id="parking_peak">-</div><div class="l">Jam parkir paling ramai</div><div class="hint" id="parking_peak_hint">-</div></div>@endif
    @if ($on('P7'))<div><div class="v num" id="parking_night">-</div><div class="l">Kendaraan di luar jam buka (kali)</div></div>@endif
    @if ($on('P3'))<div><div class="v num" id="parking_full">-</div><div class="l">Parkir penuh (kali){!! $uji('P3') !!}</div></div>@endif
  </section>
  <section class="panel">
    <div class="panelhead"><div><h2 id="parking_title">Kendaraan masuk dan keluar per jam</h2></div></div>
    <div class="chart"><canvas id="c_parking" aria-label="Grafik kendaraan masuk dan keluar"></canvas></div>
  </section>
  @endif
</main>
@endsection
@push('scripts')
<script>
const TITLES = @json($ranges);
const CAM = @json($cam);  // this tab's CCTV: every number below is that CCTV's only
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
// onPick(i): a bar was clicked (Laporan: the tables behind that hour)
function drawChart(id, labels, sets, empty, stacked = false, onPick = null) {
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
      onClick: onPick ? (e, hit, chart) => {
        const i = chart.getElementsAtEventForMode(e, 'index', {intersect: false}, true)[0]?.index;
        if (i != null) onPick(i);
      } : undefined,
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

// U9: "▲ 12% dari minggu lalu" (counts), "▲ 6 dari minggu lalu (31)" (abs: people), "▼ 3 mnt ..." (durations).
// better: 'up' | 'down' | null (no colour)
function delta(id, now, prev, label, {dur: isDur = false, pts = false, abs = false, better = null} = {}) {
  const el = document.getElementById(id);
  if (!el) return;
  el.className = 'delta';
  if (now == null || prev == null || (!isDur && !pts && !prev)) { el.textContent = prev === 0 && now ? `▲ naik ${label} (sebelumnya 0)` : ''; return; }
  const diff = now - prev;
  if (Math.abs(diff) < (isDur ? 30 : 0.5)) { el.textContent = label.replace(/^dari/, 'sama dengan'); return; }
  const text = isDur ? durText(Math.abs(diff)) : pts ? `${Math.round(Math.abs(diff))} poin`
    : abs ? `${Math.round(Math.abs(diff) * 10) / 10}` : `${Math.round(100 * Math.abs(diff) / prev)}%`;
  el.textContent = `${diff > 0 ? '▲' : '▼'} ${text} ${label}${abs ? ` (${prev})` : ''}`;
  if (better) el.classList.add((diff > 0) === (better === 'up') ? 'good' : 'bad');
}

function showActView(name) {
  const panes = {chart: 'act_chart', log: 'act_log', door: 'act_door'};
  Object.entries(panes).forEach(([k, id]) => { const el = document.getElementById(id); if (el) el.hidden = k !== name; });
  document.querySelectorAll('[data-actview]').forEach(b => b.setAttribute('aria-pressed', b.dataset.actview === name));
  const hint = document.getElementById('act_hint');
  if (hint) hint.textContent = name === 'log' ? 'Ringkasan angka dari jam pertama sampai terakhir ada tamu.'
    : name === 'door' ? 'Perbandingan tamu masuk dan keluar lewat pintu.' : 'Klik batang untuk melihat meja dan jamnya.';
  if (name === 'chart') charts.c_seated?.resize();
  if (name === 'door') charts.c_series?.resize();
}
document.querySelectorAll('[data-actview]').forEach(b => b.addEventListener('click', () => showActView(b.dataset.actview)));

// "Yang perlu diketahui": sentences built by the server (StatsService::insights, same as the PDF)
let lastStats = null, shownBucket = null;
let donutMode = @json($active === 'ruang_makan' && $on('R28') ? 'gender' : 'groups');
const insights = s => (s.insights || []).map(i => `<li class="k-${esc(i.kind)}"><span class="ih">${esc(i.title)}</span>`
  + (i.big ? `<span class="iv">${esc(i.big)}</span>` : '') + `<span>${i.html}</span>`
  + (i.bucket != null ? `<button type="button" data-bucket="${i.bucket}">Lihat mejanya</button>` : '') + '</li>').join('');

function drawDonut(s) {
  const canvas = document.getElementById('c_donut');
  if (!canvas || !s) return;
  const modes = {
    gender: {
      title: 'Gender tamu', sub: 'Berdasarkan tamu yang terbaca kamera.', center: 'Terbaca',
      items: [['Laki-laki', s.gender?.male || 0, '--blue'], ['Perempuan', s.gender?.female || 0, '--chili']],
    },
    age: {
      title: 'Usia tamu', sub: 'Perkiraan dewasa dan anak-anak.', center: 'Terbaca',
      items: [['Dewasa', s.age?.dewasa || 0, '--basil'], ['Anak-anak', s.age?.anak || 0, '--saffron']],
    },
    groups: {
      title: 'Ukuran rombongan', sub: 'Kunjungan meja per ukuran rombongan.', center: 'Kunjungan',
      items: [['Sendiri (1)', s.groups?.sendiri || 0, '--basil'], ['Berdua (2)', s.groups?.berdua || 0, '--blue'], ['Rombongan (3+)', s.groups?.rombongan || 0, '--saffron']],
    },
  };
  const m = modes[donutMode] || modes.groups;
  const total = m.items.reduce((acc, [, v]) => acc + v, 0);
  const wrap = canvas.parentElement;
  wrap.classList.toggle('is-empty', total === 0);
  document.getElementById('donut_title').textContent = m.title;
  document.getElementById('donut_sub').textContent = m.sub;
  document.getElementById('donut_val').textContent = total || '-';
  document.getElementById('donut_lbl').textContent = m.center;
  document.getElementById('donut_leg').innerHTML = total ? m.items.map(([lbl, val, col]) =>
    `<span><i style="--c: var(${col})"></i>${esc(lbl)}: <b>${esc(val)}</b></span>`).join('') : '';
  charts.c_donut?.destroy();
  const font = {family: 'IBM Plex Sans', size: 12};
  charts.c_donut = new Chart(canvas, {
    type: 'doughnut',
    data: {
      labels: m.items.map(([l]) => l),
      datasets: [{
        data: m.items.map(([, v]) => v),
        backgroundColor: m.items.map(([,, c]) => css(c)),
        borderColor: css('--surface'),
        borderWidth: 3,
        hoverOffset: 4,
      }],
    },
    options: {
      maintainAspectRatio: false,
      cutout: '66%',
      animation: entrance ? {duration: 600} : false,
      plugins: {
        legend: {display: false},
        tooltip: {
          backgroundColor: css('--ink'), titleColor: css('--surface'), bodyColor: css('--surface'),
          titleFont: {...font, weight: 600}, bodyFont: font, padding: 10, cornerRadius: 6,
          callbacks: {
            label: ctx => ` ${ctx.label}: ${ctx.raw} (${total ? Math.round(100 * ctx.raw / total) : 0}%)`,
          },
        },
      },
    },
  });
}
document.querySelectorAll('[data-donut]').forEach(b => b.addEventListener('click', () => {
  donutMode = b.dataset.donut;
  document.querySelectorAll('[data-donut]').forEach(x => x.setAttribute('aria-pressed', x === b));
  if (lastStats) drawDonut(lastStats.s);
}));
// "Log per jam": 10:00–11:00, 11:00–12:00, ... from the first to the last hour with guests (per day for 7/30 days)
const DOOR = @json($active === 'ruang_makan' && in_array('R1', $ticked, true));
function hourLog(s, hourly) {
  const box = document.getElementById('hour_log');
  if (!box) return;
  const L = s.series.labels, P = s.seated_series.people, K = s.seated_series.parties, I = s.series.in, O = s.series.out;
  const busy = L.map((_, i) => P[i] || K[i] || (DOOR && (I[i] || O[i])));
  const a = busy.indexOf(true), b = busy.lastIndexOf(true);
  document.getElementById('log_title').textContent = hourly ? 'Log per jam' : 'Log per hari';
  document.getElementById('log_unit').textContent = hourly ? 'Jam' : 'Tanggal';
  const name = i => hourly ? `${L[i]}:00–${String(+L[i] + 1).padStart(2, '0')}:00` : L[i].slice(5).split('-').reverse().join('/');
  box.innerHTML = a < 0 ? `<tr><td colspan="5" class="muted">Belum ada tamu pada rentang ini.</td></tr>`
    : L.slice(a, b + 1).map((_, k) => { const i = a + k;
        return `<tr${busy[i] ? '' : ' class="quiet"'}><td>${name(i)}</td><td class="n">${P[i]}</td><td class="n">${K[i]}</td>`
          + (DOOR ? `<td class="n">${I[i]}</td><td class="n">${O[i]}</td>` : '') + '</tr>'; }).join('');
}

// the parties behind one bar of the chart: the proof under every number
function showBucket(i) {
  const box = document.getElementById('hour_sessions');
  if (!box || !lastStats) return;
  shownBucket = i;
  const {s, labels, hourly} = lastStats, key = s.series.labels[i];
  const rows = s.session_list.filter(r => (hourly ? r.seated_at.slice(11, 13) : r.seated_at.slice(0, 10)) === key);
  const len = r => r.left_at ? durText((new Date(r.left_at.replace(' ', 'T')) - new Date(r.seated_at.replace(' ', 'T'))) / 1000) : 'masih duduk';
  box.innerHTML = `<div class="table-wrap"><table><thead><tr><th>${hourly ? 'Jam ' : 'Tanggal '}${esc(labels[i])}: meja</th><th>Duduk</th><th>Pergi</th><th>Orang</th><th>Lama</th></tr></thead><tbody>`
    + (rows.map(r => `<tr><td>${tableName(r.table)}</td><td>${hm(r.seated_at)}</td><td>${r.left_at ? hm(r.left_at) : '–'}</td><td>${esc(r.party)}</td><td>${len(r)}</td></tr>`).join('')
      || '<tr><td colspan="5" class="muted">Tidak ada tamu duduk di sini.</td></tr>') + '</tbody></table></div>';
}

async function loadStats() {
  const err = document.getElementById('error');
  try {
    const s = await getJSON(`{{ route('stats') }}?range=${range}&cam=${CAM}`);
    err.hidden = true;
    const hourly = s.bucket === 'hour';
    const label = l => hourly ? `${l}:00` : l.slice(5).split('-').reverse().join('/');
    document.getElementById('range_note').textContent = `Rekap ${@json($tabs[$cam])}, ${TITLES[range].toLowerCase()}.`;
    const labels = s.series.labels.map(label), per = hourly ? 'per jam' : 'per hari';
    const $ = id => document.getElementById(id);
    const put = (id, html) => { const el = $(id); if (el) countUp(el, html); };  // missing = feature not shown
    if (DINING) {
      put('customers', esc(s.customers));
      put('parties', esc(s.parties));
      put('party', s.avg_party == null ? '-' : `${s.avg_party}<small>orang</small>`);
      put('seated', dur(s.avg_seated_seconds));
      put('table_use', s.table_use == null ? '-' : `${s.table_use}<small>×</small>`);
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
      if ($('series_title')) $('series_title').textContent = `Tamu lewat pintu ${per}`;
      drawChart('c_series', labels, [['Masuk', s.series.in, '--basil'], ['Keluar', s.series.out, '--line-strong']],
        'Belum ada tamu lewat pintu pada rentang ini.');
      if ($('seated_title')) $('seated_title').textContent = `Pelanggan duduk ${per}`;
      lastStats = {s, labels, hourly};
      drawChart('c_seated', labels, [['Pelanggan duduk', s.seated_series.people, '--blue'], ['Kunjungan meja', s.seated_series.parties, '--line-strong']],
        'Belum ada pelanggan duduk pada rentang ini.', false, showBucket);
      if (shownBucket != null) showBucket(shownBucket);
      const g = s.gender, a = s.age;
      const gTot = (g.male || 0) + (g.female || 0), aTot = (a.anak || 0) + (a.dewasa || 0);
      const setDemo = (k, val, tot) => {
        put(`n_${k}`, esc(val));
        const pct = tot ? Math.round(100 * (val || 0) / tot) : 0;
        if ($(`b_${k}`)) $(`b_${k}`).style.width = `${pct}%`;
      };
      setDemo('male', g.male, gTot); setDemo('female', g.female, gTot);
      setDemo('dewasa', a.dewasa, aTot); setDemo('anak', a.anak, aTot);
      put('n_unknown', esc(Math.max(g.unknown, a.unknown)));
      const gr = s.groups;
      if ($('group_nums')) $('group_nums').innerHTML = Object.entries(GROUPS).map(([k, name]) => {
        const cnt = gr[k] ?? 0, pct = gr.total ? Math.round(100 * cnt / gr.total) : 0;
        return `<div><b>${esc(cnt)}</b><span>${esc(name)}</span><div class="gbar"><i style="${w(`${pct}%`)}"></i></div></div>`;
      }).join('');
      grow($('group_nums'));
      if ($('insights')) $('insights').innerHTML = insights(s);
      drawDonut(s);
      hourLog(s, hourly);
    }
    drawChart('c_kitchen', labels, [['Piring keluar', s.kitchen.series, '--saffron']], 'Belum ada piring keluar pada rentang ini.');
    drawChart('c_kitchen_staff', labels, [['Rata-rata pegawai', s.kitchen.staff_series, '--blue']], 'Belum ada data pegawai dapur pada rentang ini.');
    drawChart('c_parking', labels, [['Masuk', s.parking.series.in, '--blue'], ['Keluar', s.parking.series.out, '--line-strong']],
      'Belum ada kendaraan lewat gerbang pada rentang ini.');
    const setHTML = (id, html) => { const el = document.getElementById(id); if (el) el.innerHTML = html; };
    setHTML('kitchen_title', `Piring keluar dari dapur ${per}`);
    setHTML('parking_title', `Kendaraan masuk dan keluar ${per}`);
    const plates = document.getElementById('plates');
    if (plates) countUp(plates, esc(s.kitchen.plates));
    const plateWait = document.getElementById('plate_wait'); if (plateWait) countUp(plateWait, dur(s.kitchen.avg_wait_seconds));
    setHTML('kitchen_staff_title', `Rata-rata pegawai di dapur ${per}`);
    const staffAvg = document.getElementById('staff_avg');
    if (staffAvg) {
      countUp(staffAvg, s.kitchen.staff_avg == null ? '-' : `${esc(s.kitchen.staff_avg)}<small>orang</small>`);
      setHTML('staff_max', s.kitchen.staff_max == null ? 'Belum ada data' : `Paling banyak ${esc(s.kitchen.staff_max)} orang sekaligus`);
    }
    const empty = document.getElementById('kitchen_empty');
    if (empty) countUp(empty, `${esc(s.kitchen.empty_minutes)}<small>menit</small>`);
    const full = document.getElementById('parking_full'); if (full) countUp(full, esc(s.parking.full_alerts));
    // D11 / P9: busiest hour over the chosen range
    const peakAt = (id, pk, text) => { if (!document.getElementById(id)) return;
      setHTML(id, pk ? `${esc(pk.hour)}.00` : '-'); setHTML(`${id}_hint`, pk ? text(pk) : 'Belum ada data'); };
    peakAt('kitchen_peak', s.kitchen.peak_hour, pk => `Rata-rata ${esc(pk.avg)} pegawai di jam itu`);
    peakAt('parking_peak', s.parking.peak_hour, pk => `${esc(pk.count)} kendaraan masuk di jam itu`);
    const night = document.getElementById('parking_night'); if (night) countUp(night, esc(s.parking.after_hours_alerts));
    const p = s.previous;
    delta('d_visitors', s.visitors, p.visitors, p.label, {abs: true, better: 'up'});
    delta('d_customers', s.customers, p.customers, p.label, {abs: true, better: 'up'});
    delta('d_parties', s.parties, p.parties, p.label, {abs: true, better: 'up'});
    delta('d_party', s.avg_party, p.avg_party, p.label, {abs: true});
    delta('d_food_wait', s.avg_food_wait_seconds, p.avg_food_wait_seconds, p.label, {dur: true, better: 'down'});
    delta('d_seated', s.avg_seated_seconds, p.avg_seated_seconds, p.label, {dur: true});  // longer stay is neither good nor bad
    delta('d_cleaned', s.avg_clean_seconds, p.avg_clean_seconds, p.label, {dur: true, better: 'down'});
    delta('d_plates', s.kitchen.plates, p.plates, p.label);
    const vehIn = Object.values(s.parking.in).reduce((a, b) => a + b, 0);
    const vehOut = Object.values(s.parking.out).reduce((a, b) => a + b, 0);
    delta('d_vehicles', vehIn, p.vehicles_in, `kendaraan masuk ${p.label}`);
    if ($('veh_in_total')) { put('veh_in_total', esc(vehIn)); put('veh_out_total', esc(vehOut)); }
    const types = Object.keys({...s.parking.in, ...s.parking.out});
    if ($('veh_types_count')) $('veh_types_count').textContent = types.length ? `${types.length} jenis` : '-';
    setHTML('parking_types', types.map(t => `${esc(s.parking.in[t] ?? 0)} ${esc(t)} masuk · ${esc(s.parking.out[t] ?? 0)} keluar`).join(' · ')
      || 'Belum ada kendaraan lewat gerbang.');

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
    const h = await getJSON(`{{ url('meja') }}/${encodeURIComponent(table)}?range=${range}&cam=${CAM}`);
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

document.getElementById('insights')?.addEventListener('click', e => {
  const b = e.target.closest('[data-bucket]');
  if (b) { showActView('chart'); showBucket(+b.dataset.bucket); document.getElementById('c_seated')?.scrollIntoView({behavior: calm ? 'auto' : 'smooth', block: 'center'}); }
});
const rows = document.getElementById('table_rows');
if (rows) rows.addEventListener('click', e => { const tr = e.target.closest('tr[data-table]'); if (tr) loadHistory(tr.dataset.table); });
if (rows) rows.addEventListener('keydown', e => { const tr = e.target.closest('tr[data-table]'); if (tr && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); loadHistory(tr.dataset.table); } });
document.querySelectorAll('[data-range]').forEach(b => b.addEventListener('click', () => {
  range = b.dataset.range;
  shownBucket = null;  // other range = other hours/days
  const hs = document.getElementById('hour_sessions'); if (hs) hs.innerHTML = '';
  document.getElementById('export_link').href = `{{ route('export') }}?range=${range}&cam=${CAM}`;
  const pdf = document.getElementById('pdf_link'); if (pdf) pdf.href = `{{ route('report.pdf') }}?range=${range}&cam=${CAM}`;
  document.querySelectorAll('[data-range]').forEach(x => x.setAttribute('aria-pressed', x === b));
  entrance = !calm;
  loadStats();
}));
// uji.sh demo: the CCTV of this tab runs, the others are paused (fanless Mac); real cameras: plain navigation
async function demoWatch(n) {
  if (!@json((bool) config('rcis.demo'))) return;
  try { await fetch(@json(route('demo.active')), {method: 'POST', headers: {'Content-Type': 'application/json', Accept: 'application/json',
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}, body: JSON.stringify({cam: n})}); } catch (e) {}
}
demoWatch(CAM);
document.querySelectorAll('[data-cam]').forEach(b => b.addEventListener('click', async () => {
  await demoWatch(+b.dataset.cam);
  location.href = `{{ route('report') }}?cam=${b.dataset.cam}&range=${range}`;
}));
// chart colors are read from CSS when drawn: redraw without animation
addEventListener('themechange', () => { Object.values(charts).forEach(c => c.destroy()); for (const k in charts) delete charts[k]; loadStats(); });
loadStats();
setInterval(loadStats, 30000);
</script>
@endpush
