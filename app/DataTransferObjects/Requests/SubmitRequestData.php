<?php

namespace App\DataTransferObjects\Requests;

use App\Models\User;

final class SubmitRequestData
{
    public function __construct(
        public readonly User $doctor,
        public readonly string $title,
        public readonly int $categoryId,
        public readonly ?string $additionalInformation,
    ) {
    }

    public static function fromArray(User $doctor, array $data): self
    {
        return new self(
            doctor: $doctor,
            title: $data['title'],
            categoryId: (int) $data['document_category_id'],
            additionalInformation: $data['additional_information'] ?? null,
        );
    }

    public function toAttributes(): array
    {
        return [
            'title' => $this->title,
            'document_category_id' => $this->categoryId,
            'additional_information' => $this->additionalInformation,
        ];
    }
}
