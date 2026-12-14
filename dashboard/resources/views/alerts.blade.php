@extends('layout')
@section('title', 'Peringatan · RCIS')
@section('content')
@php
  $locs = config('rcis.locations');
  $camName = fn ($n) => 'CCTV '.$n.(isset($cameras[$n], $locs[$cameras[$n]]) ? ' · '.$locs[$cameras[$n]] : '');
  $zone = fn ($z) => $z === null ? '-' : (preg_match('/^meja_([\d+]+)$/', $z, $m) ? 'Meja '.$m[1] : $z);
  $camIds = collect(range(1, config('rcis.cameras')))->merge($cameras->keys())->unique()->sort();
@endphp
<main class="page">
  <div class="pagehead">
    <div>
      <h1 class="flex items-center gap-2.5 text-[24px] font-semibold lg:text-[26px]"><span class="text-chili [&_.i]:size-6">@include('icon', ['n' => 'alert'])</span>Peringatan</h1>
      <p>Semua peringatan yang dikirim ke Telegram, disimpan 30 hari. Foto selalu sudah diburamkan.</p>
    </div>
  </div>

  <form method="get" action="{{ route('alerts') }}" class="grid gap-2.5 sm:grid-cols-3 lg:max-w-[720px]" onchange="this.submit()">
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

  <section class="panel !p-0">
    <div class="panelhead !mb-0 border-b border-line px-[18px] py-3.5"><h2>{{ $alerts->count() }} peringatan</h2></div>
    @if ($alerts->isEmpty())
      <p class="m-[18px] rounded-lg bg-surface-2 px-4 py-7 text-center text-ink-3">Tidak ada peringatan pada rentang ini.</p>
    @else
    <ul class="m-0 list-none divide-y divide-line p-0">
      @foreach ($alerts as $a)
        @php($label = $types[$a->type] ?? $a->type)
        <li class="flex items-center gap-3.5 px-[18px] py-3">
          @if ($a->snapshot_path_blurred)
            <a href="{{ route('alerts.photo', $a->id) }}" class="open-photo shrink-0" data-title="{{ $label }} · {{ $camName($a->camera_id) }} · {{ substr($a->created_at, 0, 16) }}" title="Lihat foto">
              <img class="block aspect-video w-24 rounded-md border border-line object-cover sm:w-28" src="{{ route('alerts.photo', $a->id) }}" alt="Foto peringatan {{ $label }}, diburamkan" loading="lazy">
            </a>
          @else
            <span class="grid aspect-video w-24 shrink-0 place-items-center rounded-md bg-surface-2 text-[12px] text-ink-3 sm:w-28">Tanpa foto</span>
          @endif
          <div class="grid min-w-0 flex-1 gap-1">
            <span><span class="tag tag-warn">{{ $label }}</span></span>
            <span class="truncate text-[13.5px] text-ink-2">{{ $camName($a->camera_id) }} · {{ $zone($a->zone_name) }}</span>
          </div>
          <div class="shrink-0 text-right tabular-nums">
            <b class="block font-semibold">{{ substr($a->created_at, 11, 5) }}</b>
            <small class="text-ink-3">{{ substr($a->created_at, 0, 10) }}</small>
          </div>
        </li>
      @endforeach
    </ul>
    @endif
  </section>
</main>

<dialog id="photo" aria-labelledby="photo_title" class="m-auto w-[min(960px,calc(100vw-32px))] rounded-xl border border-line bg-surface p-0 text-ink backdrop:bg-black/60">
  <div class="flex items-center justify-between gap-3 py-2.5 pl-4 pr-3">
    <b id="photo_title">Foto peringatan</b>
    <button type="button" class="btn ghost small" data-close aria-label="Tutup foto">✕ Tutup</button>
  </div>
  <img id="photo_img" class="block max-h-[calc(100vh-120px)] w-full bg-black object-contain" alt="Foto peringatan, diburamkan">
</dialog>
<script>
  // photo opens over the page (user 1 Dec): closed with "Tutup", Esc, or a click outside the photo
  const dlg = document.getElementById('photo'), img = document.getElementById('photo_img');
  document.querySelectorAll('.open-photo').forEach(a => a.addEventListener('click', e => {
    e.preventDefault();
    img.src = a.href;
    document.getElementById('photo_title').textContent = a.dataset.title;
    dlg.showModal();
  }));
  dlg.addEventListener('click', e => { if (e.target === dlg || e.target.closest('[data-close]')) dlg.close(); });
  dlg.addEventListener('close', () => img.removeAttribute('src'));
</script>
@endsection
