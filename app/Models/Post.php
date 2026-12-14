<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Post extends Model
{
    use SoftDeletes;

    /** Días que un artículo pasa en la papelera antes de poder borrarse sola. */
    public const DIAS_PAPELERA = 30;

    protected $fillable = [
        'category_id', 'title', 'slug', 'excerpt', 'content', 'section',
        'status', 'published_at', 'is_featured', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Solo artículos publicados cuya fecha ya llegó. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->lte(now());
    }

    public function coverUrl(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        // Una portada importada que no se pudo descargar se queda como URL completa.
        return str_starts_with($this->cover_image, 'http')
            ? $this->cover_image
            : Storage::disk('uploads')->url($this->cover_image);
    }

    /** Contenido con las imágenes del editor como URL absolutas (para la API). */
    public function contentWithAbsoluteUrls(): string
    {
        $base = rtrim(config('app.url'), '/');

        return preg_replace('/(src|href)="\/storage\//', '$1="'.$base.'/storage/', (string) $this->content);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->content)) / 220));
    }

    /** Slug único a partir de un texto, ignorando el artículo actual. */
    public static function uniqueSlug(string $text, ?int $ignoreId = null): string
    {
        $base = Str::slug($text) ?: 'articulo';
        $slug = $base;
        $i = 2;

        while (static::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
