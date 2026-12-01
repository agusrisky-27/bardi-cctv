@extends('layout')
@section('title', 'Peringatan · RCIS')
@push('head')
<style>
  .filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; }
  .filters label { min-width: 150px; }
  .count { color: var(--ink-2); margin: 0 0 12px; }
  td.when { white-space: nowrap; font-variant-numeric: tabular-nums; }
  .tag-warn { background: var(--chili-soft); color: var(--chili); border-color: color-mix(in srgb, var(--chili) 25%, transparent); }
  .empty { padding: 28px 16px; text-align: center; color: var(--ink-3); background: var(--surface-2); border-radius: 8px; }
  td small { display: block; color: var(--ink-3); }
  .thumb { display: block; width: 96px; aspect-ratio: 16 / 9; object-fit: cover; border-radius: 6px; border: 1px solid var(--line); }
</style>
@endpush
@section('content')
@php
  $locs = config('rcis.locations');
  $camName = fn ($n) => 'CCTV '.$n.(isset($cameras[$n], $locs[$cameras[$n]]) ? ' · '.$locs[$cameras[$n]] : '');
  $zone = fn ($z) => $z === null ? '-' : (preg_match('/^meja_(\d+)$/', $z, $m) ? 'Meja '.$m[1] : $z);
  $camIds = collect(range(1, config('rcis.cameras')))->merge($cameras->keys())->unique()->sort();
@endphp
<main class="page">
  <div class="pagehead">
    <div>
      <h1>Peringatan</h1>
      <p>Semua peringatan yang dikirim ke Telegram, disimpan 30 hari. Foto selalu sudah diburamkan.</p>
    </div>
  </div>

  <section class="panel">
    <form method="get" action="{{ route('alerts') }}" class="filters" onchange="this.submit()">
      <label>Rentang
        <select name="range">@foreach ($ranges as $k => $label)<option value="{{ $k }}" @selected($range === $k)>{{ $label }}</option>@endforeach</select>
      </label>
      <label>CCTV
        <select name="cam"><option value="">Semua CCTV</option>@foreach ($camIds as $n)<option value="{{ $n }}" @selected($cam === (int) $n)>{{ $camName($n) }}</option>@endforeach</select>
      </label>
      <label>Jenis
        <select name="type"><option value="">Semua jenis</option>@foreach ($types as $k => $label)<option value="{{ $k }}" @selected($type === $k)>{{ $label }}</option>@endforeach</select>
      </label>
      <noscript><button class="btn">Tampilkan</button></noscript>
    </form>
  </section>

  <section class="panel">
    <p class="count">{{ $alerts->count() }} peringatan</p>
    @if ($alerts->isEmpty())
      <div class="empty">Tidak ada peringatan pada rentang ini.</div>
    @else
    <div class="table-wrap"><table>
      <thead><tr><th>Waktu</th><th>CCTV</th><th>Peringatan</th><th>Meja / area</th><th>Foto</th></tr></thead>
      <tbody>
      @foreach ($alerts as $a)
        <tr>
          <td class="when">{{ substr($a->created_at, 11, 5) }}<small>{{ substr($a->created_at, 0, 10) }}</small></td>
          <td>{{ $camName($a->camera_id) }}</td>
          <td><span class="tag tag-warn">{{ $types[$a->type] ?? $a->type }}</span></td>
          <td>{{ $zone($a->zone_name) }}</td>
          <td>
            @if ($a->snapshot_path_blurred)
              <a href="{{ route('alerts.photo', $a->id) }}" target="_blank" rel="noopener" title="Buka foto ukuran penuh">
                <img class="thumb" src="{{ route('alerts.photo', $a->id) }}" alt="Foto peringatan {{ $types[$a->type] ?? $a->type }}, diburamkan" loading="lazy">
              </a>
            @else
              <span class="muted">-</span>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    @endif
  </section>
</main>
@endsection
