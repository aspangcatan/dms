<?php

namespace App\Http\Requests\Documents;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Base for every change Medical Records makes to the documents of a request. */
abstract class ManageDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('view', $this->route('documentRequest'));

        return $this->user()->can('manageDocuments', $this->route('documentRequest'));
    }
}
