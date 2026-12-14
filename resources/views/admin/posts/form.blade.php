@extends('layouts.admin')

@section('title', $post->exists ? 'Editar artículo' : 'Nuevo artículo')

@section('content')
@php
    $publishedAt = old('published_at', $post->published_at?->format('Y-m-d\TH:i'));
    $field = 'w-full border-2 border-ink bg-white px-4 py-2.5 focus:outline-none focus:border-mood';
    $label = 'block text-xs font-bold uppercase tracking-widest mb-2';
@endphp

<div class="flex flex-wrap items-end justify-between gap-4 mb-8">
    <div>
        <p class="text-xs font-bold uppercase tracking-widest text-muted">{{ $post->exists ? 'Editando' : 'Nueva' }}</p>
        <h1 class="font-display font-black text-4xl sm:text-5xl leading-none">{{ $post->exists ? 'Editar artículo.' : 'Nuevo artículo.' }}</h1>
    </div>
    <div class="flex gap-3">
        @if ($post->exists)
            <a href="{{ route('admin.posts.preview', $post) }}" target="_blank" class="border-2 border-ink px-4 py-2.5 font-semibold hover:bg-ink hover:text-paper">Vista previa ↗</a>
        @endif
        <a href="{{ route('admin.posts.index') }}" class="px-4 py-2.5 font-semibold text-muted hover:text-ink">← Volver</a>
    </div>
</div>

