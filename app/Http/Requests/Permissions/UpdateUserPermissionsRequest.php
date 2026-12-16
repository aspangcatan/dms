<?php

namespace App\Http\Requests\Permissions;

use App\DataTransferObjects\Permissions\UserPermissionsData;
use App\Enums\Permission;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::PermissionsManage->value);
    }

    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');
        abort_if($user->role === null, 404);

        return [
            // An empty list is valid: it removes everything.
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in(array_column(Permission::eligibleFor($user->role), 'value'))],
        ];
    }

    public function messages(): array
    {
        return ['permissions.*.in' => 'One of these permissions is not available for this role.'];
    }

    public function toDto(): UserPermissionsData
    {
        return new UserPermissionsData(
            $this->route('user'),
            $this->user(),
            array_map(fn (string $value) => Permission::from($value), $this->validated('permissions') ?? []),
        );
    }
}
