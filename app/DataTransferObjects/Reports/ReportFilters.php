<?php

namespace App\DataTransferObjects\Reports;

use Carbon\CarbonImmutable;

/** Both dates are included in the period. */
final class ReportFilters
{
    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly ?int $categoryId = null,
    ) {
    }

    /** Without dates: the last 30 days. */
    public static function fromArray(array $data): self
    {
        $to = CarbonImmutable::parse($data['to'] ?? 'today')->endOfDay();

        return new self(
            isset($data['from']) ? CarbonImmutable::parse($data['from'])->startOfDay() : $to->subDays(29)->startOfDay(),
            $to,
            isset($data['category']) ? (int) $data['category'] : null,
        );
    }

    public function toArray(): array
    {
        return ['from' => $this->from->toDateString(), 'to' => $this->to->toDateString(), 'category' => $this->categoryId ?? ''];
    }
}
