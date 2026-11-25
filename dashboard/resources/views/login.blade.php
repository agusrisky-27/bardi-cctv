@extends('layout')
@section('title', 'Masuk · RCIS')
@push('head')
<style>
  .auth { min-height: 100vh; display: grid; place-items: center; padding: 24px 16px; }
  .authbox { width: 100%; max-width: 400px; display: grid; gap: 22px; }
  .authbrand { display: flex; align-items: center; gap: 12px; }
  .authbrand b { display: block; font-weight: 700; font-size: 17px; letter-spacing: .02em; line-height: 1.1; }
  .authbrand small { color: var(--ink-3); }
  .authform { display: grid; gap: 16px; padding: 28px; }
  .authform h1 { font-size: 20px; }
  .authform .note { margin-top: 6px; }
  .check { display: flex; gap: 8px; align-items: center; font-weight: 400; }
</style>
@endpush
@section('content')
<main class="auth">
  <div class="authbox">
    <div class="authbrand"><span class="mark" aria-hidden="true"></span><div><b>RCIS</b><small>Asisten manajer restoran</small></div></div>
    <form class="card authform" method="post" action="{{ route('login') }}">
      @csrf
      <div>
        <h1>Masuk</h1>
        <p class="note">Pantau meja, pelanggan, dan layanan restoran Anda.</p>
      </div>
      <label>Email <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
      <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
      <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
      @error('email')<p class="alert err">{{ $message }}</p>@enderror
      @error('throttle')<p class="alert err">{{ $message }}</p>@enderror
      <button class="btn" style="justify-content: center; padding: 11px">Masuk</button>
    </form>
    <p class="note" style="text-align: center">Tanpa pengenalan wajah. Video tidak disimpan.</p>
  </div>
</main>
@endsection
