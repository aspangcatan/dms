<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_access_extensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_access_grant_id')->constrained()->restrictOnDelete();
            $table->dateTime('previous_expires_at');
            $table->dateTime('new_expires_at');
            $table->text('reason');
            $table->unsignedBigInteger('extended_by');
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_access_extensions');
    }
};
