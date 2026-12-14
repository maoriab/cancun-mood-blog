@extends('vista.layout')

@php($currentCat = $current ? $categories->firstWhere('slug', $current) : null)

@section('title', $currentCat->name ?? 'La ciudad tiene mood')

@push('styles')
<style>
    .hero { display:grid; grid-template-columns:1.25fr 1fr; gap:2.5rem; padding:3rem 0; border-bottom:2px solid var(--ink); align-items:center; }
    .hero .img { aspect-ratio:4/3; overflow:hidden; }
    .hero .img img { width:100%; height:100%; object-fit:cover; }
    .hero h1 { font-size:clamp(2rem, 4.4vw, 3.6rem); line-height:.98; margin:.8rem 0; }
    .hero p { font-size:1.1rem; line-height:1.55; color:var(--muted); }
    .btn { display:inline-block; margin-top:1.2rem; background:var(--ink); color:var(--paper); padding:.85rem 1.4rem; font-weight:700; text-transform:uppercase; font-size:.8rem; letter-spacing:.1em; }
    .btn:hover { background:var(--mood); }
    .section-head { display:flex; align-items:baseline; justify-content:space-between; gap:1rem; padding:3.2rem 0 1.5rem; }
    .section-head h2 { font-size:clamp(2rem, 5vw, 3.4rem); line-height:.9; margin:.4rem 0 0; }
    .grid { display:grid; grid-template-columns:repeat(3, 1fr); gap:2.5rem 2rem; }
    .card .img { aspect-ratio:3/2; overflow:hidden; margin-bottom:1rem; }
    .card .img img { width:100%; height:100%; object-fit:cover; transition:transform .5s; }
    .card:hover .img img { transform:scale(1.04); }
    .card h3 { font-size:1.45rem; line-height:1.08; margin:.6rem 0 .5rem; }
    .card:hover h3 { color:var(--mood); }
    .card p { color:var(--muted); line-height:1.5; margin:0; }
    .meta { color:var(--muted); }
    .empty { padding:5rem 0; text-align:center; color:var(--muted); }
    @media (max-width:900px) { .hero { grid-template-columns:1fr; } .grid { grid-template-columns:1fr 1fr; } }
    @media (max-width:600px) { .grid { grid-template-columns:1fr; } }
</style>
@endpush

@section('content')
<main class="wrap">
    @if ($featured)
        <section class="hero">
            <a href="{{ route('vista.show', $featured->slug) }}" class="img">
                @if ($featured->coverUrl())
                    <img src="{{ $featured->coverUrl() }}" alt="{{ $featured->title }}">
                @else
                    <div class="ph display" style="height:100%;font-size:2rem">CANCÚN MOOD</div>
                @endif
            </a>
            <div>
                <span class="kicker tag">La historia de portada</span>
                <h1 class="display"><a href="{{ route('vista.show', $featured->slug) }}">{{ $featured->title }}</a></h1>
                @if ($featured->excerpt)<p>{{ $featured->excerpt }}</p>@endif
                <div class="kicker meta">{{ $featured->section }} · {{ $featured->category->name ?? 'Sin sección' }}</div>
                <a href="{{ route('vista.show', $featured->slug) }}" class="btn">Leer la historia</a>
            </div>
        </section>
    @endif

    <div class="section-head">
        <div>
            <div class="kicker meta">{{ $currentCat ? 'Sección' : '01 / Actualidad' }}</div>
            <h2 class="display">{{ $currentCat ? $currentCat->name.'.' : 'Lo que está pasando.' }}</h2>
        </div>
        <span class="kicker meta">{{ $posts->count() }} {{ $posts->count() === 1 ? 'historia' : 'historias' }}</span>
    </div>

    @if ($posts->isEmpty())
        <p class="empty">No hay notas publicadas{{ $currentCat ? ' en esta sección' : '' }} todavía.</p>
    @else
        <div class="grid">
            @foreach ($posts as $post)
                <a href="{{ route('vista.show', $post->slug) }}" class="card">
                    <div class="img">
                        @if ($post->coverUrl())
                            <img src="{{ $post->coverUrl() }}" alt="{{ $post->title }}" loading="lazy">
                        @else
                            <div class="ph display" style="height:100%">{{ $post->category->name ?? 'Mood' }}</div>
                        @endif
                    </div>
                    <div class="kicker meta">{{ $post->section }} · {{ $post->category->name ?? 'Sin sección' }}</div>
                    <h3 class="display">{{ $post->title }}</h3>
                    @if ($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
                </a>
            @endforeach
        </div>
    @endif
</main>
@endsection
