<?php

namespace App\Http\Requests\Documents;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Only someone who may share this document can look up doctors. */
class FindRecipientsRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('share', $this->route('document'));

        return true;
    }

    public function rules(): array
    {
        return ['search' => ['required', 'string', 'min:2', 'max:100']];
    }
}
