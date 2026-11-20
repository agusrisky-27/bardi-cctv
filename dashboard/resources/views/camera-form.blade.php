{{-- Location + feature checklist of one CCTV. Only the chosen location's group is shown and submitted (see script in dashboard). --}}
<form method="post" action="{{ route('cameras.update', $c['id']) }}" class="camform" data-camform>
  @csrf @method('put')
  <label class="locpick">Lokasi CCTV {{ $c['id'] }}
    <select name="location" required data-locselect>
      <option value="" @selected(! $c['location'])>Pilih lokasi…</option>
      @foreach ($locations as $key => $label)<option value="{{ $key }}" @selected($c['location'] === $key)>{{ $label }}</option>@endforeach
    </select>
  </label>
  @foreach ($catalog as $loc => $features)
    <fieldset data-loc="{{ $loc }}" @if ($c['location'] !== $loc) hidden disabled @endif>
      <legend>Fitur {{ $locations[$loc] }}</legend>
      @foreach ($features as $code => $f)
        <label class="check">
          <input type="checkbox" name="features[]" value="{{ $code }}" @checked($c['location'] === $loc && in_array($code, $c['features'], true))>
          <span>{{ $f['label'] }}</span>
          @if ($f['show'] === 'laporan')<span class="tag">Di Laporan</span>@elseif ($f['show'] === 'segera')<span class="tag">Segera</span>@endif
        </label>
      @endforeach
    </fieldset>
  @endforeach
  <p class="muted pickhint" @if ($c['location']) hidden @endif>Pilih lokasi dulu, daftar fiturnya muncul di sini.</p>
  <p class="muted">Tampilan langsung berganti. Perhitungan di mesin berlaku setelah mesin CCTV ini dinyalakan ulang.</p>
  <div><button class="btn">Simpan pengaturan</button></div>
</form>
