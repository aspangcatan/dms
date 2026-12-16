<?php

namespace Tests\Feature\Requests;

use App\Enums\RequestStatus;
use App\Models\DocumentCategory;
use App\Models\DocumentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RequestSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private User $records;

    private DocumentCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-16 09:00:00');
        $this->doctor = User::factory()->doctor()->create();
        $this->records = User::factory()->medicalRecords()->create();
        $this->category = DocumentCategory::factory()->create();
    }

    private function payload(array $changes = []): array
    {
        return $changes + [
            'title' => 'Discharge summary, 2025 admission',
            'document_category_id' => $this->category->id,
            'additional_information' => 'Pilar Testcase, for follow-up',
        ];
    }

    public function test_doctor_submits_a_request(): void
    {
        $this->actingAs($this->doctor)->post('/requests', $this->payload())->assertSessionHasNoErrors();

        $request = DocumentRequest::sole();
        $this->assertSame(sprintf('MRR-2026-%06d', $request->id), $request->reference_number);
        $this->assertSame(RequestStatus::Submitted, $request->status);
        $this->assertSame($this->doctor->id, $request->requested_by);
        $this->assertSame('Discharge summary, 2025 admission', $request->title);
        $this->assertSame('Pilar Testcase, for follow-up', $request->additional_information);
        $this->assertDatabaseHas('request_activities', ['document_request_id' => $request->id, 'activity_type' => 'status_change', 'user_id' => $this->doctor->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.created', 'entity_id' => $request->id, 'user_id' => $this->doctor->id]);

        $this->actingAs($this->records)->get('/requests')->assertInertia(fn ($page) => $page
            ->where('filters.queue', 'incoming')
            ->where('requests.data.0.reference_number', $request->reference_number));
    }

    public function test_request_is_always_recorded_under_the_signed_in_doctor(): void
    {
        $other = User::factory()->doctor()->create();

        $this->actingAs($this->doctor)->post('/requests', $this->payload([
            'requested_by' => $other->id, 'status' => 'approved', 'reference_number' => 'X', 'approved_by' => $other->id,
        ]));

        $request = DocumentRequest::sole();
        $this->assertSame($this->doctor->id, $request->requested_by);
        $this->assertSame(RequestStatus::Submitted, $request->status);
        $this->assertStringStartsWith('MRR-', $request->reference_number);
        $this->assertNull($request->approved_by);
    }

    public function test_only_doctors_can_submit(): void
    {
        foreach ([$this->records, User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get('/')->assertInertia(fn ($page) => $page->where('requestCategories', null));
            $this->post('/requests', $this->payload())->assertForbidden();
        }

        $this->assertDatabaseCount('document_requests', 0);
    }

    public function test_the_form_offers_only_active_categories_and_needs_only_title_and_category(): void
    {
        DocumentCategory::factory()->create(['is_active' => false]);

        $this->actingAs($this->doctor)->get('/')->assertInertia(fn ($page) => $page
            ->has('requestCategories', 1)->where('requestCategories.0.id', $this->category->id));
        $this->post('/requests', $this->payload(['additional_information' => null]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('document_requests', 1);
    }

    public function test_details_are_validated(): void
    {
        $inactive = DocumentCategory::factory()->create(['is_active' => false]);
        $this->actingAs($this->doctor);

        foreach ([
            ['title' => ''], ['title' => str_repeat('a', 256)], ['additional_information' => str_repeat('a', 5001)],
            ['document_category_id' => ''], ['document_category_id' => $inactive->id], ['document_category_id' => 999],
        ] as $change) {
            $this->post('/requests', $this->payload($change))->assertSessionHasErrors(array_key_first($change));
        }

        $this->assertDatabaseCount('document_requests', 0);
    }

    public function test_medical_records_staff_are_notified_without_request_details(): void
    {
        $inactive = User::factory()->medicalRecords()->inactive()->create();

        $this->actingAs($this->doctor)->post('/requests', $this->payload());

        $this->assertDatabaseCount('notifications', 1);
        $notification = $this->records->notifications()->sole();
        $this->assertSame(DocumentRequest::sole()->reference_number, $notification->data['reference_number']);
        foreach (['Testcase', 'Discharge'] as $detail) {
            $this->assertStringNotContainsString($detail, json_encode($notification->data));
        }
        $this->assertSame(0, $inactive->notifications()->count());
    }

    public function test_request_details_never_reach_the_audit_log(): void
    {
        $this->actingAs($this->doctor)->post('/requests', $this->payload());

        $log = DB::table('audit_logs')->get()->toJson();
        foreach (['Testcase', 'Pilar', 'Discharge', 'follow-up'] as $detail) {
            $this->assertStringNotContainsString($detail, $log);
        }
    }
}
