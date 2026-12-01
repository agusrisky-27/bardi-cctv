{{-- "Simpan PDF" (user 2026-11-28): the dining report as a tidy document with spreadsheet-like tables, in the theme on
     screen. Same ready features as Laporan; the browser prints it (no PDF library). --}}
@extends('layout')
@section('title', 'Laporan Ruang Makan · RCIS')
@php
  $on = fn ($code) => in_array($code, $ticked, true);
  $p = $s['previous'];
  $hourly = $s['bucket'] === 'hour';
  $prevLabel = ucfirst(preg_replace('/^dari /', '', $p['label']));
  $dur = fn ($sec) => \App\Services\StatsService::duration($sec === null ? null : (float) $sec);
  $num = fn ($v, $dp = 0) => $v === null ? '-' : number_format((float) $v, $dp, ',', '.');
  $diff = function ($now, $prev, $dp = 0, $minutes = false) {
      if ($now === null || $prev === null) return '-';
      $d = $minutes ? ($now - $prev) / 60 : $now - $prev;
      if (abs($d) < ($minutes ? 0.5 : 0.05)) return 'sama';
      return ($d > 0 ? '+' : '−').number_format(abs($d), $minutes ? 0 : $dp, ',', '.').($minutes ? ' mnt' : '');
  };
  $when = fn ($at) => $at === null ? '–' : \Carbon\CarbonImmutable::parse($at)->format($hourly ? 'H:i' : 'd/m H:i');
  $table = fn ($t) => preg_replace('/^meja_/', 'Meja ', $t);
  $door = $on('R1');
  $rows = collect($s['series']['labels'])->map(fn ($l, $i) => ['label' => $hourly ? sprintf('%s:00–%02d:00', $l, (int) $l + 1) : implode('/', array_reverse(explode('-', substr($l, 5)))),
      'people' => $s['seated_series']['people'][$i], 'parties' => $s['seated_series']['parties'][$i],
      'in' => $s['series']['in'][$i], 'out' => $s['series']['out'][$i]]);
  $busy = $rows->map(fn ($r) => $r['parties'] || ($door && ($r['in'] || $r['out'])));
  $first = $busy->search(true);  // log from the first to the last hour with guests
  $rows = $first === false ? collect() : $rows->slice($first, $busy->reverse()->search(true) - $first + 1)->values();
  $maxPeople = max(1, $rows->max('people') ?? 1);
