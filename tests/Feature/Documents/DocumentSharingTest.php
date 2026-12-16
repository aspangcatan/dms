<?php

namespace Tests\Feature\Documents;

use App\Models\DocumentAccessGrant;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/** Sharing through the real pages. The rules themselves are tested in DocumentAccessTest. */
class DocumentSharingTest extends DocumentTestCase
{
    private RequestDocument $document;

    private User $third;

    protected function setUp(): void
    {
        parent::setUp();

        $this->third = User::factory()->doctor()->create();
        $this->document = $this->publishedDocument(['can_download' => true]); // until 2026-12-23 23:59:59
    }

    private function share(?User $recipient = null, array $changes = [], ?User $by = null): TestResponse
    {
        return $this->actingAs($by ?? $this->doctor)->post("/documents/{$this->document->public_id}/shares", $changes + [
            'recipient_id' => ($recipient ?? $this->otherDoctor)->id, 'days' => 3, 'can_download' => false,
        ]);
    }

    private function shared(array $changes = []): DocumentShare
    {
        $this->share(null, $changes)->assertSessionHasNoErrors()->assertSessionHas('success');

        return DocumentShare::latest('id')->first();
    }

    private function fileStatus(User $user, string $action = 'file'): int
    {
        return $this->actingAs($user)->get("/documents/{$this->document->public_id}/{$action}")->baseResponse->getStatusCode();
    }

    private function assertReceived(string $status, bool $opens, ?User $user = null): void
    {
        $this->actingAs($user ?? $this->otherDoctor)->get('/shared-with-me')->assertInertia(fn ($page) => $page
            ->component('Documents/SharedWithMe')
            ->where('shares.data.0.status', $status)
            ->where('shares.data.0.document_id', $opens ? $this->document->public_id : null));
        $this->assertSame($opens ? 200 : 404, $this->fileStatus($user ?? $this->otherDoctor));
    }

    public function test_a_doctor_shares_and_only_the_recipient_gets_it(): void
    {
        $share = $this->shared();

        $this->assertSame([$this->doctor->id, $this->otherDoctor->id], [$share->owner_user_id, $share->recipient_user_id]);
        $this->assertSame('2026-12-19 23:59:59', $share->expires_at->toDateTimeString());
        $this->assertReceived('active', true);
        $this->actingAs($this->otherDoctor)->get('/shared-with-me')->assertInertia(fn ($page) => $page->where('shares.data.0.shared_by', $this->doctor->name));
        $this->get("/documents/{$this->document->public_id}")->assertInertia(fn ($page) => $page
            ->where('document.shared_by', $this->doctor->name)->where('sharing', null)->where('shares', []));
        $this->get('/documents')->assertInertia(fn ($page) => $page->where('documents.0.shared_by', $this->doctor->name));

        $this->assertSame(404, $this->fileStatus($this->third));
        $this->actingAs($this->third)->get('/shared-with-me')->assertInertia(fn ($page) => $page->where('shares.data', []));
        $this->actingAs($this->doctor)->get("/documents/{$this->document->public_id}")->assertInertia(fn ($page) => $page
            ->has('shares', 1)->where('shares.0.recipient', $this->otherDoctor->name)->where('sharing.durations.max_days', 30));
    }

    public function test_the_recipient_is_told_without_details_and_with_a_link_they_can_open(): void
    {
        $share = $this->shared();
        $data = $this->otherDoctor->notifications()->sole()->data;

        $this->assertSame('/shared-with-me', $data['url']);
        $this->assertStringNotContainsString($this->document->title, json_encode($data));
        $this->assertStringNotContainsString($this->request->reference_number, json_encode($data));
        $this->actingAs($this->otherDoctor)->get('/')->assertInertia(fn ($page) => $page->where('notifications.items.0.url', '/shared-with-me'));

        $this->actingAs($this->doctor)->post("/shares/{$share->public_id}/revoke")->assertSessionHas('success');
        $this->assertSame('Shared access ended', $this->otherDoctor->notifications()->where('data', 'like', '%ended%')->sole()->data['title']);
    }

    public function test_a_share_never_lasts_longer_than_the_original_access(): void
    {
        $this->assertSame('2026-12-23 23:59:59', $this->shared(['days' => 30])->expires_at->toDateTimeString());

        $this->travelTo('2026-12-24 00:00:00'); // before the scheduler runs
        $this->assertReceived('expired', false);
    }

    public function test_a_recipient_cannot_share_further(): void
    {
        $this->shared();

        $this->share($this->third, [], $this->otherDoctor)->assertNotFound();
        $this->get("/documents/{$this->document->public_id}/share-recipients?search=ab")->assertNotFound();
        $this->assertDatabaseCount('document_shares', 1);
    }

