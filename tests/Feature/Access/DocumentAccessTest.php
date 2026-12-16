<?php

namespace Tests\Feature\Access;

use App\DataTransferObjects\Access\ExtendAccessData;
use App\DataTransferObjects\Access\GrantAccessData;
use App\DataTransferObjects\Access\ShareDocumentData;
use App\Enums\AccessStatus;
use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserPermission;
use App\Models\UserPrivilege;
use App\Services\DocumentAccessService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    private DocumentAccessService $access;

    private User $doctorA;

    private User $doctorB;

    private User $doctorC;

    private User $records;

    private RequestDocument $document;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-16 09:00:00');
        $this->access = app(DocumentAccessService::class);
        [$this->doctorA, $this->doctorB, $this->doctorC] = User::factory()->doctor()->count(3)->create();
        $this->records = User::factory()->medicalRecords()->create();
        $this->document = RequestDocument::factory()->requestedBy($this->doctorA)->create();
    }

    private function grant(int $days = 7, bool $download = true, bool $share = true): DocumentAccessGrant
    {
        return $this->access->grantOriginalAccess(new GrantAccessData($this->document, $this->records, $days, $download, $share));
    }

    private function share(int $days = 7, bool $download = true, ?User $from = null, ?User $to = null): DocumentShare
    {
        return $this->access->shareDocument(new ShareDocumentData($this->document, $from ?? $this->doctorA, $to ?? $this->doctorB, $days, $download));
    }

    private function extend(DocumentAccessGrant $grant, int $days): DocumentAccessGrant
    {
        return $this->access->extendAccess(new ExtendAccessData($grant, $this->records, $days, 'Ongoing care'));
    }

    private function assertRefused(callable $action): void
    {
        try {
            $action();
        } catch (BusinessRuleException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The action was not refused.');
    }

    /** Checks the single decision and the listing together, so they can never disagree. */
    private function assertAccess(bool $expected, User $user): void
    {
        $this->assertSame($expected, $this->access->canViewDocument($user, $this->document), 'canViewDocument');
        $this->assertSame($expected, $user->can('view', $this->document), 'policy');
        $this->assertSame($expected, $this->access->viewableDocuments($user)->whereKey($this->document->id)->exists(), 'listing');
    }

    // ---- original access

    public function test_the_requesting_doctor_can_open_a_granted_document_and_nobody_else(): void
    {
        $this->assertAccess(false, $this->doctorA);
        $this->grant();

        $this->assertAccess(true, $this->doctorA);
        $this->assertAccess(false, $this->doctorB);
        $this->assertAccess(false, $this->records);
        $this->assertAccess(false, User::factory()->admin()->create());
        $this->assertAccess(false, User::factory()->create());
    }

    public function test_seven_days_from_december_16_end_at_midnight_after_december_23(): void
    {
        $this->assertSame('2026-12-23 23:59:59', $this->grant(7)->expires_at->toDateTimeString());

        $this->travelTo('2026-12-23 23:59:58');
        $this->assertAccess(true, $this->doctorA);
        $this->travelTo('2026-12-24 00:00:00');
        $this->assertAccess(false, $this->doctorA);

        // Refused by the clock alone: nothing has marked the grant yet.
        $this->assertSame(AccessStatus::Active, DocumentAccessGrant::first()->status);
    }

    public function test_exact_days_can_be_used_instead_of_calendar_days(): void
    {
        SystemSetting::create(['setting_key' => 'count_calendar_days', 'setting_value' => false]);

        $this->assertSame('2026-12-23 09:00:00', $this->grant(7)->expires_at->toDateTimeString());
    }

    public function test_unpublishing_or_restricting_blocks_everyone_and_lifting_it_restores_access(): void
    {
        $this->grant();
        $this->share();

        foreach ([['is_published' => false], ['restricted_at' => now()]] as $block) {
            $this->document->forceFill($block)->save();
            $this->assertAccess(false, $this->doctorA);
            $this->assertAccess(false, $this->doctorB);

            $this->document->forceFill(['is_published' => true, 'restricted_at' => null])->save();
            $this->assertAccess(true, $this->doctorA);
            $this->assertAccess(true, $this->doctorB);
        }
    }

    public function test_a_doctor_who_loses_the_role_loses_access(): void
    {
        $this->grant();
        UserPrivilege::where('user_id', $this->doctorA->id)->delete();

        $this->assertAccess(false, User::find($this->doctorA->id));
    }

    public function test_access_is_given_only_to_published_documents_by_medical_records_within_the_maximum(): void
    {
        $this->assertRefused(fn () => $this->grant(0));
        $this->assertRefused(fn () => $this->grant(31));
        $this->assertRefused(fn () => $this->access->grantOriginalAccess(new GrantAccessData($this->document, $this->doctorA, 7, true, true)));

        $this->document->forceFill(['is_published' => false])->save();
        $this->assertRefused(fn () => $this->grant());
        $this->assertDatabaseCount('document_access_grants', 0);
    }

    public function test_only_one_active_grant_can_exist(): void
    {
        $grant = $this->grant();
        $this->assertRefused(fn () => $this->grant());

        // The database refuses it too, whatever the application does.
        $this->expectException(QueryException::class);
        $grant->replicate()->save();
    }

    public function test_a_new_grant_can_follow_an_expired_one_before_the_scheduler_runs(): void
    {
        $old = $this->grant(1);
        $this->travelTo('2026-12-20 08:00:00');
        $this->grant(3);

        $this->assertSame(AccessStatus::Expired, $old->fresh()->status);
        $this->assertAccess(true, $this->doctorA);
        $this->assertDatabaseHas('audit_logs', ['action' => 'access.expired', 'entity_id' => $old->id, 'user_id' => null]);
    }

    // ---- sharing

    public function test_a_share_gives_access_to_its_recipient_only(): void
    {
        $this->grant();
        $this->share();

        $this->assertAccess(true, $this->doctorB);
        $this->assertAccess(false, $this->doctorC);
        $this->assertDatabaseHas('audit_logs', ['action' => 'share.created', 'user_id' => $this->doctorA->id]);
    }

    public function test_a_share_never_outlasts_the_original_access(): void
    {
        $grant = $this->grant(7);
        $this->travelTo('2026-12-18 10:00:00');
        $share = $this->share(7);

        $this->assertSame('2026-12-23 23:59:59', $share->expires_at->toDateTimeString());

        // Even a tampered share is held to the grant.
        $share->update(['expires_at' => '2027-12-31 00:00:00']);
        $this->assertTrue($this->access->getEffectiveExpiration($this->doctorB, $this->document)->equalTo($grant->expires_at));
        $this->travelTo('2026-12-24 00:00:00');
        $this->assertAccess(false, $this->doctorB);
    }

    public function test_a_shorter_share_ends_before_the_original_access(): void
    {
        $this->grant(7);
        $this->share(1);

        $this->travelTo('2026-12-18 00:00:00');
        $this->assertAccess(false, $this->doctorB);
        $this->assertAccess(true, $this->doctorA);
    }

    public function test_revoking_the_grant_ends_every_share(): void
    {
        $grant = $this->grant();
        $share = $this->share();
        $this->access->revokeGrant($grant, $this->records, 'Wrong patient');

        $this->assertAccess(false, $this->doctorA);
        $this->assertAccess(false, $this->doctorB);
        $this->assertSame(AccessStatus::Revoked, $share->fresh()->status);
    }

    public function test_revoking_a_share_affects_only_that_recipient(): void
    {
        $this->grant();
        $share = $this->share();
        $this->share(to: $this->doctorC);
        $this->access->revokeShare($share, $this->doctorA, 'No longer needed');

        $this->assertAccess(true, $this->doctorA);
        $this->assertAccess(false, $this->doctorB);
        $this->assertAccess(true, $this->doctorC);
    }

    public function test_a_share_stops_when_the_sharing_doctor_loses_access(): void
    {
        $this->grant();
        $this->share();
        $priv = UserPrivilege::where('user_id', $this->doctorA->id)->first();

        // Account deactivated in tdh_user.
        $this->doctorA->forceFill(['status' => '0'])->save();
        $this->assertAccess(false, $this->doctorB);
        $this->doctorA->forceFill(['status' => '1'])->save();
        $this->assertAccess(true, $this->doctorB);

        // DMS role changed.
        $priv->forceFill(['level' => 'medical_records'])->save();
        $this->assertAccess(false, $this->doctorB);
        $priv->forceFill(['level' => 'doctor'])->save();
        $this->assertAccess(true, $this->doctorB);

        // Permission to open documents revoked.
        UserPermission::create(['user_id' => $this->doctorA->id, 'permission' => 'documents.access', 'type' => 'revoke', 'updated_by' => 1]);
        $this->assertAccess(false, $this->doctorB);
        $this->assertFalse($this->access->canDownloadDocument($this->doctorB, $this->document));
    }

    public function test_a_new_grant_does_not_revive_old_shares(): void
    {
        $this->access->revokeGrant(tap($this->grant(), fn () => $this->share()), $this->records, 'Mistake');
        $this->grant();

        $this->assertAccess(true, $this->doctorA);
        $this->assertAccess(false, $this->doctorB);
    }

    public function test_who_can_share_and_with_whom(): void
    {
        $this->assertRefused(fn () => $this->share()); // no grant yet
        $this->grant();

        $this->assertRefused(fn () => $this->share(to: $this->doctorA));
        $this->assertRefused(fn () => $this->share(to: $this->records));
        $this->assertRefused(fn () => $this->share(to: User::factory()->doctor()->inactive()->create()));
        $this->assertRefused(fn () => $this->share(to: User::factory()->create()));

        $this->share();
        $this->assertRefused(fn () => $this->share()); // duplicate
        $this->assertFalse($this->access->canShareDocument($this->doctorB, $this->document));
        $this->assertRefused(fn () => $this->share(from: $this->doctorB, to: $this->doctorC)); // re-share
        $this->assertDatabaseCount('document_shares', 1);
    }

    public function test_sharing_can_be_turned_off_per_grant_and_system_wide(): void
    {
        $grant = $this->grant(share: false);
        $this->assertRefused(fn () => $this->share());

        $grant->update(['can_share' => true]);
        SystemSetting::create(['setting_key' => 'sharing_enabled', 'setting_value' => false]);
        $this->assertRefused(fn () => $this->share());
    }

    public function test_a_doctor_who_can_no_longer_open_documents_cannot_share_them(): void
    {
        $this->grant();
        UserPermission::create(['user_id' => $this->doctorA->id, 'permission' => 'documents.access', 'type' => 'revoke', 'updated_by' => 1]);

        $this->assertAccess(false, $this->doctorA);
        $this->assertRefused(fn () => $this->share());
    }

    public function test_only_the_sharer_or_medical_records_can_revoke_a_share(): void
    {
        $this->grant();
        $share = $this->share();

        $this->assertRefused(fn () => $this->access->revokeShare($share, $this->doctorB, 'x'));
        $this->assertRefused(fn () => $this->access->revokeShare($share, $this->doctorC, 'x'));
        $this->assertRefused(fn () => $this->access->revokeGrant($share->grant, $this->doctorA, 'x'));

        $this->access->revokeShare($share, $this->records, 'Policy');
        $this->assertAccess(false, $this->doctorB);
    }

    // ---- download

    public function test_download_needs_permission_on_the_grant_and_the_share(): void
    {
        $grant = $this->grant(download: false);
        $share = $this->share(download: true);

        $this->assertFalse($this->access->canDownloadDocument($this->doctorA, $this->document));
        $this->assertFalse($share->can_download);

        $grant->update(['can_download' => true]);
        $this->assertTrue($this->access->canDownloadDocument($this->doctorA, $this->document));
        $this->assertFalse($this->access->canDownloadDocument($this->doctorB, $this->document));

        $share->update(['can_download' => true]);
        $this->assertTrue($this->access->canDownloadDocument($this->doctorB, $this->document));
        $grant->update(['can_download' => false]);
        $this->assertFalse($this->access->canDownloadDocument($this->doctorB, $this->document));
    }

    // ---- extension

    public function test_medical_records_can_extend_active_access_without_extending_shares(): void
    {
        $grant = $this->grant(3);
        $share = $this->share(3);
        $this->extend($grant, 10);

        $this->assertSame('2026-12-26 23:59:59', $grant->fresh()->expires_at->toDateTimeString());
        $this->assertSame('2026-12-19 23:59:59', $share->fresh()->expires_at->toDateTimeString());
        $this->assertDatabaseHas('document_access_extensions', ['document_access_grant_id' => $grant->id, 'extended_by' => $this->records->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'access.extended', 'entity_id' => $grant->id]);
    }

    public function test_extension_limits(): void
    {
        $grant = $this->grant(7);

        $this->assertRefused(fn () => $this->extend($grant, 7));  // not later
        $this->assertRefused(fn () => $this->extend($grant, 31)); // over the maximum
        $this->assertRefused(fn () => $this->access->extendAccess(new ExtendAccessData($grant, $this->doctorA, 10, 'x')));

        $this->travelTo('2026-12-25 00:00:00');
        $this->assertRefused(fn () => $this->extend($grant, 10)); // already expired
    }

    // ---- separate lifecycles

    public function test_closing_a_request_keeps_access_and_expiry_keeps_the_request_status(): void
    {
        $this->grant(1);
        $request = $this->document->request;
        $request->forceFill(['status' => RequestStatus::Closed])->save();
        $this->assertAccess(true, $this->doctorA);

        $this->travelTo('2026-12-20 08:00:00');
        $this->grant(3); // closes the expired grant
        $this->assertSame(RequestStatus::Closed, $request->fresh()->status);
    }

    public function test_a_refused_document_looks_like_a_missing_one(): void
    {
        $response = \Illuminate\Support\Facades\Gate::forUser($this->doctorB)->inspect('view', $this->document);

        $this->assertSame(404, $response->status());
    }
}
