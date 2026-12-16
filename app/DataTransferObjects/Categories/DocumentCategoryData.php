<?php

namespace App\DataTransferObjects\Categories;

final class DocumentCategoryData
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $description,
        public readonly int $accessDays,
        public readonly bool $isActive,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            description: $data['description'] ?? null,
            accessDays: (int) $data['access_days'],
            isActive: (bool) $data['is_active'],
        );
    }

    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'access_days' => $this->accessDays,
            'is_active' => $this->isActive,
        ];
    }
}
