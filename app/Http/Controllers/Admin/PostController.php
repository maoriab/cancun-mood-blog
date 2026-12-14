<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->get('q'));
        $status = $request->get('status');

        $posts = Post::with('category')
            ->when($search, fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->when(in_array($status, ['draft', 'published'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.posts.index', [
            'posts' => $posts,
            'search' => $search,
            'status' => $status,
            'trashCount' => Post::onlyTrashed()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.posts.form', [
            'post' => new Post(['section' => 'Local Mood', 'status' => 'draft']),
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $post = new Post();
        $post->user_id = $request->user()->id;
        $this->save($request, $post);

        return redirect()->route('admin.posts.edit', $post)->with('success', 'Artículo creado.');
    }

    public function edit(Post $post): View
    {
        return view('admin.posts.form', [
            'post' => $post,
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $this->save($request, $post);

        return redirect()->route('admin.posts.edit', $post)->with('success', 'Cambios guardados.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();

        return redirect()->route('admin.posts.index')->with('success', 'El artículo se mandó a la papelera.');
    }

    public function trash(): View
    {
        // Vacía lo que ya cumplió su tiempo en la papelera, aunque no esté corriendo el programador de tareas.
        (new Post)->pruneAll();

        return view('admin.posts.trash', [
            'posts' => Post::onlyTrashed()->with('category')->latest('deleted_at')->get(),
        ]);
    }

    public function restore(int $id): RedirectResponse
    {
        Post::onlyTrashed()->findOrFail($id)->restore();

        return redirect()->route('admin.posts.trash')->with('success', 'Artículo restaurado.');
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $post = Post::onlyTrashed()->findOrFail($id);

        $post->deleteCoverFile();
        $post->forceDelete();

        return redirect()->route('admin.posts.trash')->with('success', 'Artículo eliminado para siempre.');
    }

    /** Vista previa con el diseño público, también para borradores. */
    public function preview(Post $post): View
    {
        return view('vista.article', [
            'post' => $post->load('category'),
        ]);
    }

    /** Subida de imágenes desde el editor de contenido (TinyMCE). */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate(['file' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:5120']);

        $path = $request->file('file')->store('editor/'.now()->format('Y/m'), 'uploads');

        // Ruta relativa: la API la convierte a URL completa al entregarla.
        return response()->json(['location' => '/storage/'.$path]);
    }

    private function save(Request $request, Post $post): void
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('posts', 'slug')->ignore($post->id)],
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'category_id' => 'nullable|exists:categories,id',
            'section' => 'nullable|string|max:80',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:300',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_cover' => 'nullable|boolean',
        ], [], [
            'title' => 'título',
            'content' => 'contenido',
            'cover' => 'imagen de portada',
            'published_at' => 'fecha de publicación',
        ]);

        $post->fill([
            'title' => $data['title'],
            'slug' => Post::uniqueSlug(($data['slug'] ?? null) ?: $data['title'], $post->id),
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $data['content'],
            'category_id' => $data['category_id'] ?? null,
            'section' => ($data['section'] ?? null) ?: 'Local Mood',
            'status' => $data['status'],
            'is_featured' => $request->boolean('is_featured'),
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
        ]);

        // Si se publica sin fecha, se usa la de ahora.
        $post->published_at = ! empty($data['published_at'])
            ? Carbon::parse($data['published_at'])
            : ($post->status === 'published' ? ($post->published_at ?? now()) : null);

        if ($request->boolean('remove_cover') && $post->cover_image) {
            Storage::disk('uploads')->delete($post->cover_image);
            $post->cover_image = null;
        }

        $oldCover = null;
        $newCover = null;

        if ($request->hasFile('cover')) {
            $file = $request->file('cover');
            $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'portada';
            $newCover = $file->storeAs(
                'posts/'.$post->slug,
                $name.'-'.Str::lower(Str::random(6)).'.'.$file->extension(),
                'uploads'
            );
            $oldCover = $post->cover_image;
            $post->cover_image = $newCover;
        }

        try {
            $post->save();
        } catch (\Throwable $e) {
            // Si no se pudo guardar, no dejamos la imagen nueva suelta.
            if ($newCover) {
                Storage::disk('uploads')->delete($newCover);
            }
            throw $e;
        }

        if ($oldCover) {
            Storage::disk('uploads')->delete($oldCover);
        }

        // Solo un artículo de portada a la vez.
        if ($post->is_featured) {
            Post::whereKeyNot($post->id)->where('is_featured', true)->update(['is_featured' => false]);
        }
    }
}
