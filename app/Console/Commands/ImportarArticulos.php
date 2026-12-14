<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Pasa al panel los artículos que ya estaban publicados en cancunmood.com
 * (database/seeders/data/notas-cancunmood.php) y descarga sus imágenes.
 */
class ImportarArticulos extends Command
{
    protected $signature = 'articulos:importar
        {--actualizar : Sobrescribe los artículos que ya existan con el mismo slug}
        {--sin-imagenes : No descarga las imágenes; las deja apuntando al blog anterior}';

    protected $description = 'Importa los artículos publicados en cancunmood.com y descarga sus imágenes';

    public function handle(): int
    {
        $notas = require database_path('seeders/data/notas-cancunmood.php');
        $autor = User::orderBy('id')->value('id');

        // Las notas de ejemplo del seeder viejo ya no hacen falta.
        $ejemplos = Post::withTrashed()->where('slug', 'like', 'nota-de-ejemplo-%')->get();
        foreach ($ejemplos as $ejemplo) {
            $ejemplo->forceDelete();
        }
        if ($ejemplos->isNotEmpty()) {
            $this->line("Borré {$ejemplos->count()} notas de ejemplo del seeder viejo.");
        }

        foreach ($notas as $nota) {
            $post = Post::withTrashed()->firstWhere('slug', $nota['slug']);

            if ($post && ! $this->option('actualizar')) {
                $this->line("· Ya existe, la dejo igual: {$nota['title']}");
                continue;
            }

            $post ??= new Post(['slug' => $nota['slug']]);
            $post->slug = $nota['slug'];

            $category = Category::firstOrCreate(
                ['slug' => $nota['category']],
                ['name' => ucfirst($nota['category']), 'sort_order' => (int) Category::max('sort_order') + 1]
            );

            $post->fill([
                'title' => $nota['title'],
                'excerpt' => $nota['excerpt'],
                'content' => $this->localizarImagenes($nota['content'], $nota['slug']),
                'section' => $nota['section'],
                'status' => 'published',
                'is_featured' => $nota['is_featured'],
                'seo_title' => $nota['seo_title'],
                'seo_description' => $nota['seo_description'],
                'category_id' => $category->id,
            ]);
            $post->published_at = Carbon::parse($nota['published_at'])->setTimezone(config('app.timezone'));
            $post->cover_image = $this->descargar($nota['cover'], 'posts/'.$nota['slug']) ?? $nota['cover'];
            $post->user_id ??= $autor;
            $post->deleted_at = null;
            $post->save();

            if ($post->is_featured) {
                Post::whereKeyNot($post->id)->where('is_featured', true)->update(['is_featured' => false]);
            }

            $this->info("✓ {$nota['title']}");
        }

        $this->newLine();
        $this->info('Listo. Revisa los artículos en el panel.');

        return self::SUCCESS;
    }

    /** Descarga las imágenes del contenido y cambia sus src por /storage/... */
    private function localizarImagenes(string $html, string $slug): string
    {
        return preg_replace_callback('/src="(https?:\/\/[^"]+)"/', function ($m) use ($slug) {
            $local = $this->descargar($m[1], 'editor/'.$slug);

            return 'src="'.($local ? '/storage/'.$local : $m[1]).'"';
        }, $html);
    }

    /** Guarda la imagen en public/storage/{carpeta}/ y regresa su ruta relativa, o null si no se pudo. */
    private function descargar(string $url, string $carpeta): ?string
    {
        if ($this->option('sin-imagenes')) {
            return null;
        }

        $ruta = $carpeta.'/'.basename(parse_url($url, PHP_URL_PATH));

        if (Storage::disk('uploads')->exists($ruta)) {
            return $ruta;
        }

        try {
            $res = Http::timeout(30)->retry(2, 500, throw: false)->get($url);
        } catch (\Throwable $e) {
            $res = null;
        }

        if (! $res || ! $res->successful() || ! str_starts_with((string) $res->header('Content-Type'), 'image/')) {
            $this->warn("  No pude descargar {$url}; la dejo apuntando al blog anterior.");

            return null;
        }

        Storage::disk('uploads')->put($ruta, $res->body());

        return $ruta;
    }
}
