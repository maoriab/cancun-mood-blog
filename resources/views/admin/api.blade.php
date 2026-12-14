@extends('layouts.admin')

@section('title', 'API')

@php
    $base = rtrim(config('app.url'), '/').'/api';
    $key = (string) config('services.blog_api.key');
    $masked = $key ? substr($key, 0, 6).str_repeat('•', 12).substr($key, -4) : '(falta API_KEY en el .env)';
    $endpoints = [
        ['GET', '/posts', 'Lista de artículos publicados, del más nuevo al más viejo.', 'category=ciudad · featured=1 · q=texto · per_page=12 · page=2'],
        ['GET', '/posts/{slug}', 'Un artículo completo: contenido HTML, SEO y 3 artículos relacionados.', null],
        ['GET', '/categories', 'Las secciones con cuántos artículos publicados tiene cada una.', null],
    ];
@endphp

@section('content')
<div class="mb-8">
    <p class="text-xs font-bold uppercase tracking-widest text-muted">Para el sitio</p>
    <h1 class="font-display font-black text-4xl sm:text-5xl leading-none">La API.</h1>
    <p class="mt-3 text-muted max-w-2xl">Así es como el sitio (cancunmood.com) pide los artículos a este blog. Cada petición tiene que llevar la llave en el header <code class="bg-white px-1">X-API-KEY</code>; sin ella responde <b>401</b>.</p>
</div>

<div class="grid gap-6 max-w-4xl">
    <section class="bg-white border-2 border-ink p-6">
        <h2 class="text-xs font-bold uppercase tracking-widest mb-3">Dirección base</h2>
        <code class="block bg-paper px-4 py-3 text-sm break-all">{{ $base }}</code>
        <h2 class="text-xs font-bold uppercase tracking-widest mt-5 mb-3">Llave</h2>
        <code class="block bg-paper px-4 py-3 text-sm break-all">{{ $masked }}</code>
        <p class="text-xs text-muted mt-2">La llave completa está en el archivo <code>.env</code> del proyecto, en <code>API_KEY</code>. No la pongas en código que corra en el navegador.</p>
    </section>

    <section class="bg-white border-2 border-ink divide-y divide-ink/10">
        @foreach ($endpoints as [$method, $path, $desc, $params])
            <div class="p-6">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="bg-lime text-ink text-xs font-bold px-2 py-1">{{ $method }}</span>
                    <code class="font-semibold">/api{{ $path }}</code>
                </div>
                <p class="mt-2 text-sm">{{ $desc }}</p>
                @if ($params)
                    <p class="mt-1 text-xs text-muted">Filtros opcionales: {{ $params }}</p>
                @endif
            </div>
        @endforeach
    </section>

    <section class="bg-ink text-paper border-2 border-ink p-6">
        <h2 class="text-xs font-bold uppercase tracking-widest mb-3 text-lime">Ejemplo con curl</h2>
        <pre class="text-sm overflow-x-auto"><code>curl -H "X-API-KEY: TU_LLAVE" "{{ $base }}/posts?category=ciudad"</code></pre>
        <h2 class="text-xs font-bold uppercase tracking-widest mt-6 mb-3 text-lime">Ejemplo en Astro (lado del servidor)</h2>
        <pre class="text-sm overflow-x-auto"><code>const res = await fetch(`${import.meta.env.BLOG_API_URL}/posts/${slug}`, {
  headers: { 'X-API-KEY': import.meta.env.BLOG_API_KEY },
});
const { data: post, related } = await res.json();</code></pre>
    </section>
</div>
@endsection
