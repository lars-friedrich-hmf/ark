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
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('topic')->nullable()->index();
            $table->string('language', 8)->default('de');
            $table->text('excerpt')->nullable();
            $table->longText('body');
            // Lowercased plain text of title, excerpt and body. SQLite's LIKE only
            // folds ASCII case, so umlauts are normalised in PHP before storing.
            $table->longText('search_text');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
