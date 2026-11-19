<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'CCTV Analitik')</title>
<script>
  // Theme before first paint (no flash). Stored per browser: 'light' | 'dark'; missing = follow the system.
  try { const t = localStorage.getItem('rcis-theme'); if (t) document.documentElement.dataset.theme = t; } catch (e) {}
</script>
<style>
  :root {
    color-scheme: light;
    --bg: #f4f5f7; --surface-1: #ffffff; --surface-2: #f1f3f6; --border: #e4e7ec;
    --text-primary: #0f172a; --text-secondary: #475569; --text-muted: #64748b;
    --grid: #eceef2; --series-1: #2a78d6; --series-2: #eb6834; --neutral: #a9a8a2;
    --accent: #4f46e5; --accent-soft: #eef0fe; --on-accent: #ffffff;
    --live: #d03b3b; --live-soft: #fdecec; --ok: #2f8a4a; --ok-soft: #e8f5ec; --warn: #b26a00; --warn-soft: #fdf1dc;
    --shadow: 0 1px 2px rgb(15 23 42 / .04), 0 4px 16px rgb(15 23 42 / .05);
  }
  @media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]) {
      color-scheme: dark;
      --bg: #0b0d12; --surface-1: #141821; --surface-2: #1b2030; --border: #262c3a;
      --text-primary: #e8eaf0; --text-secondary: #aab2c5; --text-muted: #7c859b;
      --grid: #232838; --series-1: #3987e5; --series-2: #d95926; --neutral: #6f6e69;
      --accent: #818cf8; --accent-soft: #23264a; --on-accent: #0b0d12;
      --live: #ef5f5f; --live-soft: #3a1c1f; --ok: #4caf6a; --ok-soft: #173023; --warn: #f0b33a; --warn-soft: #3a2c12;
      --shadow: 0 1px 2px rgb(0 0 0 / .3), 0 8px 24px rgb(0 0 0 / .25);
    }
  }
  :root[data-theme="dark"] {
    color-scheme: dark;
    --bg: #0b0d12; --surface-1: #141821; --surface-2: #1b2030; --border: #262c3a;
    --text-primary: #e8eaf0; --text-secondary: #aab2c5; --text-muted: #7c859b;
    --grid: #232838; --series-1: #3987e5; --series-2: #d95926; --neutral: #6f6e69;
    --accent: #818cf8; --accent-soft: #23264a; --on-accent: #0b0d12;
    --live: #ef5f5f; --live-soft: #3a1c1f; --ok: #4caf6a; --ok-soft: #173023; --warn: #f0b33a; --warn-soft: #3a2c12;
    --shadow: 0 1px 2px rgb(0 0 0 / .3), 0 8px 24px rgb(0 0 0 / .25);
  }
  * { box-sizing: border-box; }
  body { margin: 0; background: var(--bg); color: var(--text-primary); min-height: 100vh;
         font: 14px/1.5 -apple-system, BlinkMacSystemFont, "SF Pro Text", "Segoe UI", Roboto, sans-serif;
         -webkit-font-smoothing: antialiased; transition: background-color .2s, color .2s; }
  code { font: 12px ui-monospace, SFMono-Regular, Menlo, monospace; background: var(--surface-2);
         padding: 1px 5px; border-radius: 4px; }

  .topbar { position: sticky; top: 0; z-index: 10; background: color-mix(in srgb, var(--surface-1) 85%, transparent);
            backdrop-filter: saturate(1.4) blur(10px); -webkit-backdrop-filter: saturate(1.4) blur(10px);
            border-bottom: 1px solid var(--border); }
  .topbar-in { max-width: 1280px; margin: 0 auto; padding: 10px 16px; display: flex; flex-wrap: wrap;
               gap: 10px 16px; align-items: center; justify-content: space-between; }
  .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: inherit; }
  .logo { width: 32px; height: 32px; border-radius: 9px; display: grid; place-items: center; flex: none;
          background: linear-gradient(135deg, var(--accent), var(--series-1)); color: #fff; }
  .brand b { display: block; font-size: 15px; letter-spacing: -.01em; }
  .brand small { display: block; color: var(--text-muted); font-size: 12px; margin-top: -2px; }
  nav { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
  .navlink { color: var(--text-secondary); text-decoration: none; padding: 6px 12px; border-radius: 8px; font-weight: 500; }
  .navlink:hover { background: var(--surface-2); color: var(--text-primary); }
  .navlink[aria-current="page"] { background: var(--accent-soft); color: var(--accent); }
  .who { display: flex; align-items: center; gap: 8px; color: var(--text-secondary); font-size: 13px; padding: 0 4px; }
  .avatar { width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; font-weight: 600;
            font-size: 12px; background: var(--surface-2); color: var(--text-primary); border: 1px solid var(--border); }
  .badge { font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 999px;
           background: var(--accent-soft); color: var(--accent); }
  .iconbtn { width: 34px; height: 34px; display: grid; place-items: center; border-radius: 8px; cursor: pointer;
             background: var(--surface-1); border: 1px solid var(--border); color: var(--text-secondary); }
  .iconbtn:hover { color: var(--text-primary); background: var(--surface-2); }
  .iconbtn svg { width: 17px; height: 17px; }
  .link { color: var(--text-secondary); background: none; border: 0; font: inherit; cursor: pointer; padding: 6px 10px; border-radius: 8px; }
  .link:hover { background: var(--surface-2); color: var(--live); }

  main { max-width: 1280px; margin: 0 auto; padding: 20px 16px 40px; display: grid; gap: 16px; }
  h1 { font-size: 20px; margin: 0; letter-spacing: -.02em; }
  h2 { font-size: 13px; font-weight: 600; color: var(--text-secondary); margin: 0 0 12px;
       display: flex; align-items: center; gap: 8px; }
  .card { background: var(--surface-1); border: 1px solid var(--border); border-radius: 14px; padding: 18px;
          min-width: 0; box-shadow: var(--shadow); }
  .grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(min(340px, 100%), 1fr)); }
  .tiles { display: grid; gap: 10px; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); }
  .tile { background: var(--surface-2); border-radius: 10px; padding: 14px; border: 1px solid transparent; }
  .tile .v { font-size: 28px; font-weight: 700; letter-spacing: -.02em; font-variant-numeric: tabular-nums; line-height: 1.15; }
  .tile .l { color: var(--text-secondary); font-size: 12px; margin-top: 4px; }
  .note { color: var(--text-muted); font-size: 12px; margin: 10px 0 0; }
  .err { color: var(--live); }
  .ok { color: var(--ok); }
  .alert { padding: 10px 14px; border-radius: 10px; margin: 0; }
  .alert.ok { background: var(--ok-soft); }
  .alert.err { background: var(--live-soft); }
  table { width: 100%; border-collapse: collapse; font-variant-numeric: tabular-nums; }
  th, td { text-align: left; padding: 9px 8px; border-bottom: 1px solid var(--border); vertical-align: middle; }
  th { color: var(--text-muted); font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; }
  tbody tr:last-child td { border-bottom: 0; }
  tbody tr:hover td { background: var(--surface-2); }
  .table-wrap { overflow-x: auto; margin: 0 -8px; padding: 0 8px; }
  label { display: grid; gap: 6px; font-size: 12px; font-weight: 500; color: var(--text-secondary); }
  input, select { font: inherit; color: var(--text-primary); background: var(--surface-1); border: 1px solid var(--border);
                  border-radius: 8px; padding: 9px 11px; min-width: 0; transition: border-color .15s, box-shadow .15s; }
  input:focus, select:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-soft); }
  input[type="checkbox"] { width: 16px; height: 16px; accent-color: var(--accent); padding: 0; }
  .btn { font: inherit; font-weight: 600; border: 0; border-radius: 8px; padding: 9px 16px; background: var(--accent);
         color: var(--on-accent); cursor: pointer; display: inline-flex; align-items: center; gap: 8px;
         text-decoration: none; transition: filter .15s, transform .05s; }
  .btn:hover { filter: brightness(1.08); }
  .btn:active { transform: translateY(1px); }
  .btn.danger { background: var(--live); color: #fff; }
  .btn.ghost { background: var(--surface-1); color: var(--text-primary); border: 1px solid var(--border); }
  .btn.small { padding: 6px 11px; font-size: 12px; }
  .btn svg { width: 16px; height: 16px; }
  :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
  @media (prefers-reduced-motion: reduce) { * { transition: none !important; animation: none !important; } }
</style>
@stack('head')
</head>
<body>
<header class="topbar">
  <div class="topbar-in">
    <a class="brand" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
      <span class="logo" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h13l5 3-5 3H3z"/><path d="M7 13v6"/><path d="M4 19h6"/></svg>
      </span>
      <span><b>RCIS</b><small>CCTV Analitik Restoran</small></span>
    </a>
    <nav>
      @auth
        <a class="navlink" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
        @can('admin')<a class="navlink" href="{{ route('users.index') }}" @if (request()->routeIs('users.*')) aria-current="page" @endif>Kelola akun</a>@endcan
        <span class="who">
          <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
          {{ auth()->user()->name }}
          <span class="badge">{{ \App\Models\User::ROLES[auth()->user()->role] ?? auth()->user()->role }}</span>
        </span>
      @endauth
      <button class="iconbtn" id="theme_btn" type="button" aria-label="Ganti tema" title="Tema">
        <svg data-icon="system" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
        <svg data-icon="light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        <svg data-icon="dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
      </button>
      @auth
        <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Keluar</button></form>
      @endauth
    </nav>
  </div>
</header>
@yield('content')
<script>
  // Theme button cycles Sistem -> Terang -> Gelap. Pages listen for 'themechange' (charts read colors from CSS).
  (() => {
    const order = ['system', 'light', 'dark'], names = {system: 'Sistem', light: 'Terang', dark: 'Gelap'};
    const btn = document.getElementById('theme_btn'), root = document.documentElement;
    const current = () => root.dataset.theme || 'system';
    const paint = () => {
      btn.querySelectorAll('svg').forEach(s => s.style.display = s.dataset.icon === current() ? '' : 'none');
      btn.title = btn.ariaLabel = `Tema: ${names[current()]} (klik untuk ganti)`;
    };
    btn.addEventListener('click', () => {
      const next = order[(order.indexOf(current()) + 1) % order.length];
      if (next === 'system') delete root.dataset.theme; else root.dataset.theme = next;
      try { next === 'system' ? localStorage.removeItem('rcis-theme') : localStorage.setItem('rcis-theme', next); } catch (e) {}
      paint(); dispatchEvent(new Event('themechange'));
    });
    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => current() === 'system' && dispatchEvent(new Event('themechange')));
    paint();
  })();
</script>
@stack('scripts')
</body>
</html>
