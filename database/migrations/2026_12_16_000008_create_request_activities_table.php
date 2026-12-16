<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_request_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('user_id')->nullable(); // null = the system itself
            $table->string('activity_type', 40);
            $table->text('message');
            $table->json('metadata')->nullable();
            $table->dateTime('created_at');

            $table->index(['document_request_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_activities');
    }
};
