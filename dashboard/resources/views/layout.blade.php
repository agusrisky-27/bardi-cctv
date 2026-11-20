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
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,650;12..96,750&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  /* Palette: basil (calm / free), saffron (waiting), chili (late / problem), indigo-blue (eating). */
  :root {
    color-scheme: light;
    --bg: #edf0ec; --surface: #ffffff; --surface-2: #f4f6f3; --line: #dbe1db; --line-strong: #c6cec6;
    --ink: #16211c; --ink-2: #48544e; --ink-3: #6f7a74;
    --basil: #2c6a4d; --basil-soft: #e1eee6; --on-basil: #ffffff;
    --saffron: #a46f06; --saffron-soft: #faefd2;
    --chili: #bb3d27; --chili-soft: #f8e1db;
    --blue: #2e5f9c; --blue-soft: #e1eaf5;
    --paper: #fffdf8; --grid: #e6eae6;
    --lift: 0 1px 0 rgb(22 33 28 / .04), 0 6px 20px -12px rgb(22 33 28 / .18);
  }
  @media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]) {
      color-scheme: dark;
      --bg: #0e1311; --surface: #151b18; --surface-2: #1b2320; --line: #26302b; --line-strong: #34403a;
      --ink: #e5ebe7; --ink-2: #a8b4ad; --ink-3: #7c8882;
      --basil: #6ab892; --basil-soft: #173226; --on-basil: #0b120f;
      --saffron: #eebd4b; --saffron-soft: #33280f;
      --chili: #f1765d; --chili-soft: #3b1d17;
      --blue: #79a7e0; --blue-soft: #172638;
      --paper: #1d2420; --grid: #222b27;
      --lift: 0 1px 0 rgb(0 0 0 / .3), 0 10px 26px -14px rgb(0 0 0 / .7);
    }
  }
  :root[data-theme="dark"] {
    color-scheme: dark;
    --bg: #0e1311; --surface: #151b18; --surface-2: #1b2320; --line: #26302b; --line-strong: #34403a;
    --ink: #e5ebe7; --ink-2: #a8b4ad; --ink-3: #7c8882;
    --basil: #6ab892; --basil-soft: #173226; --on-basil: #0b120f;
    --saffron: #eebd4b; --saffron-soft: #33280f;
    --chili: #f1765d; --chili-soft: #3b1d17;
    --blue: #79a7e0; --blue-soft: #172638;
    --paper: #1d2420; --grid: #222b27;
    --lift: 0 1px 0 rgb(0 0 0 / .3), 0 10px 26px -14px rgb(0 0 0 / .7);
  }

  * { box-sizing: border-box; }
  html { -webkit-text-size-adjust: 100%; }
  body { margin: 0; background: var(--bg); color: var(--ink); min-height: 100vh;
         font: 15px/1.55 "Instrument Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
         -webkit-font-smoothing: antialiased; }
  h1, h2, h3, .display { font-family: "Bricolage Grotesque", "Instrument Sans", sans-serif; letter-spacing: -.015em; }
  h1 { font-size: 30px; line-height: 1.1; font-weight: 750; margin: 0; }
  h2 { font-size: 17px; line-height: 1.3; font-weight: 650; margin: 0; }
  h3 { font-size: 15px; font-weight: 650; margin: 0; }
  p { margin: 0; }
  a { color: inherit; }
  .i { width: 18px; height: 18px; flex: none; }
  .muted { color: var(--ink-3); }
  .note { color: var(--ink-3); font-size: 13px; }
  .num { font-variant-numeric: tabular-nums; }
  [hidden] { display: none !important; }
  :focus-visible { outline: 2px solid var(--basil); outline-offset: 2px; border-radius: 6px; }

  /* App shell: sidebar on wide screens, top bar on phones */
  .shell { display: grid; grid-template-columns: 236px minmax(0, 1fr); min-height: 100vh; }
  .side { position: sticky; top: 0; height: 100vh; display: flex; flex-direction: column; gap: 28px;
          padding: 22px 16px; border-right: 1px solid var(--line); background: var(--surface); }
  .brand { display: flex; align-items: center; gap: 11px; text-decoration: none; padding: 0 8px; }
  .mark { width: 34px; height: 34px; border-radius: 10px; background: var(--basil); color: var(--on-basil);
          display: grid; place-items: center; font: 750 17px/1 "Bricolage Grotesque", sans-serif; flex: none; }
  .brand b { display: block; font: 750 17px/1.1 "Bricolage Grotesque", sans-serif; }
  .brand small { display: block; color: var(--ink-3); font-size: 12px; }
  .nav { display: grid; gap: 2px; }
  .nav a { display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 9px; text-decoration: none;
           color: var(--ink-2); font-weight: 500; }
  .nav a:hover { background: var(--surface-2); color: var(--ink); }
  .nav a[aria-current="page"] { background: var(--basil-soft); color: var(--basil); font-weight: 600; }
  .side-foot { margin-top: auto; display: grid; gap: 10px; padding-top: 14px; border-top: 1px solid var(--line); }
  .me { display: flex; align-items: center; gap: 10px; padding: 0 6px; min-width: 0; }
  .avatar { width: 32px; height: 32px; border-radius: 50%; display: grid; place-items: center; flex: none;
            background: var(--surface-2); border: 1px solid var(--line); font-weight: 600; font-size: 13px; }
  .me div { min-width: 0; }
  .me b { display: block; font-weight: 600; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .me small { color: var(--ink-3); font-size: 12px; }
  .side-actions { display: flex; gap: 6px; }
  .ghostbtn { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 8px 10px;
              border-radius: 9px; border: 1px solid var(--line); background: var(--surface); color: var(--ink-2);
              font: inherit; font-size: 13px; font-weight: 500; cursor: pointer; }
  .ghostbtn:hover { color: var(--ink); border-color: var(--line-strong); }
  .ghostbtn .i { width: 16px; height: 16px; }
  .content { min-width: 0; }
  .page { max-width: 1240px; margin: 0 auto; padding: 32px 32px 48px; display: grid; gap: 24px; }
  .pagehead { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px; }
  .pagehead p { color: var(--ink-3); margin-top: 6px; }

  @media (max-width: 900px) {
    .shell { grid-template-columns: 1fr; }
    .side { position: sticky; z-index: 20; height: auto; flex-direction: row; flex-wrap: wrap; align-items: center;
            gap: 10px 14px; padding: 10px 16px; border-right: 0; border-bottom: 1px solid var(--line); }
    .brand small { display: none; }
    .nav { display: flex; order: 3; width: 100%; overflow-x: auto; }
    .nav a { padding: 7px 10px; white-space: nowrap; }
    .side-foot { margin: 0 0 0 auto; padding: 0; border: 0; display: flex; align-items: center; }
    .me div { display: none; }
    .ghostbtn span { display: none; }
    .page { padding: 20px 16px 40px; gap: 18px; }
    h1 { font-size: 25px; }
  }

  /* Shared pieces */
  .panel { background: var(--surface); border: 1px solid var(--line); border-radius: 16px; padding: 20px; min-width: 0; box-shadow: var(--lift); }
  .panelhead { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px 16px; margin-bottom: 16px; }
  .panelhead p { color: var(--ink-3); font-size: 13px; margin-top: 2px; }
  .card { background: var(--surface); border: 1px solid var(--line); border-radius: 16px; padding: 22px; min-width: 0; box-shadow: var(--lift); }
  .card > h2 { margin-bottom: 14px; }
  .seg { display: inline-flex; gap: 2px; padding: 3px; border-radius: 11px; background: var(--surface-2); border: 1px solid var(--line);
         max-width: 100%; overflow-x: auto; }
  .seg button { border: 0; background: none; font: inherit; font-size: 13.5px; font-weight: 500; color: var(--ink-2);
                padding: 6px 13px; border-radius: 8px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 7px; }
  .seg button:hover { color: var(--ink); }
  .seg button[aria-pressed="true"] { background: var(--surface); color: var(--ink); font-weight: 600; box-shadow: 0 1px 2px rgb(0 0 0 / .12); }
  .tag { display: inline-flex; align-items: center; font-size: 11.5px; font-weight: 600; padding: 1px 8px; border-radius: 999px;
         background: var(--surface-2); color: var(--ink-3); border: 1px solid var(--line); white-space: nowrap; }
  .btn { font: inherit; font-weight: 600; font-size: 14px; border: 0; border-radius: 10px; padding: 9px 16px; background: var(--basil);
         color: var(--on-basil); cursor: pointer; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
  .btn:hover { filter: brightness(1.07); }
  .btn.danger { background: var(--chili); color: #fff; }
  .btn.ghost { background: var(--surface); color: var(--ink); border: 1px solid var(--line); }
  .btn.small { padding: 6px 11px; font-size: 13px; }
  .alert { padding: 11px 14px; border-radius: 10px; font-size: 14px; }
  .alert.ok { background: var(--basil-soft); color: var(--basil); }
  .alert.err { background: var(--chili-soft); color: var(--chili); }
  label { display: grid; gap: 6px; font-size: 13px; font-weight: 500; color: var(--ink-2); }
  input, select { font: inherit; color: var(--ink); background: var(--surface); border: 1px solid var(--line-strong);
                  border-radius: 9px; padding: 9px 11px; min-width: 0; }
  input:focus, select:focus { outline: none; border-color: var(--basil); box-shadow: 0 0 0 3px var(--basil-soft); }
  input[type="checkbox"] { width: 16px; height: 16px; accent-color: var(--basil); padding: 0; }
  table { width: 100%; border-collapse: collapse; font-variant-numeric: tabular-nums; }
  th, td { text-align: left; padding: 10px 10px; border-bottom: 1px solid var(--line); vertical-align: middle; }
  th { color: var(--ink-3); font-weight: 500; font-size: 12.5px; }
  tbody tr:last-child td { border-bottom: 0; }
  .table-wrap { overflow-x: auto; margin: 0 -10px; }
  .tiles { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); }
  @media (prefers-reduced-motion: reduce) { * { transition: none !important; animation: none !important; } }
</style>
@stack('head')
</head>
<body>
@auth
<div class="shell">
  <aside class="side">
    <a class="brand" href="{{ route('dashboard') }}">
      <span class="mark" aria-hidden="true">R</span>
      <span><b>RCIS</b><small>Asisten manajer restoran</small></span>
    </a>
    <nav class="nav" aria-label="Menu">
      <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>@include('icon', ['n' => 'home']) Beranda</a>
      <a href="{{ route('report') }}" @if (request()->routeIs('report')) aria-current="page" @endif>@include('icon', ['n' => 'report']) Laporan</a>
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
