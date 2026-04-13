<?php

namespace Tests\Unit;

use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_tags_from_slugs_creates_tags_and_pivot(): void
    {
        $t = Translation::factory()->create();
        $t->syncTagsFromSlugs(['mobile', 'web']);

        $this->assertDatabaseHas('tags', ['slug' => 'mobile']);
        $this->assertSame(2, $t->tags()->count());
    }

    public function test_scope_by_tag_slugs_filters_and_combines_with_and(): void
    {
        $mobile = Tag::query()->firstOrCreate(['slug' => 'mobile'], ['name' => 'mobile']);
        $web = Tag::query()->firstOrCreate(['slug' => 'web'], ['name' => 'web']);

        $a = Translation::factory()->create(['key' => 'a']);
        $a->tags()->sync([$mobile->id, $web->id]);

        $b = Translation::factory()->create(['key' => 'b']);
        $b->tags()->sync([$mobile->id]);

        $ids = Translation::query()->byTagSlugs(['mobile', 'web'])->pluck('id');
        $this->assertCount(1, $ids);
        $this->assertTrue($ids->contains($a->id));
    }

    public function test_sync_tags_from_slugs_empty_clears_pivot(): void
    {
        $t = Translation::factory()->create();
        $t->syncTagsFromSlugs(['mobile']);
        $this->assertSame(1, $t->tags()->count());

        $t->syncTagsFromSlugs([]);
        $this->assertSame(0, $t->tags()->count());
    }

    public function test_scope_by_tag_slugs_with_empty_array_is_noop(): void
    {
        Translation::factory()->count(2)->create();
        $this->assertSame(2, Translation::query()->byTagSlugs([])->count());
    }
}
