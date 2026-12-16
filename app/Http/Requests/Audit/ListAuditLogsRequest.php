<?php

namespace App\Http\Requests\Audit;

use App\DataTransferObjects\Audit\AuditFilters;
use App\Enums\AuditAction;
use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListAuditLogsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::AuditView->value);
    }

    public function rules(): array
    {
        return [
            'action' => ['nullable', Rule::enum(AuditAction::class)],
            'person' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:30'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function toDto(): AuditFilters
    {
        return AuditFilters::fromArray($this->validated());
    }
}
