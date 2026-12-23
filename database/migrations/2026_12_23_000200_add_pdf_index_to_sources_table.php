<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What the search knows about the PDF documents of a source. The text itself lives in a file of its own.
        Schema::table('sources', function (Blueprint $table): void {
            $table->string('pdf_status')->nullable();
            // The archive version the text was read from. A newer version is read again.
            $table->string('pdf_indexed_book')->nullable();
            $table->unsignedInteger('pdf_documents')->default(0);
            $table->unsignedInteger('pdf_pages')->default(0);
            $table->unsignedInteger('pdf_text_pages')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('sources', function (Blueprint $table): void {
            $table->dropColumn(['pdf_status', 'pdf_indexed_book', 'pdf_documents', 'pdf_pages', 'pdf_text_pages']);
        });
    }
};
