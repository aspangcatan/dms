<?php

namespace Tests\Feature\Requests;

use App\Enums\RequestStatus;
use App\Models\DocumentRequest;
use App\Models\RequestAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\TestFiles;
use Tests\TestCase;

class RequestAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('medical_documents');
        $this->doctor = User::factory()->doctor()->create();
        $request = DocumentRequest::factory()->create(['requested_by' => $this->doctor->id, 'status' => RequestStatus::Received]);
        $this->url = "/requests/{$request->reference_number}/messages";
    }

    public function test_attachments_are_stored_privately_under_random_names(): void
    {
        $this->actingAs($this->doctor)->post($this->url, ['attachments' => [TestFiles::pdf('Consent form.pdf'), TestFiles::png()]])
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
            $response = $this->post($this->url, ['attachments' => [$file]]);
            $response->assertSessionHasErrors('attachments.0');
        }

        $this->assertDatabaseCount('request_activities', 0);
        $this->assertSame([], Storage::disk('medical_documents')->allFiles());
    }

    public function test_stored_files_are_removed_when_saving_fails(): void
    {
        RequestAttachment::creating(fn () => throw new \RuntimeException('database failure'));

        try {
            $this->actingAs($this->doctor)->post($this->url, ['message' => 'Hello', 'attachments' => [TestFiles::pdf()]])->assertStatus(500);
        } finally {
            RequestAttachment::flushEventListeners();
            RequestAttachment::clearBootedModels();
        }

        $this->assertDatabaseCount('request_activities', 0);
        $this->assertSame([], Storage::disk('medical_documents')->allFiles());
    }
}
