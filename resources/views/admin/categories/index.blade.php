@extends('layouts.admin')

@section('title', 'Secciones')

@section('content')
<div class="mb-8">
    <p class="text-xs font-bold uppercase tracking-widest text-muted">Las del menú</p>
    <h1 class="font-display font-black text-4xl sm:text-5xl leading-none">Secciones.</h1>
</div>

<div class="grid gap-6 lg:grid-cols-[1fr_320px] items-start">
    <div class="bg-white border-2 border-ink divide-y divide-ink/10">
        @forelse ($categories as $category)
            <details class="group">
                <summary class="flex items-center justify-between gap-4 px-5 py-4 cursor-pointer list-none">
                    <div>
                        <span class="font-semibold">{{ $category->name }}</span>
                        <span class="ml-2 text-xs text-muted">{{ $category->slug }}</span>
                    </div>
                    <span class="text-sm text-muted whitespace-nowrap">{{ $category->posts_count }} {{ $category->posts_count === 1 ? 'artículo' : 'artículos' }} · <span class="text-mood group-open:hidden">Editar</span><span class="text-mood hidden group-open:inline">Cerrar</span></span>
                </summary>
                <div class="px-5 pb-5 flex flex-wrap items-end gap-3">
                    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="flex flex-wrap items-end gap-3 flex-1">
                        @csrf @method('PUT')
                        <label class="text-xs font-bold uppercase">Nombre
                            <input name="name" value="{{ $category->name }}" required class="block mt-1 border-2 border-ink px-3 py-2 font-normal normal-case">
                        </label>
                        <label class="text-xs font-bold uppercase">Slug
                            <input name="slug" value="{{ $category->slug }}" class="block mt-1 border-2 border-ink px-3 py-2 font-normal normal-case">
                        </label>
                        <button class="bg-ink text-paper px-4 py-2 font-semibold">Guardar</button>
                    </form>
                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                          onsubmit="return confirm('¿Eliminar la sección {{ $category->name }}? Sus artículos se quedan, pero sin sección.')">
                        @csrf @method('DELETE')
                        <button class="text-red-700 px-2 py-2">Eliminar</button>
                    </form>
                </div>
            </details>
        @empty
            <p class="px-5 py-10 text-center text-muted">Todavía no hay secciones.</p>
        @endforelse
    </div>

    <form method="POST" action="{{ route('admin.categories.store') }}" class="bg-white border-2 border-ink p-6 space-y-4">
        @csrf
        <h2 class="font-display font-black text-xl">Nueva sección</h2>
        <label class="block text-xs font-bold uppercase tracking-widest">Nombre
            <input name="name" value="{{ old('name') }}" required maxlength="80" class="block w-full mt-2 border-2 border-ink px-3 py-2 font-normal normal-case tracking-normal" placeholder="Ej. Deportes">
        </label>
        <label class="block text-xs font-bold uppercase tracking-widest">Slug <span class="normal-case font-normal text-muted">(opcional)</span>
            <input name="slug" value="{{ old('slug') }}" maxlength="80" class="block w-full mt-2 border-2 border-ink px-3 py-2 font-normal normal-case tracking-normal" placeholder="deportes">
        </label>
        <button class="w-full bg-mood text-paper py-2.5 font-bold uppercase tracking-wide hover:bg-ink">Agregar</button>
    </form>
</div>
@endsection
