@extends('layout')
@section('title', 'Masuk · CCTV Analitik')
@section('content')
<main style="max-width: 400px; padding-top: 10vh">
  <form class="card" method="post" action="{{ route('login') }}" style="display: grid; gap: 14px; padding: 28px">
    @csrf
    <div>
      <h1>Masuk</h1>
      <p class="note" style="margin-top: 4px">Dashboard analitik CCTV restoran. Data anonim, tanpa pengenalan wajah.</p>
    </div>
    <label>Email <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
    <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
    <label style="display: flex; gap: 8px; align-items: center; font-weight: 400"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
    @error('email')<p class="alert err">{{ $message }}</p>@enderror
    @error('throttle')<p class="alert err">{{ $message }}</p>@enderror
    <button class="btn" style="justify-content: center; padding: 11px">Masuk</button>
  </form>
</main>
@endsection
