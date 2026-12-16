<?php

namespace App\DataTransferObjects\Requests;

use App\Enums\RequestQueue;

final class RequestFilters
{
    public function __construct(
        public readonly RequestQueue $queue,
        public readonly ?string $search = null,
        public readonly ?int $categoryId = null,
        public readonly ?string $from = null,
        public readonly ?string $to = null,
    ) {
    }

    public static function fromArray(array $data, RequestQueue $defaultQueue): self
    {
        return new self(
            queue: RequestQueue::tryFrom($data['queue'] ?? '') ?? $defaultQueue,
            search: $data['search'] ?? null,
            categoryId: isset($data['category']) ? (int) $data['category'] : null,
            from: $data['from'] ?? null,
            to: $data['to'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'queue' => $this->queue->value,
            'search' => $this->search ?? '',
            'category' => $this->categoryId ?? '',
            'from' => $this->from ?? '',
            'to' => $this->to ?? '',
        ];
    }
}
