<?php

namespace App\Http\Requests\Documents;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Base for changing who can open a document. Each action has its own permission. */
abstract class DocumentActionRequest extends FormRequest
{
    /** Method of RequestDocumentPolicy. */
    abstract protected function ability(): string;

    public function authorize(): bool
    {
        Gate::authorize('view', $this->route('documentRequest'));

        return $this->user()->can($this->ability(), $this->route('document'));
    }
}
