<?php

namespace App\DataTransferObjects\Documents;

final class DocumentDetailsData
{
    public function __construct(
        public readonly string $title,
        public readonly ?string $description,
        public readonly int $categoryId,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self($data['title'], $data['description'] ?? null, (int) $data['document_category_id']);
    }

    public function toAttributes(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'document_category_id' => $this->categoryId,
        ];
    }
}
