<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\RedirectResponse;

/** An action the rules do not allow. The message is written for the user. */
class BusinessRuleException extends DomainException
{
    public function render(): RedirectResponse
    {
        return back()->with('error', $this->getMessage());
    }

    public function report(): bool
    {
        return true; // Expected outcome: nothing to log.
    }
}
