@extends('layout')
@section('title', 'Akun · RCIS')
@section('content')
<main class="page">
  <div class="pagehead">
    <div>
      <h1 class="flex items-center gap-2.5 text-[24px] font-semibold lg:text-[26px]"><span class="text-basil [&_.i]:size-6">@include('icon', ['n' => 'users'])</span>Akun</h1>
      <p>Admin melihat semua dan mengatur akun. Petugas hanya melihat Beranda, Laporan, dan Peringatan.</p>
    </div>
  </div>
  @if (session('status'))<p class="alert ok">{{ session('status') }}</p>@endif
  @if ($errors->any())<p class="alert err">{{ $errors->first() }}</p>@endif

  <section class="panel">
    <div class="panelhead"><h2>Tambah akun</h2></div>
    <form method="post" action="{{ route('users.store') }}" class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
      @csrf
      <label>Nama <input name="name" value="{{ old('name') }}" required></label>
      <label>Email <input type="email" name="email" value="{{ old('email') }}" required></label>
      <label>Password (min. 8 karakter) <input type="password" name="password" required autocomplete="new-password"></label>
      <label>Peran
        <select name="role">@foreach ($roles as $key => $label)<option value="{{ $key }}" @selected(old('role', 'petugas') === $key)>{{ $label }}</option>@endforeach</select>
      </label>
      <button class="btn justify-center">Tambah akun</button>
    </form>
  </section>

  <section class="panel !p-0">
    <div class="panelhead !mb-0 border-b border-line px-[18px] py-3.5"><h2>Daftar akun</h2><p>{{ count($users) }} akun</p></div>
    <ul class="m-0 list-none divide-y divide-line p-0">
    @foreach ($users as $user)
      {{-- one row per account; "Ubah" opens the role / password form in place (Alpine) --}}
      <li class="grid gap-3 px-[18px] py-3.5" x-data="{ edit: false }">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
          <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
          <div class="min-w-0 flex-1">
            <b class="font-semibold">{{ $user->name }}</b>@if ($user->is(auth()->user())) <span class="tag">Anda</span>@endif
            <small class="block truncate text-ink-3">{{ $user->email }}</small>
          </div>
          <span class="tag {{ $user->role === 'admin' ? '!bg-basil-soft !text-basil' : '' }}">{{ $roles[$user->role] ?? $user->role }}</span>
          <button type="button" class="btn small ghost" @click="edit = !edit" :aria-expanded="edit">Ubah</button>
          @unless ($user->is(auth()->user()))
            <form method="post" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Hapus akun {{ $user->email }}?')">
              @csrf @method('delete')<button class="btn small danger">Hapus</button>
            </form>
          @endunless
        </div>
        <form method="post" action="{{ route('users.update', $user) }}" x-show="edit" x-cloak
              class="grid items-end gap-2.5 rounded-lg bg-surface-2 p-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)_auto]">
          @csrf @method('put')
          <label>Peran <select name="role" aria-label="Peran {{ $user->name }}">@foreach ($roles as $key => $label)<option value="{{ $key }}" @selected($user->role === $key)>{{ $label }}</option>@endforeach</select></label>
          <label>Password baru <input type="password" name="password" placeholder="Kosongkan jika tetap" autocomplete="new-password" aria-label="Password baru {{ $user->name }}"></label>
          <button class="btn small justify-center">Simpan</button>
        </form>
      </li>
    @endforeach
    </ul>
  </section>
</main>
@endsection
