<?php

namespace Tests\Feature\Requests;

use App\Enums\RequestStatus as S;
use App\Models\DocumentRequest;
use App\Models\RequestAttachment;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\TestFiles;
use Tests\TestCase;

class RequestAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private User $otherDoctor;

    private User $records;

    private User $admin;

    private DocumentRequest $request;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('medical_documents');
        // Fixed names: searching for one doctor must not match the other by chance.
        $this->doctor = User::factory()->doctor()->create(['fname' => 'Juan', 'lname' => 'Reyes', 'username' => 'jreyes']);
        $this->otherDoctor = User::factory()->doctor()->create(['fname' => 'Maria', 'lname' => 'Lim', 'username' => 'mlim']);
        $this->records = User::factory()->medicalRecords()->create();
        $this->admin = User::factory()->admin()->create();
        $this->request = DocumentRequest::factory()->create([
            'requested_by' => $this->doctor->id, 'status' => S::UnderVerification,
            'title' => 'Testcase summary', 'additional_information' => 'Ward 3',
        ]);
        $this->url = "/requests/{$this->request->reference_number}";
    }

    private function postMessage(User $user, array $data = ['message' => 'Hello']): TestResponse
    {
        return $this->actingAs($user)->post("{$this->url}/messages", $data);
    }

    public function test_the_requesting_doctor_and_medical_records_see_everything(): void
    {
        $this->postMessage($this->doctor);

        foreach ([$this->doctor, $this->records] as $user) {
            $this->actingAs($user)->get($this->url)->assertInertia(fn ($page) => $page
                ->component('Requests/Show')
                ->where('request.additional_information', 'Ward 3')
                ->where('conversation.0.message', 'Hello')
                ->where('can.message', true));
        }
    }

    public function test_administrators_see_the_workflow_but_not_the_conversation(): void
    {
        $this->postMessage($this->doctor, ['message' => 'Private words', 'attachments' => [TestFiles::pdf()]]);

        $response = $this->actingAs($this->admin)->get($this->url)->assertInertia(fn ($page) => $page
            ->where('conversation', null)->where('actions', [])->where('can.message', false)->has('timeline'));
        $this->assertStringNotContainsString('Private words', $response->getContent());

        $this->postMessage($this->admin)->assertNotFound();
        $this->actingAs($this->admin)->get("{$this->url}/attachments/" . RequestAttachment::sole()->public_id)->assertNotFound();
    }

    public function test_another_doctor_cannot_reach_the_request_in_any_way(): void
    {
        $this->postMessage($this->doctor, ['message' => 'Hi', 'attachments' => [TestFiles::pdf()]]);
        $file = RequestAttachment::sole()->public_id;

        $this->actingAs($this->otherDoctor);
        $this->get($this->url)->assertNotFound();
        $this->post("{$this->url}/messages", ['message' => 'Hello'])->assertNotFound();
        $this->post("{$this->url}/actions", ['action' => 'cancel'])->assertNotFound();
        $this->get("{$this->url}/attachments/{$file}")->assertNotFound();

        // Looks exactly like a reference number that does not exist.
        $this->get('/requests/MRR-2026-999999')->assertNotFound();
        $this->assertSame(4, DB::table('audit_logs')->where('action', 'access.refused')->where('user_id', $this->otherDoctor->id)->count());
    }

    public function test_a_file_cannot_be_opened_through_another_request(): void
    {
        $this->postMessage($this->doctor, ['message' => 'Hi', 'attachments' => [TestFiles::pdf()]]);
        $file = RequestAttachment::sole()->public_id;
        $own = DocumentRequest::factory()->create(['requested_by' => $this->otherDoctor->id]);

        $this->actingAs($this->otherDoctor)->get("/requests/{$own->reference_number}/attachments/{$file}")->assertNotFound();
    }

    public function test_attachments_are_served_privately_and_audited(): void
    {
        $this->postMessage($this->doctor, ['attachments' => [TestFiles::pdf('Consent.pdf')]])->assertSessionHasNoErrors();
        $attachment = RequestAttachment::sole();
        $url = "{$this->url}/attachments/{$attachment->public_id}";

        $response = $this->actingAs($this->records)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame(TestFiles::PDF, $response->streamedContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'attachment.viewed', 'entity_id' => $attachment->id, 'user_id' => $this->records->id]);

        $page = $this->get($this->url)->getContent();
        $this->assertStringContainsString($attachment->public_id, $page);
        $this->assertStringNotContainsString(basename($attachment->storage_path), $page);

        auth()->logout();
        $this->get($url)->assertRedirect('/login');
    }

    public function test_access_to_the_conversation_ends_with_the_permission(): void
    {
        UserPermission::create(['user_id' => $this->records->id, 'permission' => 'requests.process', 'type' => UserPermission::REVOKE, 'updated_by' => 1]);

        $this->actingAs($this->records)->get($this->url)->assertInertia(fn ($page) => $page->where('conversation', null));
        $this->postMessage($this->records)->assertNotFound();
    }

    public function test_the_conversation_closes_with_the_request(): void
    {
        foreach ([S::Closed, S::Rejected, S::Cancelled] as $status) {
            $this->request->forceFill(['status' => $status])->save();
            $this->postMessage($this->doctor)->assertSessionHas('error');
        }

        $this->assertDatabaseCount('request_activities', 0);
    }

    public function test_a_message_needs_text_or_a_file(): void
    {
        $this->postMessage($this->doctor, ['message' => ' '])->assertSessionHasErrors('message');
        $this->postMessage($this->doctor, ['message' => str_repeat('a', 5001)])->assertSessionHasErrors('message');
        $this->postMessage($this->doctor, ['message' => 'Hi', 'attachments' => [TestFiles::pdf('a.exe.pdf')]])->assertSessionHasErrors('attachments.0');
        $this->assertDatabaseCount('request_activities', 0);
    }

    public function test_message_text_stays_out_of_notifications_and_audit(): void
    {
        $this->postMessage($this->doctor, ['message' => 'Very private words', 'attachments' => [TestFiles::pdf()]]);

        $this->assertSame(1, $this->records->notifications()->count());
        $stored = DB::table('notifications')->get()->toJson() . DB::table('audit_logs')->get()->toJson();
        $this->assertStringNotContainsString('private words', $stored);
    }

    public function test_doctors_list_only_their_own_requests(): void
    {
        DocumentRequest::factory()->create(['requested_by' => $this->otherDoctor->id, 'title' => 'Testcase summary']);

        foreach (['', '?search=Testcase', '?queue=all', '?queue=verification'] as $query) {
            $this->actingAs($this->doctor)->get("/requests{$query}")->assertInertia(fn ($page) => $page
                ->where('requests.total', 1)
                ->where('requests.data.0.reference_number', $this->request->reference_number)
                ->where('queues.0.count', 1));
        }
    }

    public function test_staff_search_and_filter_the_queue(): void
    {
        $submitted = DocumentRequest::factory()->create(['requested_by' => $this->otherDoctor->id, 'status' => S::Submitted, 'title' => 'Percent%Name']);
        $this->actingAs($this->records);

        foreach ([
            'queue=incoming' => [$submitted],
            'queue=verification' => [$this->request],
            'queue=all&search=' . urlencode('summary testcase') => [$this->request],
            'queue=all&search=' . urlencode('%') => [$submitted],
            'queue=all&search=' . urlencode($this->doctor->lname) => [$this->request],
            'queue=all&category=' . $submitted->document_category_id => [$submitted],
            'queue=all&from=2099-01-01' => [],
        ] as $query => $expected) {
            $this->get("/requests?{$query}")->assertInertia(fn ($page) => $page->where('requests.data',
                fn ($rows) => collect($rows)->pluck('reference_number')->all() === array_map(fn ($row) => $row->reference_number, $expected)));
        }

        $this->get('/requests?queue=nonsense')->assertSessionHasErrors('queue');
    }
}
