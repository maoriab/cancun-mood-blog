<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Este proyecto no tiene sitio público: el sitio real (cancunmood.com) lee los artículos por la API.
Route::redirect('/', '/admin');

// Panel de administración
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.posts.index'));

    Route::get('articulos/papelera', [PostController::class, 'trash'])->name('posts.trash');
    Route::put('articulos/papelera/{id}', [PostController::class, 'restore'])->name('posts.restore');
    Route::delete('articulos/papelera/{id}', [PostController::class, 'forceDelete'])->name('posts.forceDelete');
    Route::get('articulos/{post}/vista-previa', [PostController::class, 'preview'])->name('posts.preview');
    Route::post('editor/imagenes', [PostController::class, 'uploadImage'])->name('editor.upload');

    Route::resource('articulos', PostController::class)
        ->except('show')
        ->parameters(['articulos' => 'post'])
        ->names('posts');

    Route::resource('secciones', CategoryController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['secciones' => 'category'])
        ->names('categories');

    Route::resource('usuarios', UserController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middleware('can:manage-users')
        ->parameters(['usuarios' => 'user'])
        ->names('users');

    Route::view('api', 'admin.api')->name('api');
});

// Breeze redirige aquí después de iniciar sesión
Route::middleware('auth')->get('/dashboard', fn () => redirect()->route('admin.posts.index'))->name('dashboard');

require __DIR__.'/auth.php';
