<?php

namespace Tests\Feature;

use App\Enums\ActivityType;
use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\DocumentRequest;
use App\Models\RequestActivity;
use App\Models\RequestDocument;
use App\Models\RequestDocumentVersion;
use App\Services\AuditService;
use App\Services\RequestActivityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AppendOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_logs_activities_and_versions_cannot_be_changed_or_deleted(): void
    {
        app(AuditService::class)->record(AuditAction::LoggedIn, null);
        app(RequestActivityService::class)->recordSystem(DocumentRequest::factory()->create()->id, ActivityType::SystemEvent, null, 'Created.');
        RequestDocument::factory()->create();

        foreach ([
            [AuditLog::class, ['ip_address' => 'x']],
            [RequestActivity::class, ['message' => 'x']],
            [RequestDocumentVersion::class, ['storage_path' => 'x']],
        ] as [$model, $change]) {
            $this->assertRefused(fn () => $model::first()->update($change));
            $this->assertRefused(fn () => $model::first()->delete());
            $this->assertRefused(fn () => $model::query()->update($change));
            $this->assertRefused(fn () => $model::query()->delete());
            $this->assertRefused(fn () => $model::truncate());
            $this->assertSame(1, $model::count());
        }
    }

    private function assertRefused(callable $write): void
    {
        try {
            $write();
        } catch (LogicException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());

            return;
        }

        $this->fail('The write was not refused.');
    }
}