    public function test_people_without_access_cannot_share_or_look_up_doctors(): void
    {
        foreach ([$this->third, $this->records, $this->admin] as $user) {
            $this->share($this->otherDoctor, [], $user)->assertNotFound();
            $this->getJson("/documents/{$this->document->public_id}/share-recipients?search=ab")->assertNotFound();
        }

        $this->assertDatabaseCount('document_shares', 0);
        $this->assertGreaterThanOrEqual(6, DB::table('audit_logs')->where('action', 'access.refused')->count());
    }

    public function test_only_active_doctors_with_access_can_receive_a_share(): void
    {
        $blocked = User::factory()->doctor()->create();
        UserPermission::create(['user_id' => $blocked->id, 'permission' => 'documents.access', 'type' => 'revoke', 'updated_by' => 1]);

        foreach ([$this->doctor, $this->records, $this->admin, User::factory()->create(), User::factory()->doctor()->inactive()->create(), $blocked] as $user) {
            $this->share($user)->assertSessionHas('error');
        }
        $this->share(null, ['recipient_id' => 999999])->assertSessionHas('error');
        $this->share(null, ['recipient_id' => null])->assertSessionHasErrors('recipient_id');
        $this->share(null, ['days' => 31])->assertSessionHasErrors('days');

        $this->assertDatabaseCount('document_shares', 0);
    }

    public function test_the_same_doctor_cannot_get_two_shares_at_once(): void
    {
        $this->shared();
        $this->share()->assertSessionHas('error', 'You already share this document with that doctor.');
        $this->assertDatabaseCount('document_shares', 1);
    }

    public function test_the_owner_in_the_form_is_ignored(): void
    {
        $this->share($this->third, ['owner_user_id' => $this->otherDoctor->id, 'shared_by' => $this->otherDoctor->id, 'expires_at' => '2030-01-01']);

        $share = DocumentShare::sole();
        $this->assertSame([$this->doctor->id, $this->doctor->id, '2026'], [$share->owner_user_id, $share->shared_by, $share->expires_at->format('Y')]);
    }

    public function test_finding_a_doctor_lists_only_people_who_can_receive_it(): void
    {
        $find = fn (string $search) => $this->actingAs($this->doctor)->getJson("/documents/{$this->document->public_id}/share-recipients?search={$search}");
        $make = fn ($factory, string $first) => $factory->create(['fname' => $first, 'mname' => null, 'lname' => 'Zamorano']);
        $ana = $make(User::factory()->doctor(), 'Ana');
        $make(User::factory()->doctor()->inactive(), 'Inactive');
        $make(User::factory()->medicalRecords(), 'Records');
        $make(User::factory(), 'Outsider');
        $noAccess = $make(User::factory()->doctor(), 'Noaccess');
        UserPermission::create(['user_id' => $noAccess->id, 'permission' => 'documents.access', 'type' => 'revoke', 'updated_by' => 1]);

        $find('zamorano')->assertOk()->assertExactJson([['id' => $ana->id, 'name' => 'Ana Zamorano', 'detail' => '']]);
        $find('ana%20zamo')->assertJsonCount(1);
        $find('z')->assertUnprocessable();
        $find('')->assertUnprocessable();
        $find(urlencode($this->doctor->username))->assertJsonMissing(['id' => $this->doctor->id]);
    }

    public function test_the_sharing_doctor_stops_one_share(): void
    {
        $share = $this->shared();
        $this->share($this->third)->assertSessionHas('success');

        $this->actingAs($this->doctor)->post("/shares/{$share->public_id}/revoke")->assertSessionHas('success');

        $this->assertReceived('revoked', false);
        $this->assertReceived('active', true, $this->third);
        $this->assertSame(200, $this->fileStatus($this->doctor));
        $this->actingAs($this->doctor)->post("/shares/{$share->public_id}/revoke")->assertSessionHas('error');
        $this->share()->assertSessionHas('success'); // can be shared again
    }

    public function test_medical_records_stops_a_share_with_a_reason(): void
    {
        $share = $this->shared();
        $stop = fn (array $data = []) => $this->actingAs($this->records)->post("/shares/{$share->public_id}/revoke", $data);

        $this->actingAs($this->records)->get($this->url)->assertInertia(fn ($page) => $page
            ->where('documents.0.history.0.shares.0.recipient', $this->otherDoctor->name)
            ->where('documents.0.history.0.shares.0.can_stop', true));
        $stop()->assertSessionHasErrors('reason');
        $stop(['reason' => 'Secret reason'])->assertSessionHas('success');

        $this->assertReceived('revoked', false);
        $this->assertSame(1, $this->doctor->notifications()->where('data', 'like', '%Sharing stopped%')->count());
        $this->actingAs($this->records)->get($this->url)->assertInertia(fn ($page) => $page
            ->where('documents.0.history.0.shares.0.revoked.reason', 'Secret reason')->where('documents.0.history.0.shares.0.can_stop', false));

        foreach ([[$this->doctor, $this->url], [$this->doctor, '/'], [$this->otherDoctor, '/shared-with-me']] as [$user, $url]) {
            $this->assertStringNotContainsString('Secret', $this->actingAs($user)->get($url)->assertOk()->getContent());
        }
        $this->assertStringNotContainsString('Secret', DB::table('audit_logs')->get()->toJson());
    }

