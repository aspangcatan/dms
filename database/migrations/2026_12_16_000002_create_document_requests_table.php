<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_requests', function (Blueprint $table) {
            $table->id();
            // Built from the row's own id just after insert, hence nullable.
            $table->string('reference_number', 30)->nullable()->unique();
            // *_by columns hold tdh_user.users ids: another database, so no foreign keys.
            $table->unsignedBigInteger('requested_by');

            $table->string('patient_hospital_number', 50)->index();
            $table->string('patient_last_name', 100);
            $table->string('patient_first_name', 100);
            $table->string('patient_middle_name', 100)->nullable();
            $table->string('patient_suffix', 20)->nullable();
            $table->date('patient_birthdate')->nullable();

            $table->foreignId('document_category_id')->constrained()->restrictOnDelete();
            $table->string('document_requested');
            $table->text('purpose');
            $table->text('remarks')->nullable();

            $table->string('status', 30)->index();
            foreach (['received', 'verified', 'approved', 'rejected', 'completed', 'closed', 'cancelled'] as $step) {
                $table->unsignedBigInteger("{$step}_by")->nullable();
                $table->dateTime("{$step}_at")->nullable();
            }
            $table->text('rejection_reason')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['requested_by', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_requests');
    }
};
