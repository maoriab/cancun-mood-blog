<?php

namespace Database\Seeders;

use App\Models\Category;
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
                'is_admin' => true,
            ]
        );

        // Las secciones del menú de Cancún Mood
        $secciones = ['Ciudad', 'Seguridad', 'Food', 'Agenda', 'Cultura', 'Noche', 'Playa + bienestar', 'Coberturas'];

        foreach ($secciones as $i => $nombre) {
            Category::updateOrCreate(['slug' => Str::slug($nombre)], ['name' => $nombre, 'sort_order' => $i + 1]);
        }

        // Los artículos de cancunmood.com se cargan aparte con: php artisan articulos:importar
    }
}
