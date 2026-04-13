<?php

namespace Tests\Feature\V1;

use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class TranslationExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_export_returns_nested_json_by_locale(): void
    {
        $t = Translation::factory()->create([
            'key' => 'k1',
            'locale' => 'en',
            'content' => 'v1',
        ]);
        $t->syncTagsFromSlugs(['web']);

        $response = $this->get('/api/v1/translations/export');
        $response->assertOk();
        $response->assertHeader('Cache-Control');
        $response->assertHeader('ETag');

        $json = json_decode($response->streamedContent(), true);
        $this->assertIsArray($json);
        $this->assertTrue($json['success']);
        $this->assertSame('v1', $json['data']['en']['k1']);
    }

    public function test_export_returns_not_modified_when_etag_matches(): void
    {
        Translation::factory()->count(2)->create();

        $first = $this->get('/api/v1/translations/export');
        $etag = $first->headers->get('ETag');
        $this->assertNotEmpty($etag);

        $this->withHeaders(['If-None-Match' => $etag])
            ->get('/api/v1/translations/export')
            ->assertStatus(304);
    }

    public function test_export_with_metadata_returns_not_modified_when_etag_matches(): void
    {
        Translation::factory()->create();

        $first = $this->get('/api/v1/translations/export-with-metadata');
        $etag = $first->headers->get('ETag');
        $this->assertNotEmpty($etag);

        $this->withHeaders(['If-None-Match' => $etag])
            ->get('/api/v1/translations/export-with-metadata')
            ->assertStatus(304);
    }

    public function test_export_with_metadata_includes_tags(): void
    {
        $t = Translation::factory()->create([
            'key' => 'meta.k',
            'locale' => 'es',
            'content' => 'hola',
        ]);
        $t->syncTagsFromSlugs(['mobile']);

        $response = $this->get('/api/v1/translations/export-with-metadata');
        $response->assertOk();

        $json = json_decode($response->streamedContent(), true);
        $this->assertContains('es', $json['locales']);
        $this->assertArrayHasKey('es', $json['translations']);
        $this->assertSame('meta.k', $json['translations']['es'][0]['key']);
        $this->assertContains('mobile', $json['translations']['es'][0]['tags']);
    }

    public function test_locales_endpoint_lists_configured_locales(): void
    {
        $response = $this->getJson('/api/v1/translations/locales');
        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('default_locale', 'en')
            ->assertHeader('ETag')
            ->assertHeader('Cache-Control')
            ->assertHeader('CDN-Cache-Control');

        $this->assertStringContainsString('max-age=300', $response->headers->get('CDN-Cache-Control', ''));
    }

    public function test_locales_returns_not_modified_when_etag_matches(): void
    {
        $first = $this->getJson('/api/v1/translations/locales');
        $etag = $first->headers->get('ETag');
        $this->assertNotEmpty($etag);

        $this->withHeaders(['If-None-Match' => $etag])
            ->getJson('/api/v1/translations/locales')
            ->assertStatus(304);
    }
}
