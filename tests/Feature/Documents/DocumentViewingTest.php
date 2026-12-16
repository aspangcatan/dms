<?php

namespace Tests\Feature\Documents;

use App\DataTransferObjects\Access\ShareDocumentData;
use App\Enums\RequestStatus as S;
use App\Models\DocumentAccessGrant;
use App\Models\RequestDocument;
use App\Services\DocumentAccessService;
use Illuminate\Support\Facades\DB;
use Tests\Support\TestFiles;

/** Covers mandated access tests 10 and 11 through the real URLs, and 12 for the request and document pages. */
class DocumentViewingTest extends DocumentTestCase
{
    private function assertCannotOpen($user, RequestDocument $document): void
    {
        $this->actingAs($user);
        foreach (['', '/file', '/download'] as $suffix) {
            $this->get("/documents/{$document->public_id}{$suffix}")->assertNotFound();
        }
    }

    public function test_the_doctor_opens_a_published_document(): void
    {
        $document = $this->publishedDocument();

        $this->actingAs($this->doctor)->get("/documents/{$document->public_id}")->assertInertia(fn ($page) => $page
            ->component('Documents/Show')->where('document.title', 'Discharge summary')->where('document.can_download', false));

        $response = $this->get("/documents/{$document->public_id}/file")->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringNotContainsString('Patient name', $response->headers->get('Content-Disposition'));
        $this->assertSame(TestFiles::PDF, $response->streamedContent());

        $log = DB::table('audit_logs')->where('action', 'document.viewed')->sole();
        $this->assertSame([$this->doctor->id, $document->id], [(int) $log->user_id, (int) $log->entity_id]);
        $this->assertSame(['version' => 1, 'grant_id' => DocumentAccessGrant::sole()->id], json_decode($log->metadata, true));
    }

    public function test_an_unpublished_document_is_hidden_from_the_doctor(): void
    {
        $this->upload();
        $this->assertCannotOpen($this->doctor, RequestDocument::sole());

        $response = $this->actingAs($this->doctor)->get($this->url)->assertInertia(fn ($page) => $page->where('documents', [])->where('publishing', null));
        $this->assertStringNotContainsString('Discharge summary"', $response->getContent());
        $this->assertStringNotContainsString(RequestDocument::sole()->public_id, $response->getContent());
    }

    public function test_nobody_else_can_open_it_even_with_the_exact_address(): void
    {
        $document = $this->publishedDocument(['can_download' => true]);

        foreach ([$this->otherDoctor, $this->admin, $this->records] as $user) {
            $this->assertCannotOpen($user, $document);
        }
        $this->assertSame(9, DB::table('audit_logs')->where('action', 'access.refused')->where('entity_type', 'request_document')->where('entity_id', $document->id)->count());

        auth()->logout();
        $this->get("/documents/{$document->public_id}/file")->assertRedirect('/login');
        $this->actingAs($this->doctor)->get("/documents/{$document->id}/file")->assertNotFound(); // database id
    }

    public function test_an_address_stops_working_when_access_ends(): void
    {
        $document = $this->publishedDocument(['can_download' => true]);
        $this->actingAs($this->doctor)->get("/documents/{$document->public_id}/file")->assertOk();

        app(DocumentAccessService::class)->revokeGrant(DocumentAccessGrant::sole(), $this->records, 'No longer needed');
        $this->assertCannotOpen($this->doctor, $document);
    }

    public function test_an_address_stops_working_at_expiry(): void
    {
        $document = $this->publishedDocument(['days' => 1, 'can_download' => true]);

        $this->travelTo('2026-12-17 23:59:58');
        $this->actingAs($this->doctor)->get("/documents/{$document->public_id}/file")->assertOk();
        $this->travelTo('2026-12-18 00:00:00');
        $this->assertCannotOpen($this->doctor, $document);
        $this->get($this->url)->assertInertia(fn ($page) => $page->where('documents.0.can_open', false)->where('documents.0.access.status', 'expired'));
    }

    public function test_unpublishing_stops_access(): void
    {
        $document = $this->publishedDocument();
        $this->post("{$this->url}/documents/{$document->public_id}/unpublish", ['reason' => 'Wrong scan']);

        $this->assertCannotOpen($this->doctor, $document);
        $this->get($this->url)->assertInertia(fn ($page) => $page->where('documents', []));
    }

