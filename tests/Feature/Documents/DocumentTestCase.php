<?php

namespace Tests\Feature\Documents;

use App\Enums\RequestStatus as S;
use App\Models\DocumentCategory;
use App\Models\DocumentRequest;
use App\Models\RequestDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\TestFiles;
use Tests\TestCase;

abstract class DocumentTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $doctor;

    protected User $otherDoctor;

    protected User $records;

    protected User $admin;

    protected DocumentCategory $category;

    protected DocumentRequest $request;

    protected string $url;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-16 09:00:00');
        Storage::fake('medical_documents');
        [$this->doctor, $this->otherDoctor] = User::factory()->doctor()->count(2)->create();
        $this->records = User::factory()->medicalRecords()->create();
        $this->admin = User::factory()->admin()->create();
        $this->category = DocumentCategory::factory()->create(['access_days' => 5]);
        $this->request = DocumentRequest::factory()->create([
            'requested_by' => $this->doctor->id, 'status' => S::Processing, 'document_category_id' => $this->category->id,
        ]);
        $this->url = "/requests/{$this->request->reference_number}";
    }

    protected function upload(?UploadedFile $file = null, array $changes = [], ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->records)->post("{$this->url}/documents", $changes + [
            'title' => 'Discharge summary', 'description' => 'Two pages', 'document_category_id' => $this->category->id,
            'file' => $file ?? TestFiles::pdf('Patient name.pdf'),
        ]);
    }

    protected function publish(RequestDocument $document, array $changes = [], ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->records)->post("{$this->url}/documents/{$document->public_id}/publish", $changes + [
            'days' => 7, 'can_download' => false, 'can_share' => true,
        ]);
    }

    protected function replace(RequestDocument $document, ?UploadedFile $file = null, array $changes = [], ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->records)->post("{$this->url}/documents/{$document->public_id}/versions", $changes + [
            'file' => $file ?? TestFiles::png('rescan.png'), 'reason' => 'Page 2 was missing.',
        ]);
    }

    /** Uploaded and published through the real pages. */
    protected function publishedDocument(array $changes = []): RequestDocument
    {
        $this->upload()->assertSessionHasNoErrors();
        $document = RequestDocument::latest('id')->first();
        $this->publish($document, $changes)->assertSessionHasNoErrors()->assertSessionHas('success');

        return $document->fresh();
    }

    protected function setStatus(S $status): void
    {
        $this->request->refresh()->forceFill(['status' => $status])->save();
    }
}
