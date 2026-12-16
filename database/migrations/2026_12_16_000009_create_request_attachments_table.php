<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_attachments', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('document_request_id')->constrained()->restrictOnDelete();
            // Null when attached to the request form itself rather than to a message.
            $table->foreignId('request_activity_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('original_filename');
            $table->string('storage_disk', 50);
            $table->string('storage_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->char('sha256', 64);
            $table->unsignedBigInteger('uploaded_by');
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_attachments');
    }
};
