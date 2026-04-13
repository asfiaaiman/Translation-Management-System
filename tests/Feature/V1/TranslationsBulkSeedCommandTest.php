<?php

namespace Tests\Feature\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TranslationsBulkSeedCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_seed_inserts_requested_rows(): void
    {
        Artisan::call('translations:bulk-seed', ['count' => 120, '--chunk' => 40]);

        $this->assertSame(120, (int) DB::table('translations')->count());
        $this->assertGreaterThan(0, (int) DB::table('tag_translation')->count());
    }
}
