<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_shares', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            // The exact grant this share depends on, so a later grant never revives it.
            $table->foreignId('document_access_grant_id')->constrained()->restrictOnDelete();
            $table->foreignId('request_document_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('owner_user_id')->index();
            $table->unsignedBigInteger('recipient_user_id');
            $table->boolean('can_download')->default(false);
            $table->unsignedBigInteger('shared_by');
            $table->dateTime('shared_at');
            $table->dateTime('expires_at')->index();
            $table->unsignedBigInteger('revoked_by')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->string('status', 20)->index();
            // "<grant>:<recipient>" while active; see document_access_grants.active_key.
            $table->string('active_key', 60)->nullable()->unique();
            $table->timestamps();

            $table->index(['recipient_user_id', 'request_document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_shares');
    }
};
