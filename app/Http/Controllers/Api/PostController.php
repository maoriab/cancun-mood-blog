<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    /**
     * GET /api/posts
     * Filtros opcionales: ?category=ciudad  ?featured=1  ?q=texto  ?per_page=12  ?page=2
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->get('per_page', 12), 1), 50);

        $posts = Post::published()
            ->with('category')
            ->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $request->get('category'))))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->get('q').'%'))
            ->orderByDesc('published_at')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'data' => $posts->getCollection()->map(fn (Post $p) => $this->summary($p))->values(),
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    /** GET /api/posts/{slug} */
    public function show(string $slug): JsonResponse
    {
        $post = Post::published()->with('category')->where('slug', $slug)->first();

        if (! $post) {
            return response()->json(['message' => 'Artículo no encontrado.'], 404);
        }

        // Primero de la misma sección; si no alcanzan, se completan con las más recientes.
        $related = Post::published()
            ->with('category')
            ->whereKeyNot($post->id)
            ->when($post->category_id, fn ($q) => $q->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$post->category_id]))
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return response()->json([
            'data' => $this->summary($post) + [
                'content' => $post->contentWithAbsoluteUrls(),
                'seo' => [
                    'title' => $post->seo_title ?: $post->title,
                    'description' => $post->seo_description ?: $post->excerpt,
                    'image' => $post->coverUrl(),
                ],
                'updated_at' => $post->updated_at?->toIso8601String(),
            ],
            'related' => $related->map(fn (Post $p) => $this->summary($p))->values(),
        ]);
    }

    private function summary(Post $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'cover_image' => $post->coverUrl(),
            'category' => $post->category ? [
                'name' => $post->category->name,
                'slug' => $post->category->slug,
            ] : null,
            'section' => $post->section,
            'is_featured' => $post->is_featured,
            'reading_minutes' => $post->readingMinutes(),
            'published_at' => $post->published_at?->toIso8601String(),
        ];
    }
}
