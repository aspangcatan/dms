<?php

namespace App\Http\Requests\Auth;

use App\DataTransferObjects\Auth\LoginData;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function toDto(): LoginData
    {
        return new LoginData($this->validated('username'), $this->validated('password'), $this->ip());
    }
}
