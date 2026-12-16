<?php

namespace App\Http\Requests\Permissions;

use App\Enums\Permission;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListUsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::PermissionsManage->value);
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(Role::class)],
        ];
    }

    public function role(): ?Role
    {
        return Role::tryFrom((string) $this->validated('role'));
    }
}
