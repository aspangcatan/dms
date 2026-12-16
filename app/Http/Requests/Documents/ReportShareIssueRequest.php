<?php

namespace App\Http\Requests\Documents;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReportShareIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('report', $this->route('share'));

        return true;
    }

    public function rules(): array
    {
        return ['problem' => ['required', 'string', 'max:1000']];
    }
}
