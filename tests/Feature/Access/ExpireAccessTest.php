<?php

namespace Tests\Feature\Access;

use App\DataTransferObjects\Access\GrantAccessData;
use App\DataTransferObjects\Access\ShareDocumentData;
use App\Enums\RequestStatus;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Models\User;
use App\Services\DocumentAccessService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Tests\TestCase;

class ExpireAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private User $records;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-16 09:00:00');
        $this->doctor = User::factory()->doctor()->create();
        $this->records = User::factory()->medicalRecords()->create();
    }

    private function grant(int $days): DocumentAccessGrant
    {
        return app(DocumentAccessService::class)->grantOriginalAccess(
            new GrantAccessData(RequestDocument::factory()->requestedBy($this->doctor)->create(), $this->records, $days, true, true),
        );
    }

    private function share(DocumentAccessGrant $grant, int $days): DocumentShare
    {
        return app(DocumentAccessService::class)->shareDocument(
            new ShareDocumentData($grant->document, $this->doctor, User::factory()->doctor()->create(), $days, false),
        );
    }

    public function test_lapsed_access_is_marked_and_recorded_exactly_once(): void
    {
        $ended = $this->grant(1);
        $withIt = $this->share($ended, 1);
        $running = $this->grant(7);
        $shortShare = $this->share($running, 1);
        $longShare = $this->share($running, 7);

        $this->artisan('access:expire')->assertSuccessful();
        $this->assertSame('active', $ended->fresh()->status->value);

        $this->travelTo('2026-12-18 00:00:00');
        $this->artisan('access:expire')->assertSuccessful();
        $this->artisan('access:expire')->assertSuccessful();

        $this->assertSame(['expired', 'expired', 'active', 'expired', 'active'], array_map(
            fn ($row) => $row->fresh()->status->value,
            [$ended, $withIt, $running, $shortShare, $longShare],
        ));
        $this->assertNull($ended->fresh()->active_key);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'access.expired')->whereNull('user_id')->count());
        $this->assertSame(2, DB::table('audit_logs')->where('action', 'share.expired')->count());
        $this->assertSame(1, DB::table('request_activities')->where('activity_type', 'access_expired')->count());
        $this->assertSame(RequestStatus::Processing, $ended->document->request->fresh()->status);
    }

    public function test_revoked_access_stays_revoked(): void
    {
        $grant = $this->grant(1);
        app(DocumentAccessService::class)->revokeGrant($grant, $this->records, 'Wrong scan');

        $this->travelTo('2026-12-18 00:00:00');
        $this->artisan('access:expire')->assertSuccessful();

        $this->assertSame('revoked', $grant->fresh()->status->value);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'access.expired']);
    }

    public function test_one_failure_does_not_hold_back_the_rest(): void
    {
        Exceptions::fake();
        [$first, $second] = [$this->grant(1), $this->grant(1)];
        DocumentAccessGrant::updating(fn (DocumentAccessGrant $grant) => $grant->id === $first->id ? throw new \RuntimeException('database failure') : null);

        $this->travelTo('2026-12-18 00:00:00');

        try {
            $this->artisan('access:expire')->assertFailed();
        } finally {
            DocumentAccessGrant::flushEventListeners();
            DocumentAccessGrant::clearBootedModels();
        }

        Exceptions::assertReported(\RuntimeException::class);
        $this->assertSame(['active', 'expired'], [$first->fresh()->status->value, $second->fresh()->status->value]);
    }

    public function test_it_runs_every_minute(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'access:expire'));

        $this->assertSame('* * * * *', $event?->expression);
    }
}
