<?php

namespace Tests\Feature\V1;

use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class TranslationSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_search_filters_by_key_content_locale_and_tags(): void
    {
        $mobile = Tag::query()->firstOrCreate(['slug' => 'mobile'], ['name' => 'mobile']);
        $web = Tag::query()->firstOrCreate(['slug' => 'web'], ['name' => 'web']);

        $a = Translation::factory()->create([
            'key' => 'alpha.unique',
            'locale' => 'en',
            'content' => 'find me alpha',
        ]);
        $a->tags()->sync([$mobile->id]);

        $b = Translation::factory()->create([
            'key' => 'beta.other',
            'locale' => 'fr',
            'content' => 'beta text',
        ]);
        $b->tags()->sync([$web->id]);

        $this->getJson('/api/v1/translations/search?key=alpha')
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.key', 'alpha.unique');

        $this->getJson('/api/v1/translations/search?content=find%20me')
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);

        $this->getJson('/api/v1/translations/search?locale=fr')
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.key', 'beta.other');

        $this->getJson('/api/v1/translations/search?tags[]=mobile')
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
    }

    public function test_search_with_multiple_tags_uses_and_semantics(): void
    {
        $mobile = Tag::query()->firstOrCreate(['slug' => 'mobile'], ['name' => 'mobile']);
        $web = Tag::query()->firstOrCreate(['slug' => 'web'], ['name' => 'web']);

        $both = Translation::factory()->create(['key' => 'both.tags', 'locale' => 'en']);
        $both->tags()->sync([$mobile->id, $web->id]);

        $onlyMobile = Translation::factory()->create(['key' => 'only.m', 'locale' => 'en']);
        $onlyMobile->tags()->sync([$mobile->id]);

        $this->getJson('/api/v1/translations/search?tags[]=mobile&tags[]=web')
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.key', 'both.tags');
    }
}
