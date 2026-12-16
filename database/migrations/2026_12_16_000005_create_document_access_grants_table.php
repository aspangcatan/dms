<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_access_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_document_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->boolean('can_download')->default(false);
            $table->boolean('can_share')->default(false);
            $table->unsignedBigInteger('granted_by');
            $table->dateTime('granted_at');
            $table->dateTime('expires_at')->index();
            $table->unsignedBigInteger('revoked_by')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->string('status', 20)->index();
            // "<document>:<user>" while active, null once expired or revoked: the
            // unique index allows one active grant and any number of past ones.
            $table->string('active_key', 60)->nullable()->unique();
            $table->dateTime('expiry_reminded_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'request_document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_access_grants');
    }
};
