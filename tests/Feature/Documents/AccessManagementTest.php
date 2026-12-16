<?php

namespace Tests\Feature\Documents;

use App\DataTransferObjects\Access\ShareDocumentData;
use App\Enums\RequestStatus as S;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserPermission;
use App\Services\DocumentAccessService;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/** Extending, revoking, giving again and blocking, through the real pages. */
class AccessManagementTest extends DocumentTestCase
{
    private RequestDocument $document;

    protected function setUp(): void
    {
        parent::setUp();

        $this->document = $this->publishedDocument(); // until 2026-12-23 23:59:59
    }

    private function change(string $path, array $data = [], ?User $user = null, string $method = 'post'): TestResponse
    {
        return $this->actingAs($user ?? $this->records)->{$method}("{$this->url}/documents/{$this->document->public_id}/{$path}", $data);
    }

    private function share(): DocumentShare
    {
        return app(DocumentAccessService::class)->shareDocument(new ShareDocumentData($this->document, $this->doctor, $this->otherDoctor, 3, false));
    }

    private function assertOpens(bool $opens, ?User $user = null): void
    {
        $this->actingAs($user ?? $this->doctor)->get("/documents/{$this->document->public_id}/file")->assertStatus($opens ? 200 : 404);
    }

    public function test_medical_records_extends_access_and_the_history_shows_it(): void
    {
        $this->change('access/extend', ['days' => 15, 'reason' => 'Patient returns in January'])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('2026-12-31 23:59:59', DocumentAccessGrant::sole()->expires_at->toDateTimeString());
        $this->get($this->url)->assertInertia(fn ($page) => $page
            ->where('documents.0.can_extend', true)
            ->where('documents.0.history.0.granted_by', $this->records->name)
            ->where('documents.0.history.0.extensions.0.reason', 'Patient returns in January')
            ->where('documents.0.history.0.extensions.0.by', $this->records->name)
            ->where('documents.0.history.0.revoked', null));

        $this->travelTo('2026-12-30 12:00:00');
        $this->assertOpens(true);
        $this->travelTo('2027-01-01 00:00:00');
        $this->assertOpens(false);
    }

    public function test_an_extension_must_be_later_allowed_and_explained(): void
    {
        $this->change('access/extend', ['days' => 7, 'reason' => 'Same day'])->assertSessionHas('error');
        $this->change('access/extend', ['days' => 31, 'reason' => 'Too long'])->assertSessionHasErrors('days');
        $this->change('access/extend', ['days' => 15])->assertSessionHasErrors('reason');

        SystemSetting::create(['setting_key' => 'allow_extension', 'setting_value' => false]);
        $this->change('access/extend', ['days' => 15, 'reason' => 'Turned off'])->assertSessionHas('error');

        $this->assertDatabaseCount('document_access_extensions', 0);
        $this->assertSame('2026-12-23 23:59:59', DocumentAccessGrant::sole()->expires_at->toDateTimeString());
    }

    public function test_revoking_ends_access_at_once_and_new_access_starts_fresh(): void
    {
        $this->share();
        $this->change('access/revoke')->assertSessionHasErrors('reason');
        $this->change('access/revoke', ['reason' => 'Wrong scan'])->assertSessionHas('success');
        $this->assertOpens(false);
        $this->assertOpens(false, $this->otherDoctor);

        // Ended access is never extended or revoked again.
        $this->change('access/extend', ['days' => 15, 'reason' => 'x'])->assertSessionHas('error');
        $this->change('access/revoke', ['reason' => 'x'])->assertSessionHas('error');

        $sent = $this->doctor->notifications()->count();
        $this->change('access', ['days' => 3, 'can_download' => true, 'can_share' => false])->assertSessionHas('success');
        $this->assertOpens(true);
        $this->assertOpens(false, $this->otherDoctor); // the old share stays ended
        $this->assertSame($sent + 1, $this->doctor->notifications()->count());

        $this->actingAs($this->records)->get($this->url)->assertInertia(fn ($page) => $page
            ->has('documents.0.history', 2)
            ->where('documents.0.history.0.status', 'active')
            ->where('documents.0.history.1.status', 'revoked')
            ->where('documents.0.history.1.revoked.reason', 'Wrong scan'));
    }

    public function test_new_access_needs_a_published_document_whose_access_ended(): void
    {
        $payload = ['days' => 3, 'can_download' => false, 'can_share' => true];
        $this->change('access', $payload)->assertSessionHas('error'); // still running

        $this->travelTo('2026-12-24 00:00:00');
        $this->change('access', ['days' => null] + $payload)->assertSessionHasErrors('days');
        $this->change('unpublish', ['reason' => 'Checking']);
        $this->change('access', $payload)->assertSessionHas('error'); // taken down
        $this->assertDatabaseCount('document_access_grants', 1);
    }

    public function test_new_access_works_after_the_request_is_finished(): void
    {
        foreach ([S::Completed, S::Closed] as $status) {
            $this->setStatus($status);
            $this->travel(8)->days();
            $this->assertOpens(false);

            $this->actingAs($this->records)->get($this->url)->assertInertia(fn ($page) => $page
                ->whereNot('publishing', null)->where('documents.0.needs_access', true)->where('documents.0.is_published', true));
            $this->change('access', ['days' => 3, 'can_download' => false, 'can_share' => false])->assertSessionHas('success');
            $this->assertOpens(true);
            $this->assertSame($status, $this->document->request->fresh()->status);
        }
    }

