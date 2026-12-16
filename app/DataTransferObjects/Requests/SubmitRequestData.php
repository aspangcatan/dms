<?php

namespace App\DataTransferObjects\Requests;

use App\Models\User;
use Illuminate\Http\UploadedFile;

final class SubmitRequestData
{
    /** @param list<UploadedFile> $attachments */
    public function __construct(
        public readonly User $doctor,
        public readonly PatientData $patient,
        public readonly int $categoryId,
        public readonly string $documentRequested,
        public readonly string $purpose,
        public readonly ?string $remarks,
        public readonly array $attachments,
    ) {
    }

    public static function fromArray(User $doctor, array $data): self
    {
        return new self(
            doctor: $doctor,
            patient: PatientData::fromArray($data),
            categoryId: (int) $data['document_category_id'],
            documentRequested: $data['document_requested'],
            purpose: $data['purpose'],
            remarks: $data['remarks'] ?? null,
            attachments: array_values($data['attachments'] ?? []),
        );
    }

    public function toAttributes(): array
    {
        return $this->patient->toAttributes() + [
            'document_category_id' => $this->categoryId,
            'document_requested' => $this->documentRequested,
            'purpose' => $this->purpose,
            'remarks' => $this->remarks,
        ];
    }
}
