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
        Schema::create('translation_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key', 255)->unique();           // Translation keys should be unique
            $table->json('tags')->nullable();               // ["mobile", "web", "dashboard"]
            $table->string('context', 100)->nullable();     // Context like "auth", "profile"
            $table->timestamps();
            $table->softDeletes();

            // Indexes for searching and filtering
            $table->index('context');
            $table->index(['key']);

            // Following indexes the first tag value at path $[0].
            $table->string('tags_first', 255)->virtualAs("JSON_UNQUOTE(JSON_EXTRACT(`tags`, '$[0]'))")->nullable();
            $table->index('tags_first', 'translation_keys_tags_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_keys');
    }
};
