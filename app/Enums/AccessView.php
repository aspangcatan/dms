<?php

namespace App\Enums;

/** Tabs of the Document Access page. */
enum AccessView: string
{
    case Open = 'open';
    case Ending = 'ending';
    case Ended = 'ended';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open now',
            self::Ending => 'Ending soon',
            self::Ended => 'Ended',
        };
    }
}
