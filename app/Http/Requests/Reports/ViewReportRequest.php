<?php

namespace App\Http\Requests\Reports;

use App\DataTransferObjects\Reports\ReportFilters;
use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class ViewReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ReportsView->value);
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
            'category' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return ['to.after_or_equal' => 'The last day cannot be before the first day.'];
    }

    public function toDto(): ReportFilters
    {
        return ReportFilters::fromArray($this->validated());
    }
}
