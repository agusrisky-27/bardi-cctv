@extends('layout')
@section('title', 'Akun · RCIS')
@push('head')
<style>
  .addform { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); align-items: end; }
  .rowform { display: flex; gap: 6px; flex-wrap: wrap; }
  .rowform input { width: 190px; }
  td small { display: block; color: var(--ink-3); }
</style>
@endpush
@section('content')
<main class="page">
  <div class="pagehead">
    <div>
      <h1>Akun</h1>
      <p>Admin melihat semua dan mengatur akun. Petugas hanya melihat Beranda, Laporan, dan Peringatan.</p>
    </div>
  </div>
  @if (session('status'))<p class="alert ok">{{ session('status') }}</p>@endif
  @if ($errors->any())<p class="alert err">{{ $errors->first() }}</p>@endif

  <section class="panel">
    <div class="panelhead"><h2>Tambah akun</h2></div>
    <form method="post" action="{{ route('users.store') }}" class="addform">
      @csrf
      <label>Nama <input name="name" value="{{ old('name') }}" required></label>
      <label>Email <input type="email" name="email" value="{{ old('email') }}" required></label>
      <label>Password (min. 8 karakter) <input type="password" name="password" required autocomplete="new-password"></label>
      <label>Peran
        <select name="role">@foreach ($roles as $key => $label)<option value="{{ $key }}" @selected(old('role', 'petugas') === $key)>{{ $label }}</option>@endforeach</select>
      </label>
      <button class="btn" style="justify-content: center">Tambah akun</button>
    </form>
  </section>

  <section class="panel">
    <div class="panelhead"><h2>Daftar akun</h2></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Nama</th><th>Peran dan password baru</th><th></th></tr></thead>
      <tbody>
      @foreach ($users as $user)
        <tr>
          <td>{{ $user->name }}<small>{{ $user->email }}</small></td>
          <td>
            <form method="post" action="{{ route('users.update', $user) }}" class="rowform">
              @csrf @method('put')
              <select name="role" aria-label="Peran {{ $user->name }}">@foreach ($roles as $key => $label)<option value="{{ $key }}" @selected($user->role === $key)>{{ $label }}</option>@endforeach</select>
              <input type="password" name="password" placeholder="Kosongkan jika tetap" autocomplete="new-password" aria-label="Password baru {{ $user->name }}">
              <button class="btn small ghost">Simpan</button>
            </form>
          </td>
          <td style="text-align: right">
            @unless ($user->is(auth()->user()))
              <form method="post" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Hapus akun {{ $user->email }}?')">
                @csrf @method('delete')<button class="btn small danger">Hapus</button>
              </form>
            @endunless
          </td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  </section>
</main>
@endsection
