<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\VistaController;
use Illuminate\Support\Facades\Route;

// Vista previa pública (mismo diseño que cancunmood.com)
Route::get('/', [VistaController::class, 'home'])->name('vista.home');
Route::get('/articulos/{slug}', [VistaController::class, 'show'])->name('vista.show');

// Panel de administración
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.posts.index'));

    Route::get('notas/papelera', [PostController::class, 'trash'])->name('posts.trash');
    Route::put('notas/papelera/{id}', [PostController::class, 'restore'])->name('posts.restore');
    Route::delete('notas/papelera/{id}', [PostController::class, 'forceDelete'])->name('posts.forceDelete');
    Route::get('notas/{post}/vista-previa', [PostController::class, 'preview'])->name('posts.preview');
    Route::post('editor/imagenes', [PostController::class, 'uploadImage'])->name('editor.upload');

    Route::resource('notas', PostController::class)
        ->except('show')
        ->parameters(['notas' => 'post'])
        ->names('posts');

    Route::resource('secciones', CategoryController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['secciones' => 'category'])
        ->names('categories');

    Route::view('api', 'admin.api')->name('api');
});

// Breeze redirige aquí después de iniciar sesión
Route::middleware('auth')->get('/dashboard', fn () => redirect()->route('admin.posts.index'))->name('dashboard');

require __DIR__.'/auth.php';
