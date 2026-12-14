{{-- Location + feature checklist of one CCTV. Only the chosen location's group is shown and submitted (Alpine: loc). --}}
<form method="post" action="{{ route('cameras.update', $c['id']) }}" class="camform" x-data="{ loc: @js($c['location'] ?? '') }">
  @csrf @method('put')
  <label class="locpick">Lokasi CCTV {{ $c['id'] }}
    <select name="location" required x-model="loc">
      <option value="" @selected(! $c['location'])>Pilih lokasi…</option>
      @foreach ($locations as $key => $label)<option value="{{ $key }}" @selected($c['location'] === $key)>{{ $label }}</option>@endforeach
    </select>
  </label>
  <div class="camrow">
    <label>Nama (boleh kosong) <input name="name" value="{{ $c['name'] }}" maxlength="60" placeholder="misal: Ruang makan depan"></label>
    <label class="check"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked($c['enabled'])> Aktif (matikan = tab disembunyikan, mesin tidak dinyalakan)</label>
  </div>
  @foreach ($catalog as $loc => $features)
    <fieldset @if ($c['location'] !== $loc) hidden disabled @endif :hidden="loc !== @js($loc)" :disabled="loc !== @js($loc)">
      <legend>Fitur {{ $locations[$loc] }}</legend>
      {{-- ongoing (ready=false): listed so the owner knows it is coming, but not tickable; ticks saved before are kept --}}
      @foreach ($features as $code => $f)
        @php($ready = $f['ready'] ?? true)
        <label class="check @unless ($ready) is-ongoing @endunless">
          <input type="checkbox" name="features[]" value="{{ $code }}"@unless ($ready) disabled @endunless @checked($ready && $c['location'] === $loc && in_array($code, $c['features'], true))>
          <span>{{ $f['label'] }}</span>
          @if (! $ready)<span class="tag">Sedang dikembangkan</span>@elseif (! empty($f['trial']))<span class="tag trial">Uji coba</span>@elseif ($f['show'] === 'laporan')<span class="tag">Di Laporan</span>@endif
        </label>
      @endforeach
    </fieldset>
  @endforeach
  @if ($catalog['ruang_makan']['R15']['ready'] ?? true)
  <fieldset @if ($c['location'] !== 'ruang_makan') hidden disabled @endif :hidden="loc !== 'ruang_makan'" :disabled="loc !== 'ruang_makan'">
    <legend>Jadwal bersih meja (fitur R15)</legend>
    <p class="muted">Mulai = jam pelayan mulai membersihkan meja, Batas = jam paling lambat harus selesai. Contoh: Mulai 07:00, Batas 08:00. Jadwal yang lewat tengah malam juga bisa: Mulai 23:00, Batas 01:00 (01:00 dibaca sebagai jam 1 dini hari berikutnya).</p>
    @foreach (array_pad($c['cleaning'], 3, []) as $i => $w)
      <div class="cleanrow">
        <label>Nama <input name="cleaning[{{ $i }}][name]" value="{{ $w['name'] ?? '' }}" placeholder="Bersih pagi"></label>
        <label>Mulai <input type="time" name="cleaning[{{ $i }}][start]" value="{{ $w['start'] ?? '' }}"></label>
        <label>Batas <input type="time" name="cleaning[{{ $i }}][end]" value="{{ $w['end'] ?? '' }}"></label>
        <label>Min. meja (%) <input type="number" min="1" max="100" name="cleaning[{{ $i }}][min_percent]" value="{{ isset($w['min_ratio']) ? round($w['min_ratio'] * 100) : '' }}" placeholder="80"></label>
      </div>
    @endforeach
  </fieldset>
  @endif
  <p class="muted" @if ($c['location']) hidden @endif :hidden="loc">Pilih lokasi dulu, daftar fiturnya muncul di sini.</p>
  <p class="muted">Tampilan langsung berganti. Perhitungan di mesin berlaku setelah mesin CCTV ini dinyalakan ulang.</p>
  <div><button class="btn">Simpan pengaturan</button></div>
</form>
