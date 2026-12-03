<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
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
<style>
  /* Chrome is neutral graphite; colour is kept for meaning only:
     basil = free / ok, saffron = waiting, chili = late / problem, blue = eating / occupied. */
  :root {
    color-scheme: light;
    --bg: #f3f4f3; --surface: #ffffff; --surface-2: #f6f7f6; --line: #e1e4e2; --line-strong: #c9ceca;
    --ink: #1a1d1c; --ink-2: #4b5250; --ink-3: #737a78;
    --basil: #2f6b4f; --basil-soft: #e4efe8; --on-basil: #ffffff;
    --saffron: #9a6a0a; --saffron-soft: #f8eed6;
    --chili: #b63e2a; --chili-soft: #f7e2dc;
    --blue: #2f5f99; --blue-soft: #e2eaf4;
    --paper: #fcfcfb; --grid: #eceeed;
    /* chart series (identity, never status); checked colour-blind safe with the dataviz validator 2026-12-03 */
    --series-1: #257de0; --series-2: #f47230; --series-3: #00b894; --series-4: #f2a600;
    --ease: cubic-bezier(.2, .7, .2, 1);
  }
  @media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]) {
      color-scheme: dark;
      --bg: #0f1110; --surface: #161918; --surface-2: #1c201e; --line: #272c2a; --line-strong: #383f3c;
      --ink: #e6e9e7; --ink-2: #a9b0ad; --ink-3: #7d8582;
      --basil: #6db592; --basil-soft: #173226; --on-basil: #0c1210;
      --saffron: #e4b54c; --saffron-soft: #33290f;
      --chili: #ee7a62; --chili-soft: #3a1e18;
      --blue: #7ea8dc; --blue-soft: #182638;
      --paper: #1a1e1c; --grid: #222725;
      --series-1: #338ced; --series-2: #e76624; --series-3: #00a888; --series-4: #d28e05;
    }
  }
  :root[data-theme="dark"] {
    color-scheme: dark;
    --bg: #0f1110; --surface: #161918; --surface-2: #1c201e; --line: #272c2a; --line-strong: #383f3c;
    --ink: #e6e9e7; --ink-2: #a9b0ad; --ink-3: #7d8582;
    --basil: #6db592; --basil-soft: #173226; --on-basil: #0c1210;
    --saffron: #e4b54c; --saffron-soft: #33290f;
    --chili: #ee7a62; --chili-soft: #3a1e18;
    --blue: #7ea8dc; --blue-soft: #182638;
    --paper: #1a1e1c; --grid: #222725;
    --series-1: #338ced; --series-2: #e76624; --series-3: #00a888; --series-4: #d28e05;
  }

  * { box-sizing: border-box; }
  html { -webkit-text-size-adjust: 100%; }
  body { margin: 0; background: var(--bg); color: var(--ink); min-height: 100vh;
         font: 14.5px/1.5 "IBM Plex Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
         -webkit-font-smoothing: antialiased; }
  h1, h2, h3 { letter-spacing: -.01em; }
  h1 { font-size: 22px; line-height: 1.2; font-weight: 600; margin: 0; }
  h2 { font-size: 15px; line-height: 1.3; font-weight: 600; margin: 0; }
  h3 { font-size: 14px; font-weight: 600; margin: 0; }
  p { margin: 0; }
  a { color: inherit; }
  .i { width: 17px; height: 17px; flex: none; }
  .muted { color: var(--ink-3); }
  .note { color: var(--ink-3); font-size: 13px; }
  .num { font-variant-numeric: tabular-nums; }
  [hidden] { display: none !important; }
  :focus-visible { outline: 2px solid var(--basil); outline-offset: 2px; border-radius: 4px; }

  /* App shell: sidebar on wide screens, top bar on phones */
  .shell { display: grid; grid-template-columns: 216px minmax(0, 1fr); min-height: 100vh; }
  .side { position: sticky; top: 0; height: 100vh; display: flex; flex-direction: column; gap: 22px;
          padding: 18px 12px; border-right: 1px solid var(--line); background: var(--surface); }
  .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; padding: 2px 10px; }
  .mark { width: 22px; height: 22px; border-radius: 50%; border: 2px solid var(--ink); display: grid; place-items: center; flex: none; }
  .mark::after { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--basil); }
  .brand b { display: block; font-weight: 700; font-size: 15px; letter-spacing: .02em; line-height: 1.1; }
  .brand small { display: block; color: var(--ink-3); font-size: 11.5px; }
  .nav { display: grid; gap: 1px; }
  .nav a { position: relative; display: flex; align-items: center; gap: 10px; padding: 7px 10px; border-radius: 6px; text-decoration: none;
           color: var(--ink-2); font-weight: 500; transition: background-color .15s, color .15s; }
  .nav a:hover { background: var(--surface-2); color: var(--ink); }
  .nav a[aria-current="page"] { background: var(--surface-2); color: var(--ink); font-weight: 600; }
  .nav a[aria-current="page"]::before { content: ""; position: absolute; left: -12px; top: 7px; bottom: 7px; width: 3px;
                                        border-radius: 0 3px 3px 0; background: var(--basil); }
  .nav a[aria-current="page"] .i { color: var(--basil); }
  .side-foot { margin-top: auto; display: grid; gap: 10px; padding-top: 12px; border-top: 1px solid var(--line); }
  .me { display: flex; align-items: center; gap: 10px; padding: 0 6px; min-width: 0; }
  .avatar { width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; flex: none;
            background: var(--surface-2); border: 1px solid var(--line); font-weight: 600; font-size: 12px; }
  .me div { min-width: 0; }
  .me b { display: block; font-weight: 600; font-size: 13.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .me small { color: var(--ink-3); font-size: 12px; }
  .side-actions { display: flex; gap: 6px; }
  .ghostbtn { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 6px 8px;
              border-radius: 6px; border: 1px solid var(--line); background: var(--surface); color: var(--ink-2);
              font: inherit; font-size: 12.5px; font-weight: 500; cursor: pointer; }
  .ghostbtn:hover { color: var(--ink); border-color: var(--line-strong); }
  .ghostbtn .i { width: 15px; height: 15px; }
  .content { min-width: 0; }
  .page { max-width: 1240px; margin: 0 auto; padding: 28px 32px 48px; display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; }
  .pagehead { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px;
              padding-bottom: 18px; border-bottom: 1px solid var(--line); }
  .pagehead p { color: var(--ink-3); margin-top: 4px; font-size: 13.5px; }

  @media (max-width: 900px) {
    .shell { grid-template-columns: minmax(0, 1fr); }
    .side { position: sticky; z-index: 20; height: auto; flex-direction: row; flex-wrap: wrap; align-items: center;
            gap: 8px 14px; padding: 10px 16px; border-right: 0; border-bottom: 1px solid var(--line); }
    .brand { padding: 0; }
    .brand small { display: none; }
    .nav { display: flex; order: 3; width: 100%; min-width: 0; overflow-x: auto; scrollbar-width: none; }
    .nav a { padding: 6px 10px; white-space: nowrap; }
    .nav a[aria-current="page"]::before { left: 10px; right: 10px; top: auto; bottom: -5px; width: auto; height: 2px; border-radius: 2px; }
    .side-foot { margin: 0 0 0 auto; padding: 0; border: 0; display: flex; align-items: center; }
    .me div { display: none; }
    .ghostbtn span { display: none; }
    .page { padding: 18px 16px 40px; gap: 16px; }
    .pagehead { align-items: flex-start; }
    h1 { font-size: 20px; }
  }

  /* Shared pieces: flat panels, one border weight, no drop shadows */
  .panel { background: var(--surface); border: 1px solid var(--line); border-radius: 10px; padding: 18px; min-width: 0; }
  .panelhead { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 6px 16px; margin-bottom: 14px; }
  .panelhead p { color: var(--ink-3); font-size: 13px; margin-top: 2px; }
  .card { background: var(--surface); border: 1px solid var(--line); border-radius: 10px; padding: 22px; min-width: 0; }
  .card > h2 { margin-bottom: 14px; }
  .seg { display: inline-flex; gap: 2px; padding: 2px; border-radius: 8px; background: var(--surface-2); border: 1px solid var(--line);
         max-width: 100%; overflow-x: auto; }
  .seg button { border: 0; background: none; font: inherit; font-size: 13px; font-weight: 500; color: var(--ink-2);
                padding: 5px 12px; border-radius: 6px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 7px;
                transition: background-color .15s, color .15s; }
  .seg button:hover { color: var(--ink); }
  .seg button[aria-pressed="true"] { background: var(--surface); color: var(--ink); font-weight: 600; box-shadow: 0 0 0 1px var(--line-strong); }
  .tag { display: inline-flex; align-items: center; font-size: 11.5px; font-weight: 500; padding: 0 7px; border-radius: 4px;
         background: var(--surface-2); color: var(--ink-3); border: 1px solid var(--line); white-space: nowrap; line-height: 18px; }
  .tag.trial { background: var(--saffron-soft, #fff4e0); color: var(--saffron, #b7791f); }
  .btn { font: inherit; font-weight: 600; font-size: 13.5px; border: 1px solid transparent; border-radius: 7px; padding: 7px 14px; background: var(--ink);
         color: var(--surface); cursor: pointer; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; transition: opacity .15s; }
  .btn:hover { opacity: .86; }
  .btn:active { transform: translateY(1px); }
  .btn .i { width: 16px; height: 16px; }
  .btn.danger { background: var(--chili); color: #fff; }
  .btn.ghost { background: var(--surface); color: var(--ink); border-color: var(--line-strong); }
  .btn.small { padding: 5px 10px; font-size: 12.5px; }
  .alert { padding: 10px 14px; border-radius: 7px; font-size: 13.5px; border: 1px solid transparent; }
  .alert.ok { background: var(--basil-soft); color: var(--basil); border-color: color-mix(in srgb, var(--basil) 25%, transparent); }
  .alert.err { background: var(--chili-soft); color: var(--chili); border-color: color-mix(in srgb, var(--chili) 25%, transparent); }
  label { display: grid; gap: 6px; font-size: 13px; font-weight: 500; color: var(--ink-2); }
  input, select { font: inherit; color: var(--ink); background: var(--surface); border: 1px solid var(--line-strong);
                  border-radius: 7px; padding: 7px 10px; min-width: 0; }
  input:focus, select:focus { outline: none; border-color: var(--ink-2); box-shadow: 0 0 0 3px var(--grid); }
  input[type="checkbox"] { width: 15px; height: 15px; accent-color: var(--basil); padding: 0; }
  table { width: 100%; border-collapse: collapse; font-variant-numeric: tabular-nums; }
  th, td { text-align: left; padding: 9px 10px; border-bottom: 1px solid var(--line); vertical-align: middle; }
  th { color: var(--ink-3); font-weight: 500; font-size: 12.5px; }
  tbody tr:last-child td { border-bottom: 0; }
  .table-wrap { overflow-x: auto; margin: 0 -10px; }
  .tiles { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); }

  /* Big numbers: one style everywhere */
  .v { font-weight: 600; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }

  /* Page entrance: one short sequence when a page opens (children of .page get --n from the script below) */
  .page > * { animation: rise .45s var(--ease) both; animation-delay: calc(var(--n, 0) * 55ms); }
  @keyframes rise { from { opacity: 0; transform: translateY(6px); } }
  @media (prefers-reduced-motion: reduce) { * { transition: none !important; animation: none !important; } }
</style>
@stack('head')
</head>
<body>
@auth
<div class="shell">
  <aside class="side">
    <a class="brand" href="{{ route('dashboard') }}">
      <span class="mark" aria-hidden="true"></span>
      <span><b>RCIS</b><small>{{ config('rcis.demo') ? 'Mode demo: data video, bukan data asli' : 'Asisten manajer restoran' }}</small></span>
    </a>
    <nav class="nav" aria-label="Menu">
      <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>@include('icon', ['n' => 'home']) Beranda</a>
      <a href="{{ route('report') }}" @if (request()->routeIs('report')) aria-current="page" @endif>@include('icon', ['n' => 'report']) Laporan</a>
      <a href="{{ route('alerts') }}" @if (request()->routeIs('alerts')) aria-current="page" @endif>@include('icon', ['n' => 'alert']) Peringatan</a>
      @can('admin')<a href="{{ route('users.index') }}" @if (request()->routeIs('users.*')) aria-current="page" @endif>@include('icon', ['n' => 'users']) Akun</a>@endcan
    </nav>
    <div class="side-foot">
      <div class="me">
        <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
        <div><b>{{ auth()->user()->name }}</b><small>{{ \App\Models\User::ROLES[auth()->user()->role] ?? auth()->user()->role }}</small></div>
      </div>
      <div class="side-actions">
        <button class="ghostbtn" id="theme_btn" type="button">
          <span data-icon="dark">@include('icon', ['n' => 'moon'])</span><span data-icon="light">@include('icon', ['n' => 'sun'])</span>
          <span id="theme_label">Tema</span>
        </button>
        <form method="post" action="{{ route('logout') }}" style="display: contents">@csrf
          <button class="ghostbtn" title="Keluar">@include('icon', ['n' => 'out'])<span>Keluar</span></button>
        </form>
      </div>
    </div>
  </aside>
  <div class="content">@yield('content')</div>
</div>
@else
@yield('content')
@endauth
<script>
  document.querySelectorAll('.page > *').forEach((el, i) => el.style.setProperty('--n', Math.min(i, 8)));
  // Theme button: light <-> dark. The icon shows the theme you switch TO. Pages listen for 'themechange'.
  (() => {
    const btn = document.getElementById('theme_btn'), root = document.documentElement;
    if (!btn) return;
    const paint = () => {
      const dark = root.dataset.theme === 'dark';
      btn.querySelectorAll('[data-icon]').forEach(s => s.hidden = s.dataset.icon !== (dark ? 'light' : 'dark'));
      document.getElementById('theme_label').textContent = dark ? 'Terang' : 'Gelap';
      btn.title = btn.ariaLabel = dark ? 'Ganti ke tema terang' : 'Ganti ke tema gelap';
    };
    btn.addEventListener('click', () => {
      root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem('rcis-theme', root.dataset.theme); } catch (e) {}
      paint(); dispatchEvent(new Event('themechange'));
    });
    paint();
  })();
</script>
@stack('scripts')
</body>
</html>
