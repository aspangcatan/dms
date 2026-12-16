<?php

namespace App\Enums;

/**
 * Lifecycle of a grant or share, for display. Access itself is always decided
 * by DocumentAccessService against the clock, never by this value alone.
 */
enum AccessStatus: string
{
    /** Shown for a document that has no grant yet; never stored. */
    case Pending = 'pending';
    case Active = 'active';
    case Expired = 'expired';
    case Revoked = 'revoked';
}
