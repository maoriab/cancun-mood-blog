<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Usuario del panel: los datos salen de ADMIN_* en el .env
        $admin = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@cancunmood.test')],
            [
                'name' => env('ADMIN_NAME', 'Admin'),
                'password' => Hash::make(env('ADMIN_PASSWORD') ?: Str::random(24)),
                'email_verified_at' => now(),
            ]
        );

        // Las secciones del menú de Cancún Mood
        $secciones = ['Ciudad', 'Seguridad', 'Food', 'Agenda', 'Cultura', 'Noche', 'Playa + bienestar', 'Coberturas'];

        foreach ($secciones as $i => $nombre) {
            Category::updateOrCreate(['slug' => Str::slug($nombre)], ['name' => $nombre, 'sort_order' => $i + 1]);
        }

        // Notas de ejemplo (texto de prueba, bórralas cuando quieras)
        $ejemplos = [
            [
                'title' => 'Nota de ejemplo: cómo se ve una historia de portada',
                'excerpt' => 'Este es el resumen corto que aparece debajo del título y en las tarjetas de la portada.',
                'category' => 'ciudad',
                'is_featured' => true,
                'days' => 1,
            ],
            [
                'title' => 'Nota de ejemplo: cinco planes para el fin de semana',
                'excerpt' => 'Un resumen de prueba para ver cómo se acomodan las notas de agenda.',
                'category' => 'agenda',
                'is_featured' => false,
                'days' => 3,
            ],
            [
                'title' => 'Nota de ejemplo: dónde comer cerca del centro',
                'excerpt' => 'Texto de prueba para la sección Food.',
                'category' => 'food',
                'is_featured' => false,
                'days' => 5,
            ],
        ];

        foreach ($ejemplos as $e) {
            $slug = Str::slug($e['title']);

            $post = Post::withTrashed()->firstOrNew(['slug' => $slug]);
            $post->fill([
                'title' => $e['title'],
                'excerpt' => $e['excerpt'],
                'content' => '<p>Este es un párrafo de prueba. Aquí va el texto completo de la nota, escrito desde el editor del panel.</p>'
                    .'<h2>Un subtítulo de ejemplo</h2>'
                    .'<p>Puedes usar subtítulos, listas, enlaces e imágenes. Todo eso llega igual por la API.</p>'
                    .'<ul><li>Primer punto</li><li>Segundo punto</li></ul>',
                'section' => 'Local Mood',
                'status' => 'published',
                'published_at' => now()->subDays($e['days']),
                'is_featured' => $e['is_featured'],
                'category_id' => Category::where('slug', $e['category'])->value('id'),
            ]);
            $post->user_id = $admin->id;
            $post->save();
        }
    }
}
