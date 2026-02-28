<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('external_id')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->string('author')->nullable();
            $table->string('source_name');
            $table->string('api_provider'); // newsapi, guardian, nytimes
            $table->foreignId('source_id')->nullable()->constrained('sources')->nullOnDelete();
            $table->string('category')->nullable();
            $table->string('url')->unique();
            $table->string('url_to_image')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index(['api_provider', 'published_at']);
            $table->index(['category', 'published_at']);
            $table->index(['author', 'published_at']);
            $table->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
