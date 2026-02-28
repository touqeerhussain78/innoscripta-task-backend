<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->json('preferred_sources')->nullable();    // e.g. ["newsapi", "guardian"]
            $table->json('preferred_categories')->nullable(); // e.g. ["technology", "science"]
            $table->json('preferred_authors')->nullable();    // e.g. ["John Doe"]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};
