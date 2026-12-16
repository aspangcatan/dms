<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A request is now a title, a category and additional information. */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('document_requests')->exists()) {
            throw new RuntimeException('Stopped: document_requests has rows, and this migration would delete their patient details and purpose. Decide what to do with them first.');
        }

        Schema::table('document_requests', function (Blueprint $table) {
            $table->dropIndex(['patient_hospital_number']);
        });
        Schema::table('document_requests', function (Blueprint $table) {
            $table->dropColumn([
                'patient_hospital_number', 'patient_last_name', 'patient_first_name', 'patient_middle_name',
                'patient_suffix', 'patient_birthdate', 'purpose',
            ]);
            $table->renameColumn('document_requested', 'title');
            $table->renameColumn('remarks', 'additional_information');
        });
    }

    public function down(): void
    {
        Schema::table('document_requests', function (Blueprint $table) {
            $table->renameColumn('title', 'document_requested');
            $table->renameColumn('additional_information', 'remarks');
            // Nullable here: existing rows have no values for these.
            $table->string('patient_hospital_number', 50)->nullable()->index();
            $table->string('patient_last_name', 100)->nullable();
            $table->string('patient_first_name', 100)->nullable();
            $table->string('patient_middle_name', 100)->nullable();
            $table->string('patient_suffix', 20)->nullable();
            $table->date('patient_birthdate')->nullable();
            $table->text('purpose')->nullable();
        });
    }
};
