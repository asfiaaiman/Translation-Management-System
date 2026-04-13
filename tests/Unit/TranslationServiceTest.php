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
}