<form id="post-form" method="POST" enctype="multipart/form-data"
      action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}"
      class="grid gap-6 xl:grid-cols-[1fr_340px]">
    @csrf
    @if ($post->exists) @method('PUT') @endif

    {{-- Columna principal --}}
    <div class="space-y-6 min-w-0">
        <section class="bg-white border-2 border-ink p-6 space-y-5">
            <div>
                <label for="title" class="{{ $label }}">Título</label>
                <input id="title" name="title" value="{{ old('title', $post->title) }}" required maxlength="255"
                       class="w-full border-b-2 border-ink bg-transparent py-2 font-display font-black text-2xl sm:text-3xl focus:outline-none focus:border-mood"
                       placeholder="El titular del artículo">
            </div>
            <div>
                <label for="slug" class="{{ $label }}">URL (slug)</label>
                <div class="flex items-center border-2 border-ink bg-white focus-within:border-mood">
                    <span class="pl-3 text-muted text-sm whitespace-nowrap">/articulos/</span>
                    <input id="slug" name="slug" value="{{ old('slug', $post->slug) }}" maxlength="255"
                           class="flex-1 min-w-0 px-1 py-2.5 focus:outline-none" placeholder="se-crea-solo-con-el-titulo">
                </div>
                <p class="text-xs text-muted mt-1">Déjalo vacío y se arma con el título.</p>
            </div>
            <div>
                <label for="excerpt" class="{{ $label }}">Resumen / bajada</label>
                <textarea id="excerpt" name="excerpt" rows="2" maxlength="500" class="{{ $field }}"
                          placeholder="Una o dos líneas que enganchen. Sale debajo del título y en las tarjetas.">{{ old('excerpt', $post->excerpt) }}</textarea>
            </div>
        </section>

        <section class="bg-white border-2 border-ink p-6">
            <label for="content" class="{{ $label }}">Contenido</label>
            <textarea id="content" name="content" rows="18" class="{{ $field }}">{{ old('content', $post->content) }}</textarea>
        </section>

        <section class="bg-white border-2 border-ink p-6 space-y-5">
            <h2 class="font-display font-black text-xl">SEO <span class="text-sm font-sans font-normal text-muted">(opcional)</span></h2>
            <div>
                <label for="seo_title" class="{{ $label }}">Título para Google</label>
                <input id="seo_title" name="seo_title" value="{{ old('seo_title', $post->seo_title) }}" maxlength="255" class="{{ $field }}" placeholder="Si lo dejas vacío se usa el título">
            </div>
            <div>
                <label for="seo_description" class="{{ $label }}">Descripción para Google</label>
                <textarea id="seo_description" name="seo_description" rows="2" maxlength="300" class="{{ $field }}" placeholder="Si lo dejas vacío se usa el resumen">{{ old('seo_description', $post->seo_description) }}</textarea>
            </div>
        </section>
    </div>

    {{-- Columna lateral --}}
    <div class="space-y-6">
        <section class="bg-white border-2 border-ink p-6 space-y-5">
            <div>
                <span class="{{ $label }}">Estado</span>
                <div class="grid grid-cols-2 border-2 border-ink">
                    @foreach (['draft' => 'Borrador', 'published' => 'Publicar'] as $value => $text)
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="{{ $value }}" class="peer sr-only" @checked(old('status', $post->status) === $value)>
                            <span class="block text-center py-2 font-semibold peer-checked:bg-ink peer-checked:text-paper">{{ $text }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label for="published_at" class="{{ $label }}">Fecha de publicación</label>
                <input type="datetime-local" id="published_at" name="published_at" value="{{ $publishedAt }}" class="{{ $field }}">
                <p class="text-xs text-muted mt-1">Vacía = ahora. Si pones una fecha futura, se publica automáticamente ese día.</p>
            </div>
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="is_featured" value="1" class="mt-1 w-4 h-4 accent-[#032AEA]" @checked(old('is_featured', $post->is_featured))>
                <span><span class="font-semibold">Artículo de portada</span><br><span class="text-xs text-muted">Solo puede haber uno; marcar este quita el anterior.</span></span>
            </label>
            <button type="submit" class="w-full bg-mood text-paper py-3 font-bold uppercase tracking-wide hover:bg-ink transition">
                {{ $post->exists ? 'Guardar cambios' : 'Guardar artículo' }}
            </button>
        </section>

        <section class="bg-white border-2 border-ink p-6 space-y-5">
            <div>
                <label for="category_id" class="{{ $label }}">Sección</label>
                <select id="category_id" name="category_id" class="{{ $field }}">
                    <option value="">— Sin sección —</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('category_id', $post->category_id) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="section" class="{{ $label }}">Firma</label>
                <input id="section" name="section" value="{{ old('section', $post->section) }}" maxlength="80" class="{{ $field }}" placeholder="Local Mood">
            </div>
        </section>

        <section class="bg-white border-2 border-ink p-6">
            <span class="{{ $label }}">Imagen de portada</span>
            <div class="aspect-[16/10] border-2 border-dashed border-ink/30 bg-paper flex items-center justify-center overflow-hidden mb-3">
                <img id="cover-preview" src="{{ $post->coverUrl() }}" alt="" class="w-full h-full object-cover {{ $post->coverUrl() ? '' : 'hidden' }}">
                <span id="cover-empty" class="text-sm text-muted {{ $post->coverUrl() ? 'hidden' : '' }}">Sin imagen</span>
            </div>
            <input type="file" name="cover" id="cover" accept="image/jpeg,image/png,image/webp"
                   class="block w-full text-sm file:mr-3 file:border-2 file:border-ink file:bg-white file:px-3 file:py-1.5 file:font-semibold">
            <p class="text-xs text-muted mt-1">JPG, PNG o WEBP, máximo 5 MB.</p>
            @if ($post->coverUrl())
                <label class="flex items-center gap-2 mt-3 text-sm">
                    <input type="checkbox" name="remove_cover" value="1"> Quitar la imagen actual
                </label>
            @endif
        </section>
    </div>
</form>
@endsection

@push('scripts')
{{-- TinyMCE autoalojado (licencia GPL): no necesita API key ni registrar dominios --}}
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js"></script>
<script>
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    tinymce.init({
        selector: '#content',
        license_key: 'gpl',
        height: 620,
        menubar: 'edit view insert format table',
        plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen media table wordcount',
        toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link image media blockquote | alignleft aligncenter | removeformat | code fullscreen',
        block_formats: 'Párrafo=p; Subtítulo=h2; Subtítulo chico=h3; Cita=blockquote',
        branding: false,
        promotion: false,
        convert_urls: false,
        image_caption: true,
        content_style: 'body{font-family:"Noto Sans",Arial,sans-serif;font-size:17px;line-height:1.7;color:#0E0E0E;max-width:720px;margin:1rem auto} img{max-width:100%;height:auto}',
        images_upload_handler: (blobInfo) => {
            const data = new FormData();
            data.append('file', blobInfo.blob(), blobInfo.filename());

            return fetch(@json(route('admin.editor.upload')), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: data,
            }).then(async (res) => {
                const json = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(json.message || 'No se pudo subir la imagen');
                return json.location;
            });
        },
    });

    // El editor guarda su contenido en el textarea antes de mandar el formulario
    document.getElementById('post-form').addEventListener('submit', () => tinymce.triggerSave());

    // Vista previa de la portada
    document.getElementById('cover').addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) return;
        const img = document.getElementById('cover-preview');
        img.src = URL.createObjectURL(file);
        img.classList.remove('hidden');
        document.getElementById('cover-empty').classList.add('hidden');
    });
</script>
@endpush
