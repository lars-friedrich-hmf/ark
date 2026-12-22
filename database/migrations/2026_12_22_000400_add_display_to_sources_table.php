<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sources', function (Blueprint $table) {
            // "reader": pages are cleaned and shown in ARK's own layout. "original": the archive's
            // own pages run in a sandboxed frame, for archives that are small web applications.
            $table->string('display', 16)->default('reader');
        });
    }

    public function down(): void
    {
        Schema::table('sources', function (Blueprint $table) {
            $table->dropColumn('display');
        });
    }
};