    public function test_closing_the_request_leaves_the_document_open(): void
    {
        $document = $this->publishedDocument();
        $this->setStatus(S::Closed);

        $this->actingAs($this->doctor)->get("/documents/{$document->public_id}/file")->assertOk();
    }

    public function test_download_works_only_when_allowed(): void
    {
        $viewOnly = $this->publishedDocument(['can_download' => false]);
        $this->actingAs($this->doctor)->get("/documents/{$viewOnly->public_id}/download")->assertNotFound();
        $this->assertDatabaseHas('audit_logs', ['action' => 'access.refused', 'entity_id' => $viewOnly->id, 'user_id' => $this->doctor->id]);

        $allowed = $this->publishedDocument(['can_download' => true]);
        $response = $this->actingAs($this->doctor)->get("/documents/{$allowed->public_id}/download")->assertOk();
        $this->assertStringStartsWith('attachment', $response->headers->get('Content-Disposition'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'document.downloaded', 'entity_id' => $allowed->id, 'user_id' => $this->doctor->id]);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'document.downloaded')->count());
    }

    public function test_the_doctor_gets_the_newest_version_and_no_older_one(): void
    {
        $document = $this->publishedDocument();
        $this->replace($document);

        $this->actingAs($this->doctor)->get("/documents/{$document->public_id}/file")->assertHeader('Content-Type', 'image/png');
        $this->get("{$this->url}/documents/{$document->public_id}/versions/1/file")->assertNotFound();
        $page = $this->get($this->url)->getContent();
        foreach (['Page 2 was missing', 'rescan.png', 'Patient name.pdf'] as $internal) {
            $this->assertStringNotContainsString($internal, $page);
        }
    }

    public function test_medical_records_previews_any_version_and_it_is_audited(): void
    {
        $this->upload();
        $document = RequestDocument::sole();
        $this->replace($document);
        $url = "{$this->url}/documents/{$document->public_id}/versions";

        $this->get("{$url}/1/file")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get("{$url}/2/file")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get("{$url}/3/file")->assertNotFound();
        $this->assertSame(2, DB::table('audit_logs')->where('action', 'document.previewed')->where('user_id', $this->records->id)->count());

        foreach ([$this->admin, $this->doctor, $this->otherDoctor] as $user) {
            $this->actingAs($user)->get("{$url}/1/file")->assertNotFound();
        }
    }

    public function test_administrators_see_document_status_but_no_file_details(): void
    {
        $this->publishedDocument();

        $response = $this->actingAs($this->admin)->get($this->url)->assertInertia(fn ($page) => $page
            ->where('documents.0.is_published', true)->where('documents.0.versions', [])->where('documents.0.can_open', false)->where('publishing', null));
        $this->assertStringNotContainsString('Patient name.pdf', $response->getContent());
    }

    public function test_storage_locations_never_reach_the_browser(): void
    {
        $document = $this->publishedDocument();
        $path = basename($document->currentVersion->storage_path);

        foreach ([[$this->records, $this->url], [$this->doctor, $this->url], [$this->doctor, "/documents/{$document->public_id}"]] as [$user, $url]) {
            $content = $this->actingAs($user)->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString($path, $content);
            $this->assertStringNotContainsString('medical_documents', $content);
        }
    }

    public function test_a_share_recipient_opens_the_file_but_not_the_request(): void
    {
        $document = $this->publishedDocument(['can_download' => true]);
        $share = app(DocumentAccessService::class)->shareDocument(new ShareDocumentData($document, $this->doctor, $this->otherDoctor, 3, false));

        $this->actingAs($this->otherDoctor)->get("/documents/{$document->public_id}/file")->assertOk();
        $this->get("/documents/{$document->public_id}/download")->assertNotFound();
        $this->get($this->url)->assertNotFound();
        $this->get("/documents/{$document->public_id}")->assertInertia(fn ($page) => $page->where('document.request_url', null));
        $this->assertSame(['version' => 1, 'share_id' => $share->id], json_decode(DB::table('audit_logs')->where('action', 'document.viewed')->sole()->metadata, true));
    }
}
