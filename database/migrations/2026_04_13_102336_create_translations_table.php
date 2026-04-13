<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();

            $table->string('key', 255)->index();                    // Unique per locale
            $table->string('locale', 10)->index();                  // en, fr, es, ar, etc.
            $table->text('content');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['key', 'locale']);                      // Prevent duplicates
            $table->index(['locale', 'key']);                       // Fast locale + key lookups
            $table->index('locale');                                // Quick filtering by language
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
