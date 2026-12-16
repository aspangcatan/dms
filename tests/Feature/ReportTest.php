<?php

namespace Tests\Feature;

use App\DataTransferObjects\Access\GrantAccessData;
use App\Enums\RequestStatus as S;
use App\Models\DocumentCategory;
use App\Models\DocumentRequest;
use App\Models\RequestDocument;
use App\Models\User;
use App\Models\UserPermission;
use App\Services\DocumentAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-16 09:00:00');
        $this->admin = User::factory()->admin()->create();
        $section = DB::connection('user')->table('section')->insertGetId(['description' => 'Surgery']);
        $this->doctor = User::factory()->doctor()->create(['section' => $section]);
    }

    private function request(S $status, string $date = '2026-12-10', array $attributes = []): DocumentRequest
    {
        return DocumentRequest::factory()->create($attributes + ['requested_by' => $this->doctor->id, 'status' => $status, 'created_at' => "{$date} 08:00:00"]);
    }

    private function report(string $query = ''): TestResponse
    {
        return $this->actingAs($this->admin)->get("/admin/reports?{$query}");
    }

    public function test_requests_are_counted_by_outcome_category_and_department(): void
    {
        $category = DocumentCategory::factory()->create(['name' => 'Imaging']);
        foreach ([S::Submitted, S::DocumentPublished, S::Completed, S::Closed, S::Rejected, S::Cancelled] as $status) {
            $this->request($status, attributes: ['document_category_id' => $category->id]);
        }
        $other = User::factory()->doctor()->create();
        $this->request(S::Submitted, attributes: ['requested_by' => $other->id]);
        $this->request(S::Submitted, '2026-11-01');

        $this->report()->assertInertia(fn ($page) => $page->component('Admin/Reports')
            ->where('filters.from', '2026-11-17')->where('filters.to', '2026-12-16')
            ->where('report.requests', ['submitted' => 7, 'open' => 3, 'completed' => 2, 'rejected' => 1, 'cancelled' => 1])
            ->where('report.categories.0', ['label' => 'Imaging', 'total' => 6])
            ->where('report.departments', [['label' => 'Surgery', 'total' => 6], ['label' => 'No department', 'total' => 1]])
            ->where('report.doctors.0', ['label' => $this->doctor->name, 'total' => 6])
            // Waiting now is not limited to the period.
            ->where('waiting.0.status', 'submitted')->where('waiting.0.total', 3)->where('waiting.0.oldest', '2026-11-01T08:00:00+08:00'));

        $this->report("category={$category->id}")->assertInertia(fn ($page) => $page->where('report.requests.submitted', 6));
        $this->report('from=2026-11-01&to=2026-11-01')->assertInertia(fn ($page) => $page->where('report.requests.submitted', 1));
        $this->report('from=2026-12-10&to=2026-12-01')->assertSessionHasErrors('to');
        $this->report('from=yesterday')->assertSessionHasErrors('from');
    }

    public function test_access_is_counted_and_the_typical_wait_is_the_middle_one(): void
    {
        $records = User::factory()->medicalRecords()->create();
        $access = app(DocumentAccessService::class);
        foreach (['2026-12-15', '2026-12-14', '2026-11-20'] as $index => $submitted) {
            $document = RequestDocument::factory()->create(['document_request_id' => $this->request(S::DocumentPublished, $submitted)->id]);
            $grant = $access->grantOriginalAccess(new GrantAccessData($document, $records, $index + 1, false, true));
        }
        $access->revokeGrant($grant, $records, 'Wrong scan');
        $this->travelTo('2026-12-18 00:00:00'); // the one-day access has ended

        $this->report()->assertInertia(fn ($page) => $page
            ->where('report.days_to_document', 2)
            ->where('report.access', fn ($counts) => collect($counts)->all() == ['given' => 3, 'open' => 1, 'revoked' => 1, 'shared' => 0, 'expired' => 1]));
        $this->get('/')->assertInertia(fn ($page) => $page->where('figures.access.given', 3)->where('ending', null));
    }

    public function test_an_empty_period_works(): void
    {
        $this->report('from=2020-01-01&to=2020-01-31')->assertInertia(fn ($page) => $page
            ->where('report.requests.submitted', 0)->where('report.days_to_document', null)->where('report.categories', [])->where('report.activity', []));
    }

    public function test_user_activity_comes_from_the_audit_log(): void
    {
        foreach (['auth.login', 'document.viewed', 'document.viewed', 'access.refused', 'request.created'] as $action) {
            DB::table('audit_logs')->insert(['user_id' => $this->doctor->id, 'action' => $action, 'created_at' => '2026-12-16 08:00:00']);
        }

        $this->report()->assertInertia(fn ($page) => $page->where('report.activity.0', [
            'id' => $this->doctor->id, 'name' => $this->doctor->name, 'role' => 'Doctor', 'sign_ins' => 1, 'opened' => 2, 'downloaded' => 0, 'refused' => 1,
        ]));
    }

    public function test_reports_need_the_permission(): void
    {
        $records = User::factory()->medicalRecords()->create();

        $this->actingAs($this->doctor)->get('/admin/reports')->assertForbidden();
        $this->actingAs($records)->get('/admin/reports')->assertForbidden();
        UserPermission::create(['user_id' => $records->id, 'permission' => 'reports.view', 'type' => 'grant', 'updated_by' => 1]);
        $this->actingAs(User::find($records->id))->get('/admin/reports')->assertOk();
    }
}
