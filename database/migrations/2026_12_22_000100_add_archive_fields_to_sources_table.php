<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sources', function (Blueprint $table) {
            // Stable identity of an archive across versions, e.g. "wikipedia_de_climate-change:mini".
            $table->string('external_id')->nullable();
            // Name under which Kiwix currently serves it, e.g. "wikipedia_de_climate-change_mini_2026-10".
            $table->string('book')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('article_count')->nullable();
            $table->unique(['type', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('sources', function (Blueprint $table) {
            $table->dropUnique(['type', 'external_id']);
            $table->dropColumn(['external_id', 'book', 'description', 'article_count']);
        });
    }
};
