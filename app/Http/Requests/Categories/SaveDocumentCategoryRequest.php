<?php

namespace App\Http\Requests\Categories;

use App\DataTransferObjects\Categories\DocumentCategoryData;
use App\Enums\Permission;
use App\Enums\Setting;
use App\Services\SettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Used for both adding and editing: the rules are the same. */
class SaveDocumentCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::CategoriesManage->value);
    }

    public function rules(SettingsService $settings): array
    {
        return [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('document_categories', 'name')->ignore($this->route('documentCategory')),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'access_days' => ['required', 'integer', 'min:1', 'max:' . $settings->get(Setting::MaxAccessDays)],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'category name', 'access_days' => 'number of days'];
    }

    public function messages(): array
    {
        return ['name.unique' => 'There is already a category with this name.'];
    }

    public function toDto(): DocumentCategoryData
    {
        return DocumentCategoryData::fromArray($this->validated());
    }
}
