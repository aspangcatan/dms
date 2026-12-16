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
            'title' => 'Discharge summary',
            'document_category_id' => DocumentCategory::factory(),
            'status' => RequestStatus::Processing,
        ];
    }
}
