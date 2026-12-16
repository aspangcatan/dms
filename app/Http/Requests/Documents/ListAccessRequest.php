<?php

namespace App\Http\Requests\Documents;

use App\Enums\AccessView;
use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::RequestsViewAll->value);
    }

    public function rules(): array
    {
        return [
            'show' => ['nullable', Rule::enum(AccessView::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function view(): AccessView
    {
        return AccessView::tryFrom((string) $this->validated('show')) ?? AccessView::Open;
    }
}