    public function test_blocking_stops_everyone_and_lifting_it_restores_the_same_access(): void
    {
        $this->share();

        foreach ([$this->records, $this->admin] as $staff) {
            $this->change('restriction', ['reason' => 'Under investigation'], $staff)->assertSessionHas('success');
            $this->assertOpens(false);
            $this->assertOpens(false, $this->otherDoctor);
            $this->assertSame(['active', 'active'], [DocumentAccessGrant::sole()->status->value, DocumentShare::sole()->status->value]);

            $this->change('restriction', [], $staff, 'delete')->assertSessionHas('success');
            $this->assertOpens(true);
            $this->assertOpens(true, $this->otherDoctor);
        }

        $this->assertSame('2026-12-23 23:59:59', DocumentAccessGrant::sole()->expires_at->toDateTimeString());
        $this->assertSame(2, DB::table('audit_logs')->where('action', 'document.restricted')->count());
        $this->assertSame(2, DB::table('audit_logs')->where('action', 'document.unrestricted')->count());
    }

    public function test_a_blocked_document_cannot_be_put_back_by_publishing_or_giving_access(): void
    {
        $this->change('restriction', ['reason' => 'Under investigation']);
        $this->change('restriction', ['reason' => 'Again'])->assertSessionHas('error');
        $this->change('unpublish', ['reason' => 'Checking'])->assertSessionHas('success');
        $this->publish($this->document)->assertSessionHas('error', 'This document is blocked. Lift the block before publishing it.');
        $this->change('access/revoke', ['reason' => 'Not needed'])->assertSessionHas('success');
        $this->change('access', ['days' => 3, 'can_download' => false, 'can_share' => false])->assertSessionHas('error');

        $this->assertFalse($this->document->fresh()->is_published);
        $this->assertOpens(false);
    }

    public function test_a_draft_cannot_be_blocked(): void
    {
        $this->upload();
        $draft = RequestDocument::latest('id')->first();

        $this->post("{$this->url}/documents/{$draft->public_id}/restriction", ['reason' => 'x'])->assertSessionHas('error');
        $this->assertNull($draft->fresh()->restricted_at);
        $this->delete("{$this->url}/documents/{$draft->public_id}/restriction")->assertSessionHas('error');
    }

    public function test_only_staff_with_each_permission_can_change_access(): void
    {
        $calls = [
            'documents.manage' => ['access', ['days' => 3, 'can_download' => false, 'can_share' => false]],
            'access.extend' => ['access/extend', ['days' => 15, 'reason' => 'x']],
            'access.revoke' => ['access/revoke', ['reason' => 'x']],
            'documents.restrict' => ['restriction', ['reason' => 'x']],
        ];

        foreach ($calls as $permission => [$path, $data]) {
            $this->change($path, $data, $this->otherDoctor)->assertNotFound();
            $this->change($path, $data, $this->doctor)->assertForbidden();

            if ($permission !== 'documents.restrict') {
                $this->change($path, $data, $this->admin)->assertForbidden();
            }

            $override = UserPermission::create(['user_id' => $this->records->id, 'permission' => $permission, 'type' => 'revoke', 'updated_by' => 1]);
            $this->change($path, $data, User::find($this->records->id))->assertForbidden();
            $override->delete();
        }

        $this->change('restriction', [], $this->doctor, 'delete')->assertForbidden();
        $this->change('restriction', [], $this->otherDoctor, 'delete')->assertNotFound();
        $this->assertNull($this->document->fresh()->restricted_at);
        $this->assertSame('active', DocumentAccessGrant::sole()->status->value);
    }

    public function test_a_document_is_only_reachable_through_its_own_request(): void
    {
        $other = \App\Models\DocumentRequest::factory()->create(['requested_by' => $this->otherDoctor->id, 'status' => S::Processing]);

        $this->actingAs($this->records)->post("/requests/{$other->reference_number}/documents/{$this->document->public_id}/access/revoke", ['reason' => 'x'])->assertNotFound();
        $this->assertSame('active', DocumentAccessGrant::sole()->status->value);
    }

    public function test_staff_reasons_never_reach_the_doctor_or_the_audit_log(): void
    {
        $this->change('access/extend', ['days' => 15, 'reason' => 'Secret one']);
        $this->change('restriction', ['reason' => 'Secret two']);
        $this->change('restriction', [], null, 'delete');
        $this->change('restriction', ['reason' => 'Secret two']);

        $staff = $this->actingAs($this->records)->get($this->url);
        $this->assertStringContainsString('Secret two', json_encode($staff->viewData('page')['props']['conversation']));
        $staff->assertInertia(fn ($page) => $page->where('documents.0.restriction_reason', 'Secret two'));

        $this->change('restriction', [], null, 'delete');
        $this->change('access/revoke', ['reason' => 'Secret three']);
        $this->publish($this->document); // refused, already published

        foreach ([$this->url, '/documents', '/'] as $page) {
            $this->assertStringNotContainsString('Secret', $this->actingAs($this->doctor)->get($page)->assertOk()->getContent());
        }
        $this->assertStringNotContainsString('Secret', DB::table('audit_logs')->get()->toJson() . DB::table('notifications')->get()->toJson());
    }

    public function test_administrators_see_the_history_but_no_files(): void
    {
        $this->actingAs($this->admin)->get($this->url)->assertInertia(fn ($page) => $page
            ->has('documents.0.history', 1)->where('documents.0.versions', [])
            ->where('documents.0.can_restrict', true)->where('documents.0.can_revoke', false)->where('documents.0.can_extend', false));
        $this->actingAs($this->doctor)->get($this->url)->assertInertia(fn ($page) => $page
            ->where('documents.0.history', null)->where('documents.0.can_restrict', false)->where('durations', null));
    }
}
