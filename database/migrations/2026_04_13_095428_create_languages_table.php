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
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10);           // e.g., 'en', 'fr', 'es', 'zh-CN'
            $table->string('name', 100);                     // English, French, Espanol
            $table->boolean('is_active')->default(true);
            $table->softDeletes(); // For soft deleting languages
            $table->timestamps();

            // Indexes for performance
            $table->unique('code');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('languages');
    }
};
