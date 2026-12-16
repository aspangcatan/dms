<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\DocumentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class DocumentRequestFactory extends Factory
{
    public function definition()
    {
        return [
            'reference_number' => 'TEST-' . $this->faker->unique()->numerify('######'),
            'requested_by' => 1,
            'patient_hospital_number' => $this->faker->numerify('##########'),
            'patient_last_name' => $this->faker->lastName(),
            'patient_first_name' => $this->faker->firstName(),
            'document_category_id' => DocumentCategory::factory(),
            'document_requested' => 'Discharge summary',
            'purpose' => 'Continuity of care',
            'status' => RequestStatus::Processing,
        ];
    }
}
