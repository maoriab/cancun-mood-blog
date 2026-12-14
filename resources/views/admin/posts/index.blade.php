@extends('layouts.admin')

@section('title', 'Notas')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4 mb-8">
    <div>
        <p class="text-xs font-bold uppercase tracking-widest text-muted">El archivo</p>
        <h1 class="font-display font-black text-4xl sm:text-5xl leading-none">Notas.</h1>
    </div>
    <a href="{{ route('admin.posts.create') }}" class="bg-mood text-paper px-5 py-3 font-bold uppercase tracking-wide text-sm hover:bg-ink transition">+ Nueva nota</a>
</div>

<form method="GET" class="flex flex-wrap gap-3 mb-6">
    <input type="search" name="q" value="{{ $search }}" placeholder="Buscar por título…"
           class="flex-1 min-w-[200px] border-2 border-ink bg-white px-4 py-2 focus:outline-none focus:border-mood">
    <select name="status" class="border-2 border-ink bg-white px-3 py-2" onchange="this.form.submit()">
        <option value="">Todas</option>
        <option value="published" @selected($status === 'published')>Publicadas</option>
        <option value="draft" @selected($status === 'draft')>Borradores</option>
    </select>
    <button class="border-2 border-ink px-4 py-2 font-semibold hover:bg-ink hover:text-paper">Buscar</button>
</form>

<div class="bg-white border-2 border-ink overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-ink text-paper uppercase text-xs tracking-wider">
            <tr>
                <th class="px-4 py-3 w-20"></th>
                <th class="px-4 py-3">Título</th>
                <th class="px-4 py-3">Sección</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3 text-right">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-ink/10">
            @forelse ($posts as $post)
                <tr class="hover:bg-paper/60">
                    <td class="px-4 py-3">
                        @if ($post->coverUrl())
                            <img src="{{ $post->coverUrl() }}" alt="" class="w-16 h-11 object-cover border border-ink/20">
                        @else
                            <div class="w-16 h-11 bg-mood/10 border border-ink/10"></div>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.posts.edit', $post) }}" class="font-semibold hover:text-mood">{{ $post->title }}</a>
                        @if ($post->is_featured)
                            <span class="ml-2 bg-lime text-ink text-[10px] font-bold uppercase px-1.5 py-0.5">Portada</span>
                        @endif
                        <div class="text-xs text-muted mt-0.5">/articulos/{{ $post->slug }}</div>
                    </td>
                    <td class="px-4 py-3">{{ $post->category->name ?? '—' }}</td>
                    <td class="px-4 py-3">
                        @if ($post->isPublished())
                            <span class="text-green-700 font-semibold">Publicada</span>
                        @elseif ($post->status === 'published')
                            <span class="text-amber-700 font-semibold">Programada</span>
                        @else
                            <span class="text-muted font-semibold">Borrador</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $post->published_at?->translatedFormat('j M Y, H:i') ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3 whitespace-nowrap">
                            <a href="{{ route('admin.posts.preview', $post) }}" target="_blank" class="text-muted hover:text-ink">Ver</a>
                            <a href="{{ route('admin.posts.edit', $post) }}" class="text-mood font-semibold">Editar</a>
                            <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" onsubmit="return confirm('¿Mandar esta nota a la papelera?')">
                                @csrf @method('DELETE')
                                <button class="text-red-700">Borrar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-12 text-center text-muted">No hay notas{{ $search ? ' con esa búsqueda' : '' }}.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $posts->links() }}</div>

@if ($trashCount)
    <p class="mt-4 text-sm text-muted">Hay {{ $trashCount }} {{ $trashCount === 1 ? 'nota' : 'notas' }} en la <a href="{{ route('admin.posts.trash') }}" class="underline">papelera</a>.</p>
@endif
@endsection
