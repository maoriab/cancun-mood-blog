<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Vista previa pública con el estilo de Cancún Mood.
 * Usa los mismos datos que entrega la API.
 */
class VistaController extends Controller
{
    public function home(Request $request): View
    {
        $category = $request->get('seccion');

        $posts = Post::published()
            ->with('category')
            ->when($category, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $category)))
            ->orderByDesc('published_at')
            ->get();

        $featured = $category ? null : (Post::published()->with('category')->where('is_featured', true)->first() ?? $posts->first());

        return view('vista.home', [
            'featured' => $featured,
            'posts' => $featured ? $posts->reject(fn ($p) => $p->is($featured)) : $posts,
            'categories' => Category::orderBy('sort_order')->get(),
            'current' => $category,
        ]);
    }

    public function show(string $slug): View
    {
        $post = Post::published()->with('category')->where('slug', $slug)->firstOrFail();

        $related = Post::published()
            ->with('category')
            ->whereKeyNot($post->id)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('vista.article', ['post' => $post, 'related' => $related, 'isPreview' => false]);
    }
}
