@extends('layout')
@section('title', 'Masuk · RCIS')
@section('content')
<main class="grid min-h-screen place-items-center px-4 py-8">
  <div class="grid w-full max-w-[400px] gap-6">
    <div class="flex items-center gap-3">
      <span class="mark !size-7" aria-hidden="true"></span>
      <div><b class="block text-[17px] font-bold leading-tight tracking-wide">RCIS</b><small class="text-ink-3">Asisten manajer restoran</small></div>
    </div>
    <form class="grid gap-4 rounded-xl border border-line bg-surface p-6 sm:p-7" method="post" action="{{ route('login') }}">
      @csrf
      <div>
        <h1 class="text-[22px] font-semibold">Masuk</h1>
        <p class="note mt-1.5">Pantau meja, pelanggan, dan layanan restoran Anda.</p>
      </div>
      <label>Email <input class="py-2.5" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
      <label>Password <input class="py-2.5" type="password" name="password" required autocomplete="current-password"></label>
      <label class="!flex items-center gap-2 font-normal"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
      @error('email')<p class="alert err">{{ $message }}</p>@enderror
      @error('throttle')<p class="alert err">{{ $message }}</p>@enderror
      <button class="btn justify-center !py-3 text-[15px]">Masuk</button>
    </form>
    <p class="privacy justify-center">@include('icon', ['n' => 'lock']) Tanpa pengenalan wajah. Video tidak disimpan.</p>
  </div>
</main>
@endsection
