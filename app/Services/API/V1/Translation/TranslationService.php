<?php

namespace App\Services\API\V1\Translation;

use App\Contracts\TranslationServiceContract;
use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class TranslationService implements TranslationServiceContract
{
    public function storeOrUpdate(array $data): Translation
    {
        if (! Translation::isValidLocale($data['locale'])) {
            throw new \InvalidArgumentException("Unsupported locale: {$data['locale']}");
        }

        $translation = Translation::query()->updateOrCreate(
            ['key' => $data['key'], 'locale' => $data['locale']],
            ['content' => $data['content']]
        );

        if (array_key_exists('tags', $data)) {
            $translation->syncTagsFromSlugs($data['tags']);
        }

        return $translation->load('tags');
    }

    public function update(Translation $translation, array $data): Translation
    {
        $translation->update([
            'content' => $data['content'] ?? $translation->content,
        ]);

        if (array_key_exists('tags', $data)) {
            $translation->syncTagsFromSlugs($data['tags']);
        }

        return $translation->fresh(['tags']);
    }

    public function delete(Translation $translation): bool
    {
        return (bool) $translation->delete();
    }

    public function search(array $filters): LengthAwarePaginator
    {
        $table = (new Translation)->getTable();
        $query = Translation::query()
            ->select([
                "{$table}.id",
                "{$table}.key",
                "{$table}.locale",
                "{$table}.content",
                "{$table}.created_at",
                "{$table}.updated_at",
            ])
            ->with(['tags:id,slug']);

        if (! empty($filters['locale'])) {
            $query->forLocale($filters['locale']);
        }

        if (! empty($filters['key'])) {
            $query->where('key', 'like', '%'.$filters['key'].'%');
        }

        if (! empty($filters['content'])) {
            $query->where('content', 'like', '%'.$filters['content'].'%');
        }

        if (! empty($filters['tags']) && is_array($filters['tags'])) {
            $query->byTagSlugs($filters['tags']);
        }

        $perPage = $filters['per_page'] ?? 15;

        return $query
            ->orderBy('locale')
            ->orderBy('key')
            ->paginate($perPage);
    }

    public function exportFingerprint(): array
    {
        $row = Translation::query()
            ->selectRaw('MAX(updated_at) as max_u, COUNT(*) as c')
            ->first();

        $max = $row?->max_u;
        $count = (int) ($row?->c ?? 0);
        $payload = ($max ? (string) $max : '0').':'.$count;
        $etag = 'W/"'.hash('sha256', $payload).'"';

        return [
            'etag' => $etag,
            'last_modified' => $max ? Carbon::parse($max) : null,
        ];
    }

    public function streamPlainExport(callable $write): void
    {
        $write('{"success":true,"timestamp":');
        $write(json_encode(now()->toIso8601String(), JSON_THROW_ON_ERROR));
        $write(',"data":{');

        $query = Translation::query()
            ->select(['locale', 'key', 'content'])
            ->orderBy('locale')
            ->orderBy('key');

        $currentLocale = null;
        $firstKeyInLocale = true;

        foreach ($query->cursor() as $row) {
            if ($currentLocale !== $row->locale) {
                if ($currentLocale !== null) {
                    $write('}');
                    $write(',');
                }
                $write(json_encode($row->locale, JSON_THROW_ON_ERROR));
                $write(':{');
                $currentLocale = $row->locale;
                $firstKeyInLocale = true;
            }

            if (! $firstKeyInLocale) {
                $write(',');
            }

            $write(json_encode($row->key, JSON_THROW_ON_ERROR));
            $write(':');
            $write(json_encode($row->content, JSON_THROW_ON_ERROR));
            $firstKeyInLocale = false;
        }

        if ($currentLocale !== null) {
            $write('}');
        }

        $write('}}');
    }

    public function streamMetadataExport(callable $write): void
    {
        $locales = Translation::supportedLocales();
        $default = config('supported_locales.default_locale', 'en');

        $write('{"timestamp":');
        $write(json_encode(now()->toIso8601String(), JSON_THROW_ON_ERROR));
        $write(',"locales":');
        $write(json_encode($locales, JSON_THROW_ON_ERROR));
        $write(',"default_locale":');
        $write(json_encode($default, JSON_THROW_ON_ERROR));
        $write(',"translations":{');

        $firstLocale = true;
        foreach ($locales as $locale) {
            if (! $firstLocale) {
                $write(',');
            }
            $firstLocale = false;

            $write(json_encode($locale, JSON_THROW_ON_ERROR));
            $write(':[');

            $firstItem = true;
            foreach (
                Translation::query()
                    ->forLocale($locale)
                    ->with(['tags:id,slug'])
                    ->orderBy('key')
                    ->lazy() as $translation
            ) {
                if (! $firstItem) {
                    $write(',');
                }
                $firstItem = false;

                $item = [
                    'key' => $translation->key,
                    'content' => $translation->content,
                    'tags' => $translation->tags->pluck('slug')->values()->all(),
                    'updated_at' => $translation->updated_at?->toIso8601String(),
                ];
                $write(json_encode($item, JSON_THROW_ON_ERROR));
            }

            $write(']');
        }

        $write('}}');
    }
}
