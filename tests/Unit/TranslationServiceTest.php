<?php

namespace Tests\Unit;

use App\Models\Translation;
use App\Services\API\V1\Translation\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_fingerprint_changes_after_update(): void
    {
        $service = new TranslationService;
        $a = $service->exportFingerprint();
        $this->assertStringStartsWith('W/"', $a['etag']);

        Translation::factory()->create();

        $b = $service->exportFingerprint();
        $this->assertNotSame($a['etag'], $b['etag']);
    }

    public function test_store_or_update_throws_for_bad_locale(): void
    {
        $service = new TranslationService;
        $this->expectException(\InvalidArgumentException::class);
        $service->storeOrUpdate([
            'key' => 'k',
            'locale' => 'invalid',
            'content' => 'c',
        ]);
    }

    public function test_stream_plain_export_outputs_valid_json(): void
    {
        Translation::factory()->create([
            'key' => 'x',
            'locale' => 'fr',
            'content' => 'y',
        ]);

        $service = new TranslationService;
        $buffer = '';
        $service->streamPlainExport(function (string $chunk) use (&$buffer): void {
            $buffer .= $chunk;
        });

        $json = json_decode($buffer, true);
        $this->assertIsArray($json);
        $this->assertSame('y', $json['data']['fr']['x']);
    }

    public function test_update_and_delete(): void
    {
        $service = new TranslationService;
        $t = $service->storeOrUpdate([
            'key' => 'k.del',
            'locale' => 'en',
            'content' => 'a',
            'tags' => ['web'],
        ]);

        $updated = $service->update($t, ['content' => 'b', 'tags' => ['mobile']]);
        $this->assertSame('b', $updated->content);
        $this->assertSame(['mobile'], $updated->tags->pluck('slug')->sort()->values()->all());

        $this->assertTrue($service->delete($updated));
        $this->assertSoftDeleted('translations', ['id' => $t->id]);
    }

    public function test_search_applies_combined_filters(): void
    {
        $service = new TranslationService;
        $service->storeOrUpdate([
            'key' => 's.a',
            'locale' => 'fr',
            'content' => 'needle',
            'tags' => ['desktop'],
        ]);
        $service->storeOrUpdate([
            'key' => 's.b',
            'locale' => 'en',
            'content' => 'needle',
            'tags' => ['desktop'],
        ]);

        $page = $service->search([
            'locale' => 'fr',
            'content' => 'needle',
            'tags' => ['desktop'],
            'per_page' => 10,
        ]);

        $this->assertSame(1, $page->total());
        $this->assertSame('s.a', $page->items()[0]->key);
    }

    public function test_stream_metadata_export_outputs_valid_json(): void
    {
        Translation::withoutEvents(function (): void {
            Translation::query()->create([
                'key' => 'm.k',
                'locale' => 'es',
                'content' => 'v',
            ])->syncTagsFromSlugs(['web']);
        });

        $service = new TranslationService;
        $buffer = '';
        $service->streamMetadataExport(function (string $chunk) use (&$buffer): void {
            $buffer .= $chunk;
        });

        $json = json_decode($buffer, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('translations', $json);
        $this->assertArrayHasKey('es', $json['translations']);
        $this->assertSame('m.k', $json['translations']['es'][0]['key']);
        $this->assertContains('web', $json['translations']['es'][0]['tags']);
    }
}
