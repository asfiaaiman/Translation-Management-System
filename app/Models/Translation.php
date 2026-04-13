<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Translation extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'key',
        'locale',
        'content',
    ];

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    public function scopeForLocale($query, string $locale)
    {
        return $query->where('locale', $locale);
    }

    public function scopeWithLocales($query, array $locales)
    {
        return $query->whereIn('locale', $locales);
    }

    public function scopeByTagSlugs($query, array $slugs)
    {
        foreach ($slugs as $slug) {
            $query->whereHas('tags', fn ($q) => $q->where('slug', $slug));
        }

        return $query;
    }

    public static function supportedLocales(): array
    {
        return config('supported_locales.locales', ['en']);
    }

    public static function isValidLocale(string $locale): bool
    {
        return in_array($locale, self::supportedLocales(), true);
    }

    public function syncTagsFromSlugs(?array $slugs): void
    {
        if ($slugs === null || $slugs === []) {
            $this->tags()->sync([]);

            return;
        }

        $ids = [];
        foreach ($slugs as $raw) {
            $slug = strtolower(trim((string) $raw));
            if ($slug === '') {
                continue;
            }
            $tag = Tag::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $slug]
            );
            $ids[] = $tag->id;
        }

        $this->tags()->sync(array_values(array_unique($ids)));
    }
}
