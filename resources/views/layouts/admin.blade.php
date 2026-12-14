<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') · Cancún Mood Blog</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Display:wght@700;800;900&family=Noto+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { paper: '#F5F2EA', ink: '#0E0E0E', mood: '#032AEA', lime: '#DAFD45', muted: '#56544E' },
                    fontFamily: { sans: ['"Noto Sans"', 'Arial', 'sans-serif'], display: ['"Noto Sans Display"', '"Arial Black"', 'sans-serif'] },
                },
            },
        };
    </script>
    @stack('head')
</head>
<body class="bg-paper text-ink font-sans antialiased">
<div class="min-h-screen lg:flex">

    <aside class="lg:w-64 lg:min-h-screen bg-ink text-paper flex lg:flex-col justify-between p-5 lg:p-6 lg:sticky lg:top-0 lg:h-screen">
        <div class="flex lg:block items-center gap-6 w-full">
            <a href="{{ route('admin.posts.index') }}" class="block">
                <span class="font-display font-black text-2xl leading-none tracking-tight">CANCÚN<br class="hidden lg:block"> MOOD</span>
                <span class="hidden lg:inline-block mt-2 bg-lime text-ink text-[11px] font-bold uppercase tracking-widest px-2 py-0.5">Blog / Panel</span>
            </a>

            @php($nav = [
                ['admin.posts.create', 'Nuevo artículo', 'admin.posts.create'],
                ['admin.posts.index', 'Artículos', 'admin.posts.index'],
                ['admin.categories.index', 'Secciones', 'admin.categories.*'],
                ['admin.posts.trash', 'Papelera', 'admin.posts.trash'],
                ['admin.api', 'API', 'admin.api'],
            ])
            @can('manage-users')
                @php(array_splice($nav, 4, 0, [['admin.users.index', 'Usuarios', 'admin.users.*']]))
            @endcan
            <nav class="flex lg:flex-col gap-1 lg:mt-10 overflow-x-auto">
                @foreach ($nav as [$route, $label, $pattern])
                    <a href="{{ route($route) }}"
                       class="whitespace-nowrap px-3 py-2 text-sm font-semibold uppercase tracking-wide transition
                              {{ request()->routeIs($pattern) ? 'bg-mood text-paper' : 'hover:bg-white/10' }}">
                        {{ $route === 'admin.posts.create' ? '+ ' : '' }}{{ $label }}
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="hidden lg:block space-y-3 text-sm">
            <div class="text-paper/50 text-xs">{{ auth()->user()->name }}</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-red-300 hover:text-red-200 font-semibold">Cerrar sesión</button>
            </form>
        </div>
    </aside>

    <main class="flex-1 min-w-0 p-5 sm:p-8 lg:p-10">
        @if (session('success'))
            {{-- Se cierra solo a los 4 segundos (o con la ×) --}}
            <div id="flash" role="status" class="mb-6 border-2 border-ink bg-lime px-4 py-3 font-semibold flex items-start justify-between gap-4 transition-opacity duration-500">
                <span>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="leading-none text-xl" aria-label="Cerrar">&times;</button>
            </div>
            <script>
                setTimeout(() => {
                    const flash = document.getElementById('flash');
                    if (!flash) return;
                    flash.style.opacity = '0';
                    setTimeout(() => flash.remove(), 500);
                }, 4000);
            </script>
        @endif

        @if ($errors->any())
            <div class="mb-6 border-2 border-red-600 bg-red-50 text-red-800 px-4 py-3">
                <p class="font-bold mb-1">Revisa estos campos:</p>
                <ul class="list-disc pl-5 text-sm">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        @yield('content')

        <form method="POST" action="{{ route('logout') }}" class="lg:hidden mt-12">
            @csrf
            <button type="submit" class="text-red-700 font-semibold">Cerrar sesión</button>
        </form>
    </main>
</div>
@stack('scripts')
</body>
</html>
