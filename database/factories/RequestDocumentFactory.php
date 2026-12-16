<?php

namespace Database\Factories;

use App\Models\DocumentCategory;
use App\Models\DocumentRequest;
use App\Models\RequestDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** A published document with one file version. */
class RequestDocumentFactory extends Factory
{
    public function definition()
    {
        return [
            'document_request_id' => DocumentRequest::factory(),
            'document_category_id' => DocumentCategory::factory(),
            'title' => 'Discharge summary',
            'is_published' => true,
            'published_by' => 1,
            'published_at' => now(),
        ];
    }

    public function configure()
    {
        return $this->afterCreating(function (RequestDocument $document) {
            $document->versions()->create([
                'version' => 1,
                'original_filename' => 'scan.pdf',
                'storage_disk' => 'medical_documents',
                'storage_path' => 'test/scan.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 1024,
                'sha256' => str_repeat('a', 64),
                'uploaded_by' => 1,
                'uploaded_at' => now(),
            ]);
        });
    }

    public function requestedBy(User $doctor): static
    {
        return $this->state(['document_request_id' => DocumentRequest::factory()->state(['requested_by' => $doctor->id])]);
    }
}
