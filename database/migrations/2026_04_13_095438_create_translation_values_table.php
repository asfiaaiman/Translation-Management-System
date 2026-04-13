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
        Schema::create('translation_values', function (Blueprint $table) {
            $table->id();

            $table->foreignId('translation_key_id')
                  ->constrained('translation_keys')
                  ->onDelete('cascade');                    // Delete values if key is deleted

            $table->string('language_code', 10);
            $table->text('value');                          // The actual translated text

            $table->timestamps();
            $table->softDeletes();

            // Unique constraint: One value per key + language
            $table->unique(['translation_key_id', 'language_code']);

            // Foreign key to languages table
            $table->foreign('language_code')
                  ->references('code')
                  ->on('languages')
                  ->onDelete('cascade');

            // Performance indexes
            $table->index('language_code');
            $table->index(['translation_key_id', 'language_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_values');
    }
};
