@extends('layouts.admin')

@section('title', 'Papelera')

@section('content')
<div class="mb-8">
    <p class="text-xs font-bold uppercase tracking-widest text-muted">Artículos borrados</p>
    <h1 class="font-display font-black text-4xl sm:text-5xl leading-none">Papelera.</h1>
    <p class="mt-3 text-muted">Estos artículos no salen en la API. Puedes regresarlos o borrarlos para siempre.</p>
</div>

<div class="bg-white border-2 border-ink overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-ink text-paper uppercase text-xs tracking-wider">
            <tr>
                <th class="px-4 py-3">Título</th>
                <th class="px-4 py-3">Sección</th>
                <th class="px-4 py-3">Borrado</th>
                <th class="px-4 py-3 text-right">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-ink/10">
            @forelse ($posts as $post)
                <tr>
                    <td class="px-4 py-3 font-semibold">{{ $post->title }}</td>
                    <td class="px-4 py-3">{{ $post->category->name ?? '—' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $post->deleted_at->diffForHumans() }}</td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-4 whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.posts.restore', $post->id) }}">
                                @csrf @method('PUT')
                                <button class="text-mood font-semibold">Restaurar</button>
                            </form>
                            <form method="POST" action="{{ route('admin.posts.forceDelete', $post->id) }}"
                                  onsubmit="return confirm('Se borrará para siempre, junto con su imagen de portada. ¿Seguro?')">
                                @csrf @method('DELETE')
                                <button class="text-red-700">Borrar para siempre</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-12 text-center text-muted">La papelera está vacía.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
