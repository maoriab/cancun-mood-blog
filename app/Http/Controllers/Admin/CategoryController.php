<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('posts')->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        $data = $request->validate([
            'name' => 'required|string|max:80',
            'slug' => 'required|string|max:80|unique:categories,slug',
        ], [], ['name' => 'nombre']);

        $data['sort_order'] = (int) Category::max('sort_order') + 1;
        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Sección creada.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        $data = $request->validate([
            'name' => 'required|string|max:80',
            'slug' => ['required', 'string', 'max:80', Rule::unique('categories', 'slug')->ignore($category->id)],
        ], [], ['name' => 'nombre']);

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Sección actualizada.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Los artículos de esta sección se quedan sin sección (no se borran).
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Sección eliminada.');
    }
}
