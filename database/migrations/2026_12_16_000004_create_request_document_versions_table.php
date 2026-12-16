<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_document_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('original_filename');
            $table->string('storage_disk', 50);
            $table->string('storage_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->char('sha256', 64);
            $table->text('replacement_reason')->nullable();
            $table->unsignedBigInteger('uploaded_by');
            $table->dateTime('uploaded_at');

            $table->unique(['request_document_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_document_versions');
    }
};
