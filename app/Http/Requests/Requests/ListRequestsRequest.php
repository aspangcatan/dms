<?php

namespace App\Http\Requests\Requests;

use App\DataTransferObjects\Requests\RequestFilters;
use App\Enums\Permission;
use App\Enums\RequestQueue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListRequestsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canAny([Permission::RequestsViewAll->value, Permission::RequestsViewOwn->value]);
    }

    public function rules(): array
    {
        return [
            'queue' => ['nullable', Rule::enum(RequestQueue::class)],
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function toDto(RequestQueue $defaultQueue): RequestFilters
    {
        return RequestFilters::fromArray($this->validated(), $defaultQueue);
    }
}
