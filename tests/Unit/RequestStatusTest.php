<?php

namespace Tests\Unit;

use App\Enums\RequestStatus as S;
use PHPUnit\Framework\TestCase;

class RequestStatusTest extends TestCase
{
    public function test_only_listed_transitions_are_allowed(): void
    {
        $this->assertTrue(S::Submitted->canBecome(S::Received));
        $this->assertTrue(S::ForClarification->canBecome(S::UnderVerification));
        $this->assertTrue(S::Closed->canBecome(S::UnderVerification));

        $this->assertFalse(S::Submitted->canBecome(S::Approved));
        $this->assertFalse(S::Received->canBecome(S::DocumentPublished));
        $this->assertFalse(S::Approved->canBecome(S::Cancelled));
        $this->assertFalse(S::Rejected->canBecome(S::Approved));
        $this->assertSame([], S::Cancelled->nextStatuses());
    }
}
