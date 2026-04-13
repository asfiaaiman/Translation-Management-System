<?php

namespace Tests\Feature\V1;

use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_store_creates_translation_with_tags(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/v1/translations', [
            'key' => 'greeting.hello',
            'locale' => 'en',
            'content' => 'Hello',
            'tags' => ['mobile', 'web'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.key', 'greeting.hello')
            ->assertJsonPath('data.tags', ['mobile', 'web']);

        $this->assertDatabaseHas('translations', [
            'key' => 'greeting.hello',
            'locale' => 'en',
            'content' => 'Hello',
        ]);
    }

    public function test_store_rejects_invalid_locale(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/translations', [
            'key' => 'k',
            'locale' => 'xx',
            'content' => 'x',
        ])->assertUnprocessable();
    }

    public function test_store_requires_authentication(): void
    {
        $this->postJson('/api/v1/translations', [
            'key' => 'k',
            'locale' => 'en',
            'content' => 'x',
        ])->assertUnauthorized();
    }

    public function test_show_requires_authentication(): void
    {
        $t = Translation::factory()->create();

        $this->getJson("/api/v1/translations/{$t->id}")
            ->assertUnauthorized();
    }

    public function test_show_returns_translation(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $t = Translation::factory()->create([
            'key' => 'a.b',
            'locale' => 'fr',
            'content' => 'Salut',
        ]);

        $this->getJson("/api/v1/translations/{$t->id}")
            ->assertOk()
            ->assertJsonPath('data.key', 'a.b')
            ->assertJsonPath('data.locale', 'fr');
    }

    public function test_update_changes_content_and_tags(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $t = Translation::factory()->create(['content' => 'old']);

        $this->putJson("/api/v1/translations/{$t->id}", [
            'content' => 'new',
            'tags' => ['desktop'],
        ])
            ->assertOk()
            ->assertJsonPath('data.content', 'new')
            ->assertJsonPath('data.tags', ['desktop']);
    }

    public function test_destroy_soft_deletes_translation(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $t = Translation::factory()->create();

        $this->deleteJson("/api/v1/translations/{$t->id}")
            ->assertOk();

        $this->assertSoftDeleted('translations', ['id' => $t->id]);
    }
}
