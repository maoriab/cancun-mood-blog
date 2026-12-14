@extends('vista.layout')

@section('title', $post->seo_title ?: $post->title)
{{-- Solo si hay texto: @section con null abre un bloque que nunca se cierra --}}
@if ($post->seo_description || $post->excerpt)
    @section('description', $post->seo_description ?: $post->excerpt)
@endif

@push('styles')
<style>
    article header { max-width:880px; margin:0 auto; padding:3.5rem 0 2rem; text-align:center; }
    article h1 { font-size:clamp(2.2rem, 5.5vw, 4.4rem); line-height:.96; margin:1.1rem 0; }
    article .lead { font-size:clamp(1.1rem, 2vw, 1.35rem); line-height:1.5; color:var(--muted); max-width:720px; margin:0 auto 1.5rem; }
    article .byline { display:flex; justify-content:center; gap:1.2rem; color:var(--muted); }
    article .cover { margin:0 auto 3rem; max-width:1200px; }
    article .cover img { width:100%; max-height:72vh; object-fit:cover; }
    .body { max-width:720px; margin:0 auto; font-size:1.12rem; line-height:1.75; }
    .body p { margin:0 0 1.35rem; }
    .body h2 { font-family:"Noto Sans Display","Arial Black",sans-serif; font-weight:900; font-size:1.9rem; line-height:1.05; margin:2.8rem 0 1rem; letter-spacing:-.01em; }
    .body h3 { font-size:1.3rem; margin:2rem 0 .8rem; }
    .body a { color:var(--mood); text-decoration:underline; }
    .body img { width:100%; height:auto; margin:2rem 0 .6rem; }
    .body figure { margin:2rem 0; }
    .body figcaption { font-size:.85rem; color:var(--muted); }
    .body ul, .body ol { padding-left:1.3rem; margin:0 0 1.35rem; }
    .body li { margin-bottom:.4rem; }
    .body blockquote { margin:2.2rem 0; padding:.2rem 0 .2rem 1.4rem; border-left:6px solid var(--lime); font-size:1.35rem; font-weight:700; line-height:1.4; }
    .body iframe { width:100%; aspect-ratio:16/9; height:auto; }
    .related { border-top:2px solid var(--ink); margin-top:4.5rem; padding-top:2rem; }
    .related h2 { font-size:2.2rem; margin:.3rem 0 1.8rem; }
    .related .grid { display:grid; grid-template-columns:repeat(3,1fr); gap:2rem; }
    .related .img { aspect-ratio:3/2; overflow:hidden; margin-bottom:.8rem; }
    .related .img img { width:100%; height:100%; object-fit:cover; }
    .related h3 { font-size:1.25rem; line-height:1.1; margin:.4rem 0 0; }
    .related a:hover h3 { color:var(--mood); }
    .draft { background:#ffe3e3; color:#8a1111; text-align:center; font-weight:700; padding:.5rem; font-size:.85rem; }
    @media (max-width:800px) { .related .grid { grid-template-columns:1fr; } }
</style>
@endpush

@section('content')
@if ($isPreview && ! $post->isPublished())
    <div class="draft">Esta nota todavía no está publicada: solo tú la ves. La API no la entrega.</div>
@endif

<main class="wrap">
    <article>
        <header>
            @if ($post->category)<span class="kicker tag">{{ $post->category->name }}</span>@endif
            <h1 class="display">{{ $post->title }}</h1>
            @if ($post->excerpt)<p class="lead">{{ $post->excerpt }}</p>@endif
            <div class="byline kicker">
                <span>{{ $post->section }}</span>
                @if ($post->published_at)<time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->translatedFormat('j \d\e F \d\e Y') }}</time>@endif
                <span>{{ $post->readingMinutes() }} min de lectura</span>
            </div>
        </header>

        @if ($post->coverUrl())
            <figure class="cover"><img src="{{ $post->coverUrl() }}" alt="{{ $post->title }}"></figure>
        @endif

        {{-- El HTML viene del editor del panel (solo lo escriben usuarios del panel) --}}
        <div class="body">{!! $post->content !!}</div>
    </article>

    @if ($related->isNotEmpty())
        <section class="related">
            <div class="kicker" style="color:var(--muted)">Sigue leyendo</div>
            <h2 class="display">Más historias.</h2>
            <div class="grid">
                @foreach ($related as $item)
                    <a href="{{ route('vista.show', $item->slug) }}">
                        <div class="img">
                            @if ($item->coverUrl())
                                <img src="{{ $item->coverUrl() }}" alt="{{ $item->title }}" loading="lazy">
                            @else
                                <div class="ph display" style="height:100%">{{ $item->category->name ?? 'Mood' }}</div>
                            @endif
                        </div>
                        <div class="kicker" style="color:var(--muted)">{{ $item->category->name ?? $item->section }}</div>
                        <h3 class="display">{{ $item->title }}</h3>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</main>
@endsection
