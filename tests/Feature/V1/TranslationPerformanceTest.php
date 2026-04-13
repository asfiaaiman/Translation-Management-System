<?php

namespace Tests\Feature\V1;

use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    public function test_plain_export_completes_within_budget_for_moderate_dataset(): void
    {
        Translation::withoutEvents(function (): void {
            for ($i = 0; $i < 800; $i++) {
                Translation::query()->create([
                    'key' => "perf.{$i}",
                    'locale' => ['en', 'fr', 'es'][$i % 3],
                    'content' => "body-{$i}",
                ]);
            }
        });

        $start = microtime(true);
        $response = $this->get('/api/v1/translations/export');
        $elapsedMs = (microtime(true) - $start) * 1000;

        $response->assertOk();
        $this->assertLessThan(1500, $elapsedMs, 'Export took longer than 1500ms');

        $json = json_decode($response->streamedContent(), true);
        $keyCount = 0;
        foreach ($json['data'] as $pairs) {
            $keyCount += count($pairs);
        }
        $this->assertSame(800, $keyCount);
    }
}
