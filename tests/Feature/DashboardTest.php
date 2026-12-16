<?php

namespace Tests\Feature;

use App\Enums\RequestStatus as S;
use App\Models\DocumentRequest;
use App\Models\RequestDocument;
use App\Models\User;
use App\Notifications\RequestNotification;
use App\DataTransferObjects\Access\GrantAccessData;
use App\Services\DocumentAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private User $otherDoctor;

    private User $records;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-16 09:00:00');
        [$this->doctor, $this->otherDoctor] = User::factory()->doctor()->count(2)->create();
        $this->records = User::factory()->medicalRecords()->create();
    }

    private function request(S $status, ?User $doctor = null): DocumentRequest
    {
        return DocumentRequest::factory()->create(['requested_by' => ($doctor ?? $this->doctor)->id, 'status' => $status]);
    }

    private function references(string $key, array $requests): \Closure
    {
        $expected = array_map(fn (DocumentRequest $request) => $request->reference_number, $requests);

        return fn ($page) => $page->where($key, fn ($rows) => collect($rows)->pluck('reference_number')->all() === $expected);
    }

    public function test_medical_records_sees_requests_waiting_for_them_oldest_first(): void
    {
        $processing = $this->request(S::Processing);
        $this->request(S::ForClarification);
        $this->request(S::Closed);
        $submitted = $this->request(S::Submitted);

        $this->actingAs($this->records)->get('/')->assertInertia($this->references('waiting', [$processing, $submitted]));
        $this->get('/')->assertInertia(fn ($page) => $page->where('documents', null)->where('queues.0.count', 4));
    }

    public function test_a_doctor_sees_only_their_own_work(): void
    {
        $this->request(S::ForClarification, $this->otherDoctor);
        $mine = $this->request(S::ForClarification);
        $done = $this->request(S::Closed);

        $this->actingAs($this->doctor)->get('/')->assertInertia($this->references('waiting', [$mine]));
        $this->get('/')->assertInertia($this->references('recent', [$done, $mine]));
        $this->get('/')->assertInertia(fn ($page) => $page->where('queues.0.count', 2));
    }

    public function test_a_doctor_sees_documents_only_while_they_can_be_opened(): void
    {
        $document = RequestDocument::factory()->requestedBy($this->doctor)->create();
        RequestDocument::factory()->requestedBy($this->otherDoctor)->create();
        app(DocumentAccessService::class)->grantOriginalAccess(new GrantAccessData($document, $this->records, 1, false, false));

        $this->actingAs($this->doctor)->get('/')->assertInertia(fn ($page) => $page->has('documents', 1)->where('documents.0.id', $document->public_id));
        $this->actingAs($this->otherDoctor)->get('/')->assertInertia(fn ($page) => $page->has('documents', 0));

        $this->travelTo('2026-12-18 00:00:00');
        $this->actingAs($this->doctor)->get('/')->assertInertia(fn ($page) => $page->has('documents', 0));
    }

    public function test_administrators_have_no_work_queue_and_no_documents(): void
    {
        $this->request(S::Submitted);

        $this->actingAs(User::factory()->admin()->create())->get('/')->assertInertia(fn ($page) => $page
            ->where('waiting', null)->where('documents', null)->has('recent', 1));
    }

    public function test_the_bell_shows_and_clears_only_your_own_notifications(): void
    {
        foreach ([$this->doctor, $this->otherDoctor] as $user) {
            $user->notify(new RequestNotification('MRR-2026-000001', 'Request received', 'Medical Records received your request.'));
        }

        $this->actingAs($this->doctor)->get('/')->assertInertia(fn ($page) => $page
            ->where('notifications.unread', 1)->has('notifications.items', 1)
            ->where('notifications.items.0.reference_number', 'MRR-2026-000001'));

        $this->post('/notifications/read')->assertRedirect();
        $this->get('/')->assertInertia(fn ($page) => $page->where('notifications.unread', 0)->has('notifications.items', 1));
        $this->assertSame(1, $this->otherDoctor->unreadNotifications()->count());
    }
}
