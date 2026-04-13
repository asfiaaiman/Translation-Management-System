<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TranslationsBulkSeedCommand extends Command
{
    protected $signature = 'translations:bulk-seed
                            {count=100000 : Number of translation rows to insert}
                            {--chunk=2000 : Rows per insert batch}';

    protected $description = 'Insert large volumes of translation rows with tags for performance testing';

    public function handle(): int
    {
        $count = max(1, (int) $this->argument('count'));
        $chunkSize = max(1, (int) $this->option('chunk'));
        $locales = Translation::supportedLocales();

        $this->ensureDefaultTags();

        $tagIds = DB::table('tags')->pluck('id')->all();
        if ($tagIds === []) {
            $this->error('No tags available.');

            return self::FAILURE;
        }

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $inserted = 0;
        $now = now();

        DB::transaction(function () use ($count, $chunkSize, $locales, $tagIds, $now, $bar, &$inserted): void {
            while ($inserted < $count) {
                $batch = min($chunkSize, $count - $inserted);
                $translationRows = [];
                $pivotRows = [];

                for ($i = 0; $i < $batch; $i++) {
                    $n = $inserted + $i;
                    $locale = $locales[$n % count($locales)];
                    $translationRows[] = [
                        'key' => "seed.{$n}.{$locale}",
                        'locale' => $locale,
                        'content' => "Content {$n} ({$locale})",
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('translations')->insert($translationRows);

                $maxId = (int) DB::table('translations')->max('id');
                $startId = $maxId - $batch + 1;

                for ($id = $startId; $id <= $maxId; $id++) {
                    shuffle($tagIds);
                    foreach (array_slice($tagIds, 0, min(2, count($tagIds))) as $tagId) {
                        $pivotRows[] = [
                            'translation_id' => $id,
                            'tag_id' => $tagId,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if ($pivotRows !== []) {
                    DB::table('tag_translation')->insert($pivotRows);
                }

                $inserted += $batch;
                $bar->advance($batch);
            }
        });

        $bar->finish();
        $this->newLine();
        $this->info("Inserted {$count} translation rows.");

        return self::SUCCESS;
    }

    private function ensureDefaultTags(): void
    {
        if (DB::table('tags')->exists()) {
            return;
        }

        $now = now();
        foreach (['mobile', 'desktop', 'web', 'auth'] as $slug) {
            DB::table('tags')->insert([
                'slug' => $slug,
                'name' => $slug,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
