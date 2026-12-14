<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#161918">
<title>@yield('title', 'RCIS')</title>
<script>
  // Theme before first paint (no flash): saved choice, else the system's. Only 'light' | 'dark'.
  (() => {
    let t = null;
    try { t = localStorage.getItem('rcis-theme'); } catch (e) {}
    if (t !== 'light' && t !== 'dark') t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    document.documentElement.dataset.theme = t;
  })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
{{-- built by `npm run css` from resources/css/app.css; ?v = file time so phones never keep an old copy --}}
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
<script defer src="{{ asset('js/alpine.min.js') }}"></script>
@stack('head')
</head>
<body class="bg-bg text-ink">
@auth
@php
  $navLocs = \App\Http\Controllers\DashboardController::navLocations();
  $locNames = config('rcis.locations');
  $onBeranda = request()->routeIs('dashboard', 'beranda');
  $hereLoc = $location ?? null;  // set by the Beranda page
  $navMain = [
    ['dashboard', 'home', 'Beranda', $onBeranda],
    ['report', 'report', 'Laporan', request()->routeIs('report')],
    ['alerts', 'alert', 'Peringatan', request()->routeIs('alerts')],
  ];
  if (auth()->user()->can('admin')) $navMain[] = ['users.index', 'users', 'Akun', request()->routeIs('users.*')];
@endphp
<div class="lg:grid lg:min-h-screen lg:grid-cols-[232px_minmax(0,1fr)]">
  {{-- Laptop: sidebar --}}
  <aside class="sticky top-0 hidden h-screen flex-col gap-6 border-r border-line bg-surface px-3 py-5 lg:flex">
    <a class="brand" href="{{ route('dashboard') }}">
      <span class="mark" aria-hidden="true"></span>
      <span><b>RCIS</b><small>{{ config('rcis.demo') ? 'Mode demo: data video, bukan data asli' : 'Asisten manajer restoran' }}</small></span>
    </a>
    <nav class="grid gap-0.5" aria-label="Menu">
      @foreach ($navMain as [$route, $icon, $label, $here])
        <a href="{{ route($route) }}" @if ($here) aria-current="page" @endif
           class="group relative flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium text-ink-2 no-underline transition-colors hover:bg-surface-2 hover:text-ink aria-[current=page]:bg-surface-2 aria-[current=page]:font-semibold aria-[current=page]:text-ink">
          <span class="text-ink-3 group-aria-[current=page]:text-basil">@include('icon', ['n' => $icon])</span>{{ $label }}
        </a>
        @if ($route === 'dashboard')
          <div class="mb-1 ml-[18px] grid gap-0.5 border-l border-line pl-2.5">
            @foreach ($navLocs as $loc)
              <a href="{{ route('beranda', str_replace('_', '-', $loc)) }}" @if ($onBeranda && $hereLoc === $loc) aria-current="page" @endif
                 class="flex items-center gap-2 rounded-md px-2 py-1.5 text-[13.5px] text-ink-3 no-underline hover:bg-surface-2 hover:text-ink aria-[current=page]:bg-basil-soft aria-[current=page]:font-semibold aria-[current=page]:text-basil">
                {{ $locNames[$loc] }}
              </a>
            @endforeach
          </div>
        @endif
      @endforeach
    </nav>
    <div class="mt-auto grid gap-2.5 border-t border-line pt-3">
      <div class="me">
        <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
        <div><b>{{ auth()->user()->name }}</b><small>{{ \App\Models\User::ROLES[auth()->user()->role] ?? auth()->user()->role }}</small></div>
      </div>
      <div class="flex gap-1.5">
        <button class="ghostbtn" type="button" data-theme-btn>
          <span data-icon="dark">@include('icon', ['n' => 'moon'])</span><span data-icon="light">@include('icon', ['n' => 'sun'])</span>
          <span data-theme-label>Tema</span>
        </button>
        <form method="post" action="{{ route('logout') }}" class="contents">@csrf
          <button class="ghostbtn" title="Keluar">@include('icon', ['n' => 'out'])<span>Keluar</span></button>
        </form>
      </div>
    </div>
  </aside>

  {{-- HP: bilah atas --}}
  <header class="sticky top-0 z-30 flex h-14 items-center justify-between gap-3 border-b border-line bg-surface px-4 lg:hidden">
    <a class="brand !p-0" href="{{ route('dashboard') }}"><span class="mark" aria-hidden="true"></span><span><b>RCIS</b></span></a>
    <div class="flex items-center gap-1.5">
      <button class="ghostbtn !flex-none !p-2" type="button" data-theme-btn>
        <span data-icon="dark">@include('icon', ['n' => 'moon'])</span><span data-icon="light">@include('icon', ['n' => 'sun'])</span>
        <span class="sr-only" data-theme-label>Tema</span>
      </button>
      <form method="post" action="{{ route('logout') }}" class="contents">@csrf
        <button class="ghostbtn !flex-none !p-2" title="Keluar ({{ auth()->user()->name }})">@include('icon', ['n' => 'out'])<span class="sr-only">Keluar</span></button>
      </form>
    </div>
  </header>

  <div class="min-w-0 pb-[calc(64px+env(safe-area-inset-bottom))] lg:pb-0">@yield('content')</div>

  {{-- HP: menu bawah, terjangkau jempol --}}
  <nav aria-label="Menu" class="fixed inset-x-0 bottom-0 z-30 grid border-t border-line bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden"
       style="grid-template-columns: repeat({{ count($navMain) }}, minmax(0, 1fr))">
    @foreach ($navMain as [$route, $icon, $label, $here])
      <a href="{{ route($route) }}" @if ($here) aria-current="page" @endif
         class="relative flex h-16 flex-col items-center justify-center gap-1 text-[11.5px] font-medium text-ink-3 no-underline aria-[current=page]:font-semibold aria-[current=page]:text-basil">
        @if ($here)<span class="absolute inset-x-6 top-0 h-0.5 rounded-b bg-basil" aria-hidden="true"></span>@endif
        @include('icon', ['n' => $icon]){{ $label }}
      </a>
    @endforeach
  </nav>
</div>
@else
@yield('content')
@endauth
<script>
  document.querySelectorAll('.page > *').forEach((el, i) => el.style.setProperty('--n', Math.min(i, 8)));
  // Theme buttons (sidebar + phone bar): light <-> dark. The icon shows the theme you switch TO. Pages listen for 'themechange'.
  (() => {
    const btns = document.querySelectorAll('[data-theme-btn]'), root = document.documentElement;
    const paint = () => {
      const dark = root.dataset.theme === 'dark';
      btns.forEach(btn => {
        btn.querySelectorAll('[data-icon]').forEach(s => s.hidden = s.dataset.icon !== (dark ? 'light' : 'dark'));
        btn.querySelector('[data-theme-label]').textContent = dark ? 'Terang' : 'Gelap';
        btn.title = btn.ariaLabel = dark ? 'Ganti ke tema terang' : 'Ganti ke tema gelap';
      });
    };
    btns.forEach(btn => btn.addEventListener('click', () => {
      root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem('rcis-theme', root.dataset.theme); } catch (e) {}
      paint(); dispatchEvent(new Event('themechange'));
    }));
    paint();
  })();
</script>
@stack('scripts')
</body>
</html>