@endphp
@push('head')
<style>
  .side { display: none; }
  .shell { display: block; min-height: 0; }
  .doc { max-width: 210mm; margin: 24px auto; padding: 14mm; background: var(--surface); border: 1px solid var(--line); border-radius: 10px; }
  .doc header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; padding-bottom: 14px; border-bottom: 2px solid var(--ink); }
  .doc .brand { color: var(--ink-3); font-size: 12px; }
  .doc h1 { font-size: 24px; margin: 2px 0 6px; }
  .doc .meta { color: var(--ink-2); font-size: 13px; margin: 0; }
  .doc h2 { font-size: 15px; margin: 22px 0 8px; }
  .doc table { width: 100%; border-collapse: collapse; font-size: 13px; }
  .doc th, .doc td { border: 1px solid var(--line-strong); padding: 6px 9px; text-align: left; }
  .doc thead th { background: var(--surface-2); font-weight: 600; }
  .doc tbody tr:nth-child(even) td { background: color-mix(in srgb, var(--surface-2) 60%, transparent); }
  .doc td.n, .doc th.n { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .doc .bar { display: inline-block; height: 8px; border-radius: 4px; background: var(--blue); vertical-align: middle; }
  .doc ul { margin: 0; padding-left: 18px; font-size: 13.5px; line-height: 1.6; }
  .doc .note { color: var(--ink-3); }
  .doc .empty { color: var(--ink-3); font-size: 13px; }
  .doc footer { margin-top: 22px; padding-top: 10px; border-top: 1px solid var(--line); color: var(--ink-2); font-size: 12px; }
  .doc footer ul { font-size: 12px; }
  @media print {
    @page { size: A4; margin: 0; }
    html, body, * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    html, body { background: var(--surface) !important; }
    .doc { max-width: none; margin: 0; border: 0; border-radius: 0; padding: 12mm; }
    .noprint { display: none !important; }
    table, tr, h2 { break-inside: avoid; }
    h2 { break-after: avoid; }
  }
</style>
@endpush
@section('content')
<main class="doc">
  <header>
    <div>
      <div class="brand">RCIS · Restaurant CCTV Intelligence System</div>
      <h1>Laporan Ruang Makan</h1>
      <p class="meta">Periode: {{ $rangeLabel }} ({{ \Carbon\CarbonImmutable::parse($s['start'])->format('d/m/Y H:i') }} – {{ \Carbon\CarbonImmutable::parse(min($s['end'], now()->format('Y-m-d H:i:s')))->format('d/m/Y H:i') }}) · Dicetak {{ now()->format('d/m/Y H:i') }}</p>
    </div>
    <button class="btn noprint" type="button" onclick="print()">Cetak / Simpan PDF</button>
  </header>

  <h2>1. Ringkasan</h2>
  <table>
    <thead><tr><th>Indikator</th><th class="n">Nilai</th><th class="n">{{ $prevLabel }}</th><th class="n">Selisih</th></tr></thead>
    <tbody>
      @if ($on('R11'))
      <tr><td>Pelanggan duduk (orang)</td><td class="n">{{ $num($s['customers']) }}</td><td class="n">{{ $num($p['customers']) }}</td><td class="n">{{ $diff($s['customers'], $p['customers']) }}</td></tr>
      <tr><td>Kunjungan meja</td><td class="n">{{ $num($s['parties']) }}</td><td class="n">{{ $num($p['parties']) }}</td><td class="n">{{ $diff($s['parties'], $p['parties']) }}</td></tr>
      <tr><td>Orang per meja</td><td class="n">{{ $num($s['avg_party'], 1) }}</td><td class="n">{{ $num($p['avg_party'], 1) }}</td><td class="n">{{ $diff($s['avg_party'], $p['avg_party'], 1) }}</td></tr>
      @endif
      @if ($on('R7'))
      <tr><td>Rata-rata lama duduk</td><td class="n">{{ $dur($s['avg_seated_seconds']) }}</td><td class="n">{{ $dur($p['avg_seated_seconds']) }}</td><td class="n">{{ $diff($s['avg_seated_seconds'], $p['avg_seated_seconds'], 0, true) }}</td></tr>
      @endif
      @if ($on('R6'))
      <tr><td>Rata-rata makanan datang</td><td class="n">{{ $dur($s['avg_food_wait_seconds']) }}</td><td class="n">{{ $dur($p['avg_food_wait_seconds']) }}</td><td class="n">{{ $diff($s['avg_food_wait_seconds'], $p['avg_food_wait_seconds'], 0, true) }}</td></tr>
      @endif
      @if ($on('R4'))
      <tr><td>Tiap meja dipakai (kali)</td><td class="n">{{ $num($s['table_use'], 1) }}</td><td class="n">-</td><td class="n">-</td></tr>
      @endif
      @if ($on('R2'))
      <tr><td>Orang terbanyak sekaligus</td><td class="n">{{ $num($s['peak_people']) }}</td><td class="n">-</td><td class="n">-</td></tr>
      @endif
    </tbody>
  </table>

  <h2>2. Yang perlu diketahui</h2>
  <ul>
    @foreach ($s['insights'] as $i)<li @if (! empty($i['note'])) class="note" @endif>{!! $i['html'] !!}</li>@endforeach
  </ul>

  @if ($on('R11'))
  <h2>3. Log {{ $hourly ? 'per jam' : 'per hari' }}</h2>
  @if ($rows->isEmpty())
  <p class="empty">Belum ada pelanggan duduk pada rentang ini.</p>
  @else
  <table>
    <thead><tr><th>{{ $hourly ? 'Jam' : 'Tanggal' }}</th><th class="n">Pelanggan duduk</th><th class="n">Kunjungan meja</th>@if ($door)<th class="n">Masuk</th><th class="n">Keluar</th>@endif<th style="width:34%"></th></tr></thead>
    <tbody>
      @foreach ($rows as $r)
      <tr><td>{{ $r['label'] }}</td><td class="n">{{ $r['people'] }}</td><td class="n">{{ $r['parties'] }}</td>@if ($door)<td class="n">{{ $r['in'] }}</td><td class="n">{{ $r['out'] }}</td>@endif
        <td><span class="bar" style="width: {{ round(100 * $r['people'] / $maxPeople) }}%"></span></td></tr>
      @endforeach
    </tbody>
  </table>
  @endif

  <h2>4. Datang berapa orang</h2>
  <table>
    <thead><tr><th>Ukuran</th><th class="n">Kunjungan meja</th><th class="n">Persen</th></tr></thead>
    <tbody>
      @foreach (\App\Services\StatsService::GROUPS as $k => $label)
      <tr><td>{{ $label }}</td><td class="n">{{ $s['groups'][$k] }}</td><td class="n">{{ $s['groups']['total'] ? round(100 * $s['groups'][$k] / $s['groups']['total']) : 0 }}%</td></tr>
      @endforeach
    </tbody>
  </table>
  @endif

  @if ($on('R28'))
  <h2>Gender &amp; kelompok usia pengunjung</h2>
  @php
    $gTot = ($s['gender']['male'] ?? 0) + ($s['gender']['female'] ?? 0);
    $aTot = ($s['age']['anak'] ?? 0) + ($s['age']['dewasa'] ?? 0);
    $pct = fn ($n, $tot) => $tot ? round(100 * $n / $tot).'%' : '-';
  @endphp
  <table>
    <thead><tr><th>Kategori</th><th class="n">Jumlah</th><th class="n">Persen (terbaca)</th></tr></thead>
    <tbody>
      <tr><td>Laki-laki</td><td class="n">{{ $num($s['gender']['male']) }}</td><td class="n">{{ $pct($s['gender']['male'], $gTot) }}</td></tr>
      <tr><td>Perempuan</td><td class="n">{{ $num($s['gender']['female']) }}</td><td class="n">{{ $pct($s['gender']['female'], $gTot) }}</td></tr>
      <tr><td>Dewasa</td><td class="n">{{ $num($s['age']['dewasa']) }}</td><td class="n">{{ $pct($s['age']['dewasa'], $aTot) }}</td></tr>
      <tr><td>Anak-anak</td><td class="n">{{ $num($s['age']['anak']) }}</td><td class="n">{{ $pct($s['age']['anak'], $aTot) }}</td></tr>
      <tr><td>Tidak terbaca</td><td class="n">{{ $num(max($s['gender']['unknown'], $s['age']['unknown'])) }}</td><td class="n">-</td></tr>
    </tbody>
  </table>
  @endif

  <h2>5. Per meja</h2>
  <table>
    <thead><tr><th>Meja</th><th class="n">Dipakai</th><th class="n">Rata-rata lama duduk</th>@if ($on('R6'))<th class="n">Rata-rata makanan datang</th>@endif</tr></thead>
    <tbody>
      @forelse ($s['tables'] as $t)
      <tr><td>{{ $table($t['table']) }}</td><td class="n">{{ $t['sessions'] }} kali</td><td class="n">{{ $dur($t['avg_seated_seconds']) }}</td>@if ($on('R6'))<td class="n">{{ $dur($t['avg_wait_seconds']) }}</td>@endif</tr>
      @empty
      <tr><td colspan="{{ $on('R6') ? 4 : 3 }}" class="empty">Belum ada meja yang dipakai pada rentang ini.</td></tr>
      @endforelse
    </tbody>
  </table>

  <h2>6. Daftar kunjungan meja</h2>
  <table>
    <thead><tr><th>Meja</th><th>Duduk</th><th>Pergi</th><th class="n">Orang</th><th class="n">Lama</th></tr></thead>
    <tbody>
      @forelse ($s['session_list'] as $v)
      <tr><td>{{ $table($v['table']) }}</td><td>{{ $when($v['seated_at']) }}</td><td>{{ $v['left_at'] ? $when($v['left_at']) : 'masih duduk' }}</td>
        <td class="n">{{ $v['party'] }}</td><td class="n">{{ $v['left_at'] ? $dur(strtotime($v['left_at']) - strtotime($v['seated_at'])) : '-' }}</td></tr>
      @empty
      <tr><td colspan="5" class="empty">Belum ada kunjungan meja pada rentang ini.</td></tr>
      @endforelse
    </tbody>
  </table>

  <footer>
    <h2>Cara menghitung</h2>
    <ul>
      <li>Pelanggan duduk = orang yang duduk di meja minimal 20 detik dan bukan pelayan. Orang yang keluar-masuk tanpa duduk lagi tidak dihitung dua kali.</li>
      <li>Kunjungan meja = satu kali meja diduduki, sampai meja kosong lagi. Jumlah orangnya = paling banyak orang yang duduk bersamaan.</li>
      <li>Ukuran: sendiri (1), berdua (2), rombongan (3 orang atau lebih di satu meja).</li>
      <li>Pesan bawa pulang dan tamu yang hanya berdiri di bar tidak terhitung. Tanpa pengenalan wajah; video tidak disimpan.</li>
    </ul>
  </footer>
</main>
<script>addEventListener('load', () => setTimeout(() => window.print(), 400));  // opens the print dialog: "Simpan sebagai PDF"</script>
@endsection
