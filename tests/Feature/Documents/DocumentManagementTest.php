<?php

namespace Tests\Feature\Documents;

use App\Enums\RequestAction;
use App\Enums\RequestStatus as S;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentRequest;
use App\Models\RequestDocument;
use App\Models\RequestDocumentVersion;
use App\Models\User;
use App\Models\UserPermission;
use App\Models\UserPrivilege;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\TestFiles;

class DocumentManagementTest extends DocumentTestCase
{
    public function test_medical_records_uploads_a_document_as_an_unpublished_draft(): void
    {
        $this->upload()->assertSessionHasNoErrors();

        $document = RequestDocument::sole();
        $version = RequestDocumentVersion::sole();
        $this->assertFalse($document->is_published);
        $this->assertSame([$this->request->id, $this->category->id], [$document->document_request_id, $document->document_category_id]);
        $this->assertSame([1, 'Patient name.pdf', 'application/pdf', hash('sha256', TestFiles::PDF), $this->records->id],
            [$version->version, $version->original_filename, $version->mime_type, $version->sha256, (int) $version->uploaded_by]);
        $this->assertStringNotContainsString('Patient', $version->storage_path);
        Storage::disk('medical_documents')->assertExists($version->storage_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'document.uploaded', 'entity_id' => $document->id, 'user_id' => $this->records->id]);
        $this->assertSame(S::Processing, $this->request->fresh()->status);
    }

    public function test_only_staff_with_the_permission_can_change_documents(): void
    {
        $this->upload();
        $document = RequestDocument::sole();
        UserPermission::create(['user_id' => ($limited = User::factory()->medicalRecords()->create())->id, 'permission' => 'documents.manage', 'type' => UserPermission::REVOKE, 'updated_by' => 1]);

        foreach ([$this->doctor, $this->admin, $limited, $this->otherDoctor] as $user) {
            $expected = $user->is($this->otherDoctor) ? 404 : 403;
            $this->upload(user: $user)->assertStatus($expected);
            $this->replace($document, user: $user)->assertStatus($expected);
            $this->publish($document, user: $user)->assertStatus($expected);
            $this->put("{$this->url}/documents/{$document->public_id}", [])->assertStatus($expected);
            $this->post("{$this->url}/documents/{$document->public_id}/unpublish", ['reason' => 'x'])->assertStatus($expected);
        }

        $this->assertDatabaseCount('request_documents', 1);
        $this->assertDatabaseCount('request_document_versions', 1);
        $this->assertFalse($document->fresh()->is_published);
    }

    public function test_unsafe_files_are_refused(): void
    {
        foreach ([TestFiles::make('scan.pdf', "MZ\x90\0" . str_repeat("\0", 100)), TestFiles::pdf('scan.exe.pdf'), TestFiles::make('a.tiff', 'II*'), TestFiles::pdf()->size(20 * 1024 + 1)] as $file) {
            $this->upload($file)->assertSessionHasErrors('file');
        }
        $this->upload(changes: ['file' => null])->assertSessionHasErrors('file');
        $this->upload();
        $this->replace(RequestDocument::sole(), TestFiles::make('scan.pdf', '<html></html>'))->assertSessionHasErrors('file');

        $this->assertDatabaseCount('request_document_versions', 1);
        $this->assertCount(1, Storage::disk('medical_documents')->allFiles());
    }

    public function test_uploads_are_accepted_only_while_processing_or_published(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        foreach (S::cases() as $status) {
            $this->setStatus($status);
            $response = $this->upload();
            in_array($status, [S::Processing, S::DocumentPublished], true) ? $response->assertSessionHas('success') : $response->assertSessionHas('error');
        }

        $this->assertDatabaseCount('request_documents', 2);
        $this->assertCount(2, Storage::disk('medical_documents')->allFiles());
    }

    public function test_replacing_a_file_keeps_every_version(): void
    {
        $this->upload();
        $document = RequestDocument::sole();
        $this->replace($document, changes: ['reason' => ' '])->assertSessionHasErrors('reason');
        $this->replace($document)->assertSessionHas('success');

        $this->assertSame([1, 2], $document->versions()->orderBy('version')->pluck('version')->all());
        $this->assertSame('rescan.png', $document->currentVersion->original_filename);
        $this->assertSame('Page 2 was missing.', $document->currentVersion->replacement_reason);
        $this->assertCount(2, Storage::disk('medical_documents')->allFiles());
        $this->assertDatabaseHas('audit_logs', ['action' => 'document.replaced', 'entity_id' => $document->id]);
    }

    public function test_a_file_can_still_be_replaced_after_completion_but_not_before_processing(): void
    {
        $document = $this->publishedDocument();

        foreach ([S::Completed, S::Closed] as $status) {
            $this->setStatus($status);
            $this->replace($document)->assertSessionHas('success');
        }
        $this->setStatus(S::UnderVerification);
        $this->replace($document)->assertSessionHas('error');

        $this->assertSame(3, $document->versions()->count());
    }

    public function test_details_can_be_changed_until_the_document_is_published(): void
    {
        $this->upload();
        $document = RequestDocument::sole();
        $details = ['title' => 'Clinical abstract', 'description' => null, 'document_category_id' => $this->category->id];

        $this->put("{$this->url}/documents/{$document->public_id}", $details)->assertSessionHas('success');
        $this->assertSame('Clinical abstract', $document->fresh()->title);

        $this->publish($document);
        $this->put("{$this->url}/documents/{$document->public_id}", ['title' => 'Other'] + $details)->assertSessionHas('error');
        $this->assertSame('Clinical abstract', $document->fresh()->title);
    }

    public function test_publishing_gives_access_moves_the_request_and_notifies_the_doctor(): void
    {
        $document = $this->publishedDocument(['days' => 7, 'can_download' => true]);

        $this->assertTrue($document->is_published);
        $this->assertSame($this->records->id, (int) $document->published_by);
        $grant = DocumentAccessGrant::sole();
        $this->assertSame([$this->doctor->id, true, true, '2026-12-23 23:59:59'], [(int) $grant->user_id, $grant->can_download, $grant->can_share, $grant->expires_at->toDateTimeString()]);
        $this->assertSame(S::DocumentPublished, $this->request->fresh()->status);
        $this->assertSame(1, $this->doctor->notifications()->count());
        $this->assertDatabaseHas('request_activities', ['activity_type' => 'status_change', 'user_id' => $this->records->id, 'message' => 'Document published.']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'document.published', 'entity_id' => $document->id]);
    }

    public function test_the_category_days_are_offered_and_the_chosen_days_are_recorded(): void
    {
        $this->upload();
        $this->get($this->url)->assertInertia(fn ($page) => $page
            ->where('documents.0.default_days', 5)->where('documents.0.needs_access', true)
            ->where('durations.max_days', 30)->where('publishing.can_download', false)->where('publishing.can_share', true));

        $this->publish(RequestDocument::sole(), ['days' => 12]);

        $log = json_decode(DB::table('audit_logs')->where('action', 'access.granted')->sole()->metadata, true);
        $this->assertSame([5, 12], [$log['category_days'], $log['days']]);
    }

    public function test_days_must_be_within_the_maximum(): void
    {
        $this->upload();
        $document = RequestDocument::sole();

        foreach ([0, -1, 31, 'abc'] as $days) {
            $this->publish($document, ['days' => $days])->assertSessionHasErrors('days');
        }
        $this->publish($document, ['days' => null])->assertSessionHas('error');

        $this->assertFalse($document->fresh()->is_published);
        $this->assertSame(S::Processing, $this->request->fresh()->status);
    }

    public function test_publishing_changes_nothing_when_access_cannot_be_given(): void
    {
        $this->upload();
        $document = RequestDocument::sole();
        $this->doctor->privilege->newQuery()->getConnection()->table('user_priv')->where('user_id', $this->doctor->id)->delete();

        $this->publish($document)->assertSessionHas('error');

        $this->assertFalse($document->fresh()->is_published);
        $this->assertNull($document->fresh()->published_at);
        $this->assertSame(S::Processing, $this->request->fresh()->status);
        $this->assertDatabaseCount('document_access_grants', 0);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'document.published']);
    }

    public function test_a_first_publication_needs_an_open_processing_stage(): void
    {
        $this->upload();

        foreach ([S::UnderVerification, S::Completed, S::Closed, S::Cancelled] as $status) {
            $this->setStatus($status);
            $this->publish(RequestDocument::sole())->assertSessionHas('error');
        }

        $this->assertDatabaseCount('document_access_grants', 0);
    }

    public function test_republishing_restores_the_same_access_without_lengthening_it(): void
    {
        $document = $this->publishedDocument(['days' => 7]);
        $this->publish($document)->assertSessionHas('error'); // already published

        $this->travelTo('2026-12-18 09:00:00');
        $this->setStatus(S::Closed);
        $this->post("{$this->url}/documents/{$document->public_id}/unpublish", ['reason' => 'Wrong page order'])->assertSessionHas('success');
        $this->assertFalse($document->fresh()->is_published);
        $this->assertNotNull($document->fresh()->published_at);

        $this->publish($document, ['days' => 30])->assertSessionHas('success');
        $this->assertSame('2026-12-23 23:59:59', DocumentAccessGrant::sole()->expires_at->toDateTimeString());
        $this->assertSame(S::Closed, $this->request->fresh()->status);
    }

    public function test_republishing_after_expiry_starts_new_access(): void
    {
        $document = $this->publishedDocument(['days' => 1]);
        $this->post("{$this->url}/documents/{$document->public_id}/unpublish", ['reason' => 'Check needed']);
        $this->travelTo('2026-12-20 09:00:00');
        $this->publish($document, ['days' => 2])->assertSessionHas('success');

        $this->assertSame(['expired', 'active'], DocumentAccessGrant::orderBy('id')->get()->map(fn ($grant) => $grant->status->value)->all());
    }

    public function test_a_second_document_can_be_published_on_the_same_request(): void
    {
        $this->publishedDocument();
        $this->publishedDocument();

        $this->assertDatabaseCount('document_access_grants', 2);
        $this->assertSame(S::DocumentPublished, $this->request->fresh()->status);
    }

    public function test_a_reopened_request_can_be_marked_as_published_by_hand(): void
    {
        $this->publishedDocument();
        $this->setStatus(S::Processing);
        $this->actingAs($this->records)->post("{$this->url}/actions", ['action' => RequestAction::MarkPublished->value])->assertSessionHas('success');
        $this->assertSame(S::DocumentPublished, $this->request->fresh()->status);
    }

    public function test_a_document_cannot_be_changed_through_another_request(): void
    {
        $this->upload();
        $document = RequestDocument::sole();
        $other = DocumentRequest::factory()->create(['requested_by' => $this->otherDoctor->id]);

        $this->post("/requests/{$other->reference_number}/documents/{$document->public_id}/publish", ['days' => 3, 'can_download' => false, 'can_share' => false])->assertNotFound();
        $this->assertFalse($document->fresh()->is_published);
    }

    public function test_titles_and_reasons_stay_out_of_audit_and_notifications(): void
    {
        $document = $this->publishedDocument();
        $this->replace($document, changes: ['reason' => 'Secret reason']);

        $stored = DB::table('audit_logs')->get()->toJson() . DB::table('notifications')->get()->toJson();
        foreach (['Discharge summary', 'Secret reason', 'Patient name'] as $text) {
            $this->assertStringNotContainsString($text, $stored);
        }
    }
}
