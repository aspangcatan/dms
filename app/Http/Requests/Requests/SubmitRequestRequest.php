<?php

namespace App\Http\Requests\Requests;

use App\DataTransferObjects\Requests\SubmitRequestData;
use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::RequestsCreate->value);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'document_category_id' => ['required', 'integer', Rule::exists('document_categories', 'id')->where('is_active', true)],
            'additional_information' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return ['document_category_id' => 'category'];
    }

    public function toDto(): SubmitRequestData
    {
        return SubmitRequestData::fromArray($this->user(), $this->validated());
    }
}
