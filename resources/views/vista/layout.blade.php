<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#F5F2EA">
    <title>@yield('title') | Cancún Mood (vista previa)</title>
    @hasSection('description')<meta name="description" content="@yield('description')">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Display:wght@700;800;900&family=Noto+Sans:ital,wght@0,400;0,500;0,700;1,400&display=swap" rel="stylesheet">
    <style>
        :root { --paper:#F5F2EA; --ink:#0E0E0E; --mood:#032AEA; --lime:#DAFD45; --muted:#56544E; }
        * { box-sizing: border-box; }
        body { margin:0; background:var(--paper); color:var(--ink); font-family:"Noto Sans",Arial,sans-serif; -webkit-font-smoothing:antialiased; }
        a { color:inherit; text-decoration:none; }
        img { display:block; max-width:100%; }
        .display { font-family:"Noto Sans Display","Arial Black",Arial,sans-serif; font-weight:900; letter-spacing:-.02em; }
        .wrap { width:min(1200px, 100% - 2.5rem); margin-inline:auto; }
        .kicker { font-size:.72rem; font-weight:700; letter-spacing:.14em; text-transform:uppercase; }

        .preview-bar { background:var(--lime); text-align:center; font-size:.8rem; font-weight:700; padding:.45rem 1rem; }
        .preview-bar a { text-decoration:underline; }
        .topbar { border-bottom:1px solid rgba(14,14,14,.15); }
        .topbar .wrap { display:flex; justify-content:space-between; gap:1rem; padding:.55rem 0; color:var(--muted); }
        header.site .wrap { display:flex; align-items:center; justify-content:space-between; gap:1.5rem; padding:1.6rem 0 1.2rem; }
        .logo { font-size:clamp(2.2rem, 6vw, 4rem); line-height:.85; }
        .logo span { color:var(--mood); }
        .tagline { text-align:right; color:var(--muted); font-size:.9rem; }
        nav.sections { background:var(--mood); color:var(--paper); }
        nav.sections .wrap { display:flex; gap:1.6rem; overflow-x:auto; padding:.8rem 0; }
        nav.sections a { white-space:nowrap; font-size:.8rem; font-weight:700; text-transform:uppercase; letter-spacing:.08em; opacity:.85; }
        nav.sections a:hover, nav.sections a.on { opacity:1; box-shadow:inset 0 -2px 0 var(--lime); }

        .tag { display:inline-block; background:var(--lime); color:var(--ink); padding:.2rem .5rem; }
        .ph { background:linear-gradient(135deg, var(--mood), #0a1a8f); color:var(--paper); display:flex; align-items:flex-end; padding:1.2rem; }

        footer.site { background:var(--ink); color:var(--paper); margin-top:5rem; }
        footer.site .wrap { padding:3rem 0; display:flex; flex-wrap:wrap; justify-content:space-between; gap:1rem; align-items:flex-end; }
        footer.site .big { font-size:clamp(2rem, 7vw, 5rem); line-height:.85; }
        @media (max-width:700px) { .tagline, .topbar .hide-sm { display:none; } }
    </style>
    @stack('styles')
</head>
<body>
    <div class="preview-bar">
        Vista previa local del blog — así se verían las notas que entrega la API.
        @auth <a href="{{ route('admin.posts.index') }}">Ir al panel</a> @else <a href="{{ route('login') }}">Entrar al panel</a> @endauth
    </div>

    <div class="topbar kicker"><div class="wrap">
        <span>Cancún, Q. Roo · México</span>
        <span class="hide-sm">Independiente / Local / Cotidiano</span>
        <span>{{ now()->translatedFormat('l j \d\e F') }}</span>
    </div></div>

    <header class="site"><div class="wrap">
        <a href="{{ route('vista.home') }}" class="display logo">CANCÚN<br><span>MOOD</span></a>
        <div class="tagline"><div class="kicker">La revista de tu ciudad</div>Todo lo que pasa. Todo lo que somos.</div>
    </div></header>

    <nav class="sections"><div class="wrap">
        <a href="{{ route('vista.home') }}" class="{{ request()->routeIs('vista.home') && ! request('seccion') ? 'on' : '' }}">Portada</a>
        @foreach (\App\Models\Category::orderBy('sort_order')->get() as $cat)
            <a href="{{ route('vista.home', ['seccion' => $cat->slug]) }}" class="{{ request('seccion') === $cat->slug ? 'on' : '' }}">{{ $cat->name }}</a>
        @endforeach
    </div></nav>

    @yield('content')

    <footer class="site"><div class="wrap">
        <div class="display big">THE CITY<br>HAS A MOOD.</div>
        <div class="kicker" style="color:var(--lime)">Hecho para todos</div>
    </div></footer>
</body>
</html>
