<?php

namespace Tests\Feature\Documents;

use App\Models\DocumentAccessGrant;

class AccessMonitorTest extends DocumentTestCase
{
    private function assertShown(string $query, array $statuses, array $counts): void
    {
        $this->actingAs($this->records)->get("/access?{$query}")->assertInertia(fn ($page) => $page
            ->component('Documents/Access')
            ->where('access.data', fn ($rows) => collect($rows)->pluck('status')->all() === $statuses)
            ->where('tabs', fn ($tabs) => collect($tabs)->pluck('count')->all() === $counts));
    }

    public function test_access_moves_through_the_tabs(): void
    {
        $document = $this->publishedDocument(); // ends 2026-12-23 23:59:59
        $this->assertShown('', ['active'], [1, 0, 0]);
        $this->assertShown('show=ending', [], [1, 0, 0]);

        $document->forceFill(['restricted_at' => now()])->save();
        $this->assertShown('show=open', ['blocked'], [1, 0, 0]);
        $document->forceFill(['restricted_at' => null])->save();

        $this->travelTo('2026-12-21 10:00:00');
        $this->assertShown('show=ending', ['active'], [1, 1, 0]);
        $this->get('/')->assertInertia(fn ($page) => $page->has('ending', 1)->where('ending.0.doctor', $this->doctor->name));
        $this->actingAs($this->doctor)->get('/')->assertInertia(fn ($page) => $page->where('ending', null)->where('figures', null)->where('documents.0.ends_soon', true));

        $this->travelTo('2026-12-24 00:00:00'); // before the scheduler runs
        $this->assertShown('show=ended', ['expired'], [0, 0, 1]);
        $this->get('/')->assertInertia(fn ($page) => $page->where('ending', []));
    }

    public function test_search_finds_documents_references_and_doctors(): void
    {
        $this->publishedDocument();

        foreach (['discharge', $this->request->reference_number, $this->doctor->username] as $search) {
            $this->assertShown('search=' . urlencode($search), ['active'], [1, 0, 0]);
        }
        foreach (['nothing like this', '%'] as $search) {
            $this->assertShown('search=' . urlencode($search), [], [1, 0, 0]);
        }
    }

    public function test_only_staff_see_it_and_it_shows_no_file_details(): void
    {
        $document = $this->publishedDocument();

        $this->actingAs($this->doctor)->get('/access')->assertForbidden();
        $content = $this->actingAs($this->admin)->get('/access')->assertOk()->getContent();
        $this->assertStringNotContainsString('Patient name.pdf', $content);
        $this->assertStringNotContainsString($document->public_id, $content);
        $this->assertSame(1, DocumentAccessGrant::count());
    }
}
