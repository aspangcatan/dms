<?php

namespace Tests\Feature\Requests;

use App\Enums\RequestStatus;
use App\Models\DocumentCategory;
use App\Models\DocumentRequest;
use App\Models\RequestAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\TestFiles;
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
        Storage::fake('medical_documents');
        $this->doctor = User::factory()->doctor()->create();
        $this->records = User::factory()->medicalRecords()->create();
        $this->category = DocumentCategory::factory()->create();
    }

    private function payload(array $changes = []): array
    {
        return $changes + [
            'patient_hospital_number' => 'HN-0001',
            'patient_last_name' => 'Testcase',
            'patient_first_name' => 'Pilar',
            'patient_middle_name' => null,
            'patient_suffix' => null,
            'patient_birthdate' => '1980-02-29',
            'document_category_id' => $this->category->id,
            'document_requested' => 'Discharge summary, 2025 admission',
            'purpose' => 'Follow-up consultation',
            'remarks' => null,
        ];
    }

    public function test_doctor_submits_a_request(): void
    {
        $this->actingAs($this->doctor)->post('/requests', $this->payload())->assertSessionHasNoErrors();

        $request = DocumentRequest::sole();
        $this->assertSame(sprintf('MRR-2026-%06d', $request->id), $request->reference_number);
        $this->assertSame(RequestStatus::Submitted, $request->status);
        $this->assertSame($this->doctor->id, $request->requested_by);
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
            $this->actingAs($user)->get('/requests/create')->assertForbidden();
            $this->post('/requests', $this->payload())->assertForbidden();
        }

        $this->assertDatabaseCount('document_requests', 0);
    }

    public function test_details_are_validated(): void
    {
        $inactive = DocumentCategory::factory()->create(['is_active' => false]);
        $this->actingAs($this->doctor);

        foreach ([
            ['patient_hospital_number' => ''], ['patient_last_name' => ''], ['patient_first_name' => ''],
            ['patient_birthdate' => '2027-01-01'], ['document_category_id' => $inactive->id], ['document_category_id' => 999],
            ['document_requested' => ''], ['purpose' => ''],
        ] as $change) {
            $this->post('/requests', $this->payload($change))->assertSessionHasErrors(array_key_first($change));
        }

        $this->assertDatabaseCount('document_requests', 0);
    }

    public function test_medical_records_staff_are_notified_without_patient_details(): void
    {
        $inactive = User::factory()->medicalRecords()->inactive()->create();

        $this->actingAs($this->doctor)->post('/requests', $this->payload());

        $this->assertDatabaseCount('notifications', 1);
        $notification = $this->records->notifications()->sole();
        $this->assertSame(DocumentRequest::sole()->reference_number, $notification->data['reference_number']);
        $this->assertStringNotContainsString('Testcase', json_encode($notification->data));
        $this->assertSame(0, $inactive->notifications()->count());
    }

    public function test_patient_details_never_reach_the_audit_log(): void
    {
        $this->actingAs($this->doctor)->post('/requests', $this->payload());

        $log = DB::table('audit_logs')->get()->toJson();
        foreach (['Testcase', 'Pilar', 'HN-0001', 'Follow-up'] as $detail) {
            $this->assertStringNotContainsString($detail, $log);
        }
    }

    public function test_attachments_are_stored_privately_under_random_names(): void
    {
        $this->actingAs($this->doctor)->post('/requests', $this->payload(['attachments' => [TestFiles::pdf('Consent form.pdf'), TestFiles::png()]]))
            ->assertSessionHasNoErrors();

        $attachment = RequestAttachment::firstWhere('original_filename', 'Consent form.pdf');
        $this->assertSame('application/pdf', $attachment->mime_type);
        $this->assertSame(hash('sha256', TestFiles::PDF), $attachment->sha256);
        $this->assertStringNotContainsString('Consent', $attachment->storage_path);
        Storage::disk('medical_documents')->assertExists($attachment->storage_path);
        $this->assertDatabaseCount('request_attachments', 2);
    }

    public function test_unsafe_files_are_refused(): void
    {
        $this->actingAs($this->doctor);

        foreach ([
            TestFiles::make('scan.tiff', "II*\0"), // another type
            TestFiles::make('setup.exe', "MZ\x90\0"), // a program
            TestFiles::make('scan.pdf', "MZ\x90\0" . str_repeat("\0", 100)), // a renamed program
            TestFiles::pdf('scan.exe.pdf'), // a hidden program extension
            TestFiles::pdf('scan.php.pdf'), // a hidden script extension
            TestFiles::pdf('scan.jpg'), // a PDF named as an image
            TestFiles::make('scan.pdf', '<html><script>alert(1)</script></html>'), // a page named as a PDF
            TestFiles::pdf('scan.pdf')->size(20 * 1024 + 1), // a file that is too large
        ] as $file) {
            $response = $this->post('/requests', $this->payload(['attachments' => [$file]]));
            $response->assertSessionHasErrors('attachments.0');
        }

        $this->assertDatabaseCount('document_requests', 0);
        $this->assertSame([], Storage::disk('medical_documents')->allFiles());
    }

    public function test_stored_files_are_removed_when_saving_fails(): void
    {
        RequestAttachment::creating(fn () => throw new \RuntimeException('database failure'));

        try {
            $this->actingAs($this->doctor)->post('/requests', $this->payload(['attachments' => [TestFiles::pdf()]]))->assertStatus(500);
        } finally {
            RequestAttachment::flushEventListeners();
            RequestAttachment::clearBootedModels();
        }

        $this->assertDatabaseCount('document_requests', 0);
        $this->assertSame([], Storage::disk('medical_documents')->allFiles());
    }
}
