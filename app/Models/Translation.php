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
        $table = $query->getModel()->getTable();

        return $query->where("{$table}.locale", $locale);
    }

    public function scopeWithLocales($query, array $locales)
    {
        return $query->whereIn('locale', $locales);
    }

    public function scopeByTagSlugs($query, array $slugs)
    {
        $normalized = array_values(array_unique(array_filter(array_map(
            static fn ($s) => strtolower(trim((string) $s)),
            $slugs
        ))));

        if ($normalized === []) {
            return $query;
        }

        $expected = count($normalized);
        $table = $query->getModel()->getTable();

        return $query->whereIn("{$table}.id", function ($sub) use ($normalized, $expected) {
            $sub->select('tag_translation.translation_id')
                ->from('tag_translation')
                ->join('tags', 'tags.id', '=', 'tag_translation.tag_id')
                ->whereIn('tags.slug', $normalized)
                ->groupBy('tag_translation.translation_id')
                ->havingRaw('COUNT(DISTINCT tags.slug) = ?', [$expected]);
        });
    }

    public static function supportedLocales(): array
    {
        $locales = config('supported_locales.locales', ['en']);

        return is_array($locales) ? $locales : ['en'];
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
