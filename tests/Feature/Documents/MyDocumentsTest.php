<?php

namespace Tests\Feature\Documents;

use App\Models\DocumentAccessGrant;
use App\Services\DocumentAccessService;

class MyDocumentsTest extends DocumentTestCase
{
    private function assertLists(array $open, array $endedStatuses): void
    {
        $this->actingAs($this->doctor)->get('/documents')->assertInertia(fn ($page) => $page
            ->component('Documents/Index')
            ->where('documents', fn ($rows) => collect($rows)->pluck('id')->all() === $open)
            ->where('ended.data', fn ($rows) => collect($rows)->pluck('status')->all() === $endedStatuses));
    }

    public function test_a_document_moves_between_the_lists_as_access_changes(): void
    {
        $document = $this->publishedDocument();
        $this->assertLists([$document->public_id], []);

        $document->forceFill(['restricted_at' => now()])->save();
        $this->assertLists([], ['unavailable']);
        $document->forceFill(['restricted_at' => null])->save();

        app(DocumentAccessService::class)->revokeGrant(DocumentAccessGrant::sole(), $this->records, 'Wrong scan');
        $this->assertLists([], ['revoked']);

        $this->actingAs($this->records)->post("{$this->url}/documents/{$document->public_id}/access", ['days' => 1, 'can_download' => false, 'can_share' => false]);
        $this->assertLists([$document->public_id], ['revoked']);

        $this->travelTo('2026-12-18 00:00:00'); // before the scheduler runs
        $this->assertLists([], ['expired', 'revoked']);
    }

    public function test_ended_access_has_no_way_to_the_file(): void
    {
        $document = $this->publishedDocument();
        $this->travelTo('2026-12-24 00:00:00');

        $this->assertStringNotContainsString($document->public_id, $this->actingAs($this->doctor)->get('/documents')->getContent());
    }

    public function test_doctors_see_only_their_own_and_staff_have_no_such_page(): void
    {
        $this->publishedDocument();

        $this->actingAs($this->otherDoctor)->get('/documents')->assertInertia(fn ($page) => $page->where('documents', [])->where('ended.data', []));
        $this->actingAs($this->records)->get('/documents')->assertForbidden();
        $this->actingAs($this->admin)->get('/documents')->assertForbidden();
    }
}
