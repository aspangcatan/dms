<?php

namespace App\DataTransferObjects\Audit;

use App\Enums\AuditAction;

final class AuditFilters
{
    public function __construct(
        public readonly ?AuditAction $action = null,
        public readonly ?string $person = null,
        public readonly ?string $reference = null,
        public readonly ?string $from = null,
        public readonly ?string $to = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            AuditAction::tryFrom($data['action'] ?? ''),
            $data['person'] ?? null,
            $data['reference'] ?? null,
            $data['from'] ?? null,
            $data['to'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'action' => $this->action?->value ?? '',
            'person' => $this->person ?? '',
            'reference' => $this->reference ?? '',
            'from' => $this->from ?? '',
            'to' => $this->to ?? '',
        ];
    }
}
