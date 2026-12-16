<?php

namespace Tests\Feature\Documents;

use App\Models\DocumentRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AuditLogPageTest extends DocumentTestCase
{
    private function actions(string $query): array
    {
        $response = $this->actingAs($this->admin)->get("/admin/audit-logs?{$query}")->assertOk();

        return collect($response->viewData('page')['props']['logs']['data'])->pluck('action')->all();
    }

    public function test_an_administrator_finds_who_opened_a_document(): void
    {
        $document = $this->publishedDocument();
        $this->actingAs($this->doctor)->get("/documents/{$document->public_id}/file");
        $other = DocumentRequest::factory()->create(['requested_by' => $this->otherDoctor->id]);
        DB::table('audit_logs')->insert(['user_id' => $this->otherDoctor->id, 'action' => 'request.created', 'entity_type' => 'document_request', 'entity_id' => $other->id, 'created_at' => now()]);

        $this->assertSame(['Document opened'], $this->actions('action=document.viewed'));
        $this->assertSame(['Document opened'], $this->actions('person=' . urlencode($this->doctor->username)));
        $all = $this->actions("reference={$this->request->reference_number}");
        $this->assertContains('Access given', $all);
        $this->assertContains('Document uploaded', $all);
        $this->assertNotContains('Request submitted', $all);
        $this->assertSame([], $this->actions('from=2030-01-01'));
        $this->assertSame([], $this->actions('reference=NONE'));

        $this->get('/admin/audit-logs?action=document.viewed')->assertInertia(fn ($page) => $page
            ->where('logs.data.0.person', $this->doctor->name)
            ->where('logs.data.0.subject', ['title' => 'Discharge summary', 'reference_number' => $this->request->reference_number]));
        $this->get('/admin/audit-logs?action=access.granted')->assertInertia(fn ($page) => $page
            ->where('logs.data.0.details', fn ($details) => collect($details)->contains(['label' => 'Doctor', 'value' => $this->doctor->name])));
        $this->get('/admin/audit-logs?action=nonsense')->assertSessionHasErrors('action');
    }

    public function test_entries_about_deleted_or_unknown_things_still_show(): void
    {
        DB::table('audit_logs')->insert([
            ['user_id' => null, 'action' => 'category.deleted', 'entity_type' => 'document_category', 'entity_id' => 999, 'metadata' => json_encode(['name' => 'Old']), 'created_at' => now()],
            ['user_id' => 999999, 'action' => 'permissions.updated', 'entity_type' => 'user', 'entity_id' => 999998, 'metadata' => json_encode(['before' => [], 'after' => ['x' => 'grant']]), 'created_at' => now()],
        ]);

        $this->assertSame(['Permissions changed', 'Category deleted'], $this->actions(''));
    }

    public function test_only_administrators_read_it_and_nobody_changes_it(): void
    {
        foreach ([$this->doctor, $this->records] as $user) {
            $this->actingAs($user)->get('/admin/audit-logs')->assertForbidden();
        }
        foreach (['post', 'put', 'delete'] as $method) {
            $this->actingAs($this->admin)->{$method}('/admin/audit-logs')->assertStatus(405);
        }
    }

    public function test_administrators_are_told_once_about_repeated_refusals(): void
    {
        $document = $this->publishedDocument();
        $alerts = fn (User $user) => $user->notifications()->where('data', 'like', '%Repeated refused access%')->count();

        foreach (range(1, 12) as $try) {
            $this->actingAs($this->otherDoctor)->get("/documents/{$document->public_id}");
            $this->assertSame($try < 10 ? 0 : 1, $alerts($this->admin));
        }
        $this->assertSame(0, $alerts($this->records));
        $this->actingAs($this->admin)->get($this->admin->notifications()->first()->data['url'])
            ->assertInertia(fn ($page) => $page->has('logs.data', 12));
    }
}