    public function test_nobody_else_can_stop_a_share(): void
    {
        $share = $this->shared();

        foreach ([$this->otherDoctor, $this->third, $this->admin] as $user) {
            $this->actingAs($user)->post("/shares/{$share->public_id}/revoke", ['reason' => 'x'])->assertNotFound();
        }

        $this->assertReceived('active', true);
    }

    public function test_revoking_the_original_access_ends_and_announces_every_share(): void
    {
        $this->shared();
        $this->share($this->third);

        $this->actingAs($this->records)->post("{$this->url}/documents/{$this->document->public_id}/access/revoke", ['reason' => 'Wrong scan'])->assertSessionHas('success');

        foreach ([$this->otherDoctor, $this->third] as $recipient) {
            $this->assertReceived('revoked', false, $recipient);
            $this->assertSame(1, $recipient->notifications()->where('data', 'like', '%Shared access ended%')->count());
        }
    }

    public function test_a_share_is_unavailable_while_the_document_is_blocked_or_the_sharer_has_no_access(): void
    {
        $this->shared();

        $this->document->forceFill(['restricted_at' => now()])->save();
        $this->assertReceived('unavailable', false);
        $this->document->forceFill(['restricted_at' => null])->save();
        $this->assertReceived('active', true);

        UserPermission::create(['user_id' => $this->doctor->id, 'permission' => 'documents.access', 'type' => 'revoke', 'updated_by' => 1]);
        $this->assertReceived('unavailable', false);
        $this->assertSame('active', DocumentAccessGrant::sole()->status->value);
    }

    public function test_download_is_allowed_only_when_both_agree(): void
    {
        $share = $this->shared();
        $this->assertSame(404, $this->fileStatus($this->otherDoctor, 'download'));

        $this->actingAs($this->doctor)->post("/shares/{$share->public_id}/revoke");
        $this->shared(['can_download' => true]);
        $this->assertSame(200, $this->fileStatus($this->otherDoctor, 'download'));

        DocumentAccessGrant::sole()->update(['can_download' => false]);
        $this->assertSame(404, $this->fileStatus($this->otherDoctor, 'download'));
    }

    public function test_turning_sharing_off_hides_it_but_shares_can_still_be_stopped(): void
    {
        $share = $this->shared();
        SystemSetting::create(['setting_key' => 'sharing_enabled', 'setting_value' => false]);

        $this->share($this->third)->assertNotFound();
        $this->actingAs($this->doctor)->get("/documents/{$this->document->public_id}")->assertInertia(fn ($page) => $page->where('sharing', null)->has('shares', 1));
        $this->assertReceived('active', true);
        $this->actingAs($this->doctor)->post("/shares/{$share->public_id}/revoke")->assertSessionHas('success');
    }

    public function test_a_recipient_reports_a_problem_to_medical_records(): void
    {
        $share = $this->shared();
        $report = fn (User $user, array $data = ['problem' => 'Page 2 is blank']) => $this->actingAs($user)->post("/shares/{$share->public_id}/issues", $data);

        $report($this->otherDoctor, [])->assertSessionHasErrors('problem');
        $before = $this->records->notifications()->count();
        $report($this->otherDoctor)->assertSessionHas('success');

        $this->assertSame($before + 1, $this->records->notifications()->count());
        $this->assertStringContainsString('Page 2 is blank', json_encode($this->actingAs($this->records)->get($this->url)->viewData('page')['props']['conversation']));
        $this->assertStringNotContainsString('Page 2', DB::table('audit_logs')->get()->toJson() . DB::table('notifications')->get()->toJson());
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'share.issue_reported')->count());

        foreach ([$this->doctor, $this->third, $this->records, $this->admin] as $user) {
            $report($user)->assertNotFound();
        }
    }

    public function test_staff_have_no_shared_with_me_page(): void
    {
        $this->actingAs($this->records)->get('/shared-with-me')->assertForbidden();
        $this->actingAs($this->admin)->get('/shared-with-me')->assertForbidden();
    }

    public function test_shared_with_me_says_nothing_about_the_request(): void
    {
        $this->shared();
        $content = $this->actingAs($this->otherDoctor)->get('/shared-with-me')->getContent();

        $this->assertStringNotContainsString($this->request->reference_number, $content);
        $this->travelTo('2026-12-20 00:00:00');
        $this->assertStringNotContainsString($this->document->public_id, $this->get('/shared-with-me')->getContent());
    }
}
