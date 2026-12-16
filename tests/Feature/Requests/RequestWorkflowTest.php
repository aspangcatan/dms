<?php

namespace Tests\Feature\Requests;

use App\Enums\RequestAction as A;
use App\Enums\RequestStatus as S;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentRequest;
use App\Models\RequestDocument;
use App\Models\User;
use App\Models\UserPermission;
use App\DataTransferObjects\Access\GrantAccessData;
use App\Services\DocumentAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class RequestWorkflowTest extends TestCase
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

    private function request(S $status): DocumentRequest
    {
        return DocumentRequest::factory()->create(['requested_by' => $this->doctor->id, 'status' => $status]);
    }

    private function act(User $user, DocumentRequest $request, A|string $action, ?string $reason = null)
    {
        return $this->actingAs($user)->post("/requests/{$request->reference_number}/actions", [
            'action' => $action instanceof A ? $action->value : $action, 'reason' => $reason,
        ]);
    }

    public function test_medical_records_takes_a_request_from_submitted_to_processing(): void
    {
        $request = $this->request(S::Submitted);

        foreach ([[A::Receive, S::Received, 'received'], [A::StartVerification, S::UnderVerification, 'verified'],
            [A::Approve, S::Approved, 'approved'], [A::StartProcessing, S::Processing, null]] as [$action, $status, $step]) {
            $this->act($this->records, $request, $action)->assertSessionHas('success');
            $request->refresh();
            $this->assertSame($status, $request->status);

            if ($step) {
                $this->assertSame($this->records->id, (int) $request->{"{$step}_by"});
                $this->assertSame('2026-12-16 09:00:00', $request->{"{$step}_at"}->toDateTimeString());
            }
        }

        $this->assertDatabaseCount('request_activities', 4);
        $this->assertSame(4, \App\Models\AuditLog::where('action', 'request.status_changed')->count());
    }

    public function test_every_action_is_refused_from_every_other_status(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        foreach (A::cases() as $action) {
            $user = $action === A::Cancel ? $this->doctor : $this->records;

            foreach (S::cases() as $status) {
                if (in_array($status, $action->allowedFrom(), true)) {
                    $this->assertTrue($status->canBecome($action->to()), "{$action->value} contradicts RequestStatus from {$status->value}");

                    continue;
                }

                $request = $this->request($status);
                $this->act($user, $request, $action, 'A reason')->assertSessionHas('error');
                $this->assertSame($status, $request->fresh()->status, "{$action->value} from {$status->value}");
            }
        }

        $this->assertDatabaseCount('request_activities', 0);
    }

    public function test_repeated_changes_are_slowed_down(): void
    {
        $request = $this->request(S::Closed);

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->act($this->records, $request, A::Receive)->assertRedirect();
        }

        $this->act($this->records, $request, A::Receive)->assertStatus(429);
    }

    public function test_every_listed_transition_has_an_action(): void
    {
        foreach (S::cases() as $from) {
            foreach ($from->nextStatuses() as $to) {
                $this->assertNotEmpty(array_filter(A::cases(), fn (A $action) => in_array($from, $action->allowedFrom(), true) && $action->to() === $to), "{$from->value} to {$to->value}");
            }
        }
    }

    public function test_a_status_cannot_be_sent_directly(): void
    {
        $request = $this->request(S::Submitted);

        $this->act($this->records, $request, 'approved')->assertSessionHasErrors('action');
        $this->actingAs($this->records)->post("/requests/{$request->reference_number}/actions", ['action' => ['approve']])->assertSessionHasErrors('action');
        $this->act($this->records, $request, A::Receive);
        $this->actingAs($this->records)->post("/requests/{$request->reference_number}/actions", ['action' => 'start_verification', 'status' => 'closed']);

        $this->assertSame(S::UnderVerification, $request->fresh()->status);
    }

    public function test_doctors_and_administrators_cannot_process_requests(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (A::cases() as $action) {
            if ($action === A::Cancel) {
                continue;
            }

            $request = $this->request($action->allowedFrom()[0]);
            foreach ([$this->doctor, $admin] as $user) {
                $this->act($user, $request, $action, 'A reason')->assertForbidden();
            }
            $this->assertSame($action->allowedFrom()[0], $request->fresh()->status);
        }
    }

    public function test_staff_without_the_decide_permission_cannot_approve_or_reject(): void
    {
        UserPermission::create(['user_id' => $this->records->id, 'permission' => 'requests.decide', 'type' => UserPermission::REVOKE, 'updated_by' => 1]);
        $request = $this->request(S::UnderVerification);

        $this->act($this->records, $request, A::Approve)->assertForbidden();
        $this->act($this->records, $request, A::Reject, 'A reason')->assertForbidden();
        $this->get("/requests/{$request->reference_number}")->assertInertia(fn ($page) => $page
            ->where('actions', fn ($actions) => collect($actions)->pluck('value')->all() === ['request_clarification']));
    }

    public function test_rejecting_clarifying_and_reopening_need_a_reason(): void
    {
        foreach ([[A::Reject, S::UnderVerification], [A::RequestClarification, S::UnderVerification], [A::Reopen, S::Closed]] as [$action, $status]) {
            $request = $this->request($status);
            $this->act($this->records, $request, $action)->assertSessionHasErrors('reason');
            $this->act($this->records, $request, $action, '   ')->assertSessionHasErrors('reason');
            $this->assertSame($status, $request->fresh()->status);
        }

        $request = $this->request(S::UnderVerification);
        $this->act($this->records, $request, A::Reject, 'No such admission.');
        $request->refresh();
        $this->assertSame([S::Rejected, 'No such admission.', $this->records->id], [$request->status, $request->rejection_reason, (int) $request->rejected_by]);
    }

    public function test_clarification_is_asked_and_answered(): void
    {
        $request = $this->request(S::UnderVerification);

        $this->act($this->records, $request, A::RequestClarification, 'Which admission date?');
        $this->assertSame(S::ForClarification, $request->fresh()->status);
        $this->assertDatabaseHas('request_activities', ['activity_type' => 'message', 'message' => 'Which admission date?', 'user_id' => $this->records->id]);
        $this->assertSame(1, $this->doctor->notifications()->count());

        $this->actingAs($this->doctor)->post("/requests/{$request->reference_number}/messages", ['message' => 'March 2025.'])->assertSessionHasNoErrors();
        $this->assertSame(S::UnderVerification, $request->fresh()->status);
        $this->assertDatabaseHas('request_activities', ['activity_type' => 'message', 'message' => 'March 2025.', 'user_id' => $this->doctor->id]);
        $this->assertSame(1, $this->records->notifications()->count());
    }

    public function test_text_sent_with_an_action_that_takes_none_is_dropped(): void
    {
        $request = $this->request(S::UnderVerification);

        $this->act($this->records, $request, A::Approve, 'Private question');

        $this->assertSame(S::Approved, $request->fresh()->status);
        $this->assertStringNotContainsString('Private question', $request->activities()->get()->toJson());
    }

    public function test_a_staff_message_does_not_answer_the_clarification(): void
    {
        $request = $this->request(S::ForClarification);

        $this->actingAs($this->records)->post("/requests/{$request->reference_number}/messages", ['message' => 'Any update?']);

        $this->assertSame(S::ForClarification, $request->fresh()->status);
    }

    public function test_doctor_cancels_only_their_own_request_and_only_before_a_decision(): void
    {
        $request = $this->request(S::Received);
        $this->act(User::factory()->doctor()->create(), $request, A::Cancel)->assertNotFound();
        $this->act($this->records, $request, A::Cancel)->assertForbidden();
        $this->assertSame(S::Received, $request->fresh()->status);

        $this->act($this->doctor, $request, A::Cancel, 'No longer needed');
        $request->refresh();
        $this->assertSame([S::Cancelled, 'No longer needed'], [$request->status, $request->cancellation_reason]);
        $this->assertSame(1, $this->records->notifications()->count());
    }

    public function test_reopening_clears_the_earlier_outcome_but_keeps_the_history(): void
    {
        $request = $this->request(S::UnderVerification);
        $this->act($this->records, $request, A::Reject, 'Wrong patient.');
        $this->act($this->records, $request, A::Reopen, 'Doctor sent the right number.');

        $request->refresh();
        $this->assertSame(S::UnderVerification, $request->status);
        $this->assertNull($request->rejected_at);
        $this->assertNull($request->rejection_reason);
        $this->assertStringContainsString('Wrong patient.', json_encode($request->activities()->pluck('metadata')));
    }

    public function test_marking_as_published_needs_a_published_document(): void
    {
        $request = $this->request(S::Processing);
        $this->act($this->records, $request, A::MarkPublished)->assertSessionHas('error');
        $this->assertSame(S::Processing, $request->fresh()->status);

        RequestDocument::factory()->create(['document_request_id' => $request->id]);
        $this->act($this->records, $request, A::MarkPublished)->assertSessionHas('success');
        $this->assertSame(S::DocumentPublished, $request->fresh()->status);
    }

    public function test_completing_closing_and_reopening_leave_document_access_alone(): void
    {
        $request = $this->request(S::DocumentPublished);
        $document = RequestDocument::factory()->create(['document_request_id' => $request->id]);
        $access = app(DocumentAccessService::class);
        $access->grantOriginalAccess(new GrantAccessData($document, $this->records, 7, true, true));
        $before = DocumentAccessGrant::sole()->getAttributes();

        foreach ([[A::Complete, null], [A::Close, null], [A::Reopen, 'Second document needed']] as [$action, $reason]) {
            $this->act($this->records, $request, $action, $reason)->assertSessionHas('success');
            $this->assertTrue($access->canViewDocument($this->doctor, $document->fresh()));
        }

        $this->assertSame($before, DocumentAccessGrant::sole()->getAttributes());
    }

    public function test_doctor_is_notified_of_the_outcome(): void
    {
        foreach ([[A::Receive, S::Submitted], [A::Approve, S::UnderVerification], [A::Reject, S::UnderVerification]] as [$action, $from]) {
            $this->act($this->records, $this->request($from), $action, 'Contains clinical detail');
        }

        $this->assertSame(3, $this->doctor->notifications()->count());
        $this->assertStringNotContainsString('clinical detail', $this->doctor->notifications()->pluck('data')->toJson());
        $this->assertSame(0, $this->records->notifications()->count());
    }
}
