<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Enums\AuditAction;
use App\Models\DocumentRequest;
use App\Models\RequestActivity;
use App\Models\User;
use App\Repositories\Contracts\RequestActivityRepository;
use Closure;
use Illuminate\Http\UploadedFile;

class RequestActivityService
{
    public function __construct(
        private readonly RequestActivityRepository $activities,
        private readonly AuditService $audit,
    ) {
    }

    /** An entry written by the system about something that happened. $actor null = automatic. */
    public function recordSystem(int $requestId, ActivityType $type, ?User $actor, string $message, array $metadata = []): void
    {
        $this->activities->create([
            'document_request_id' => $requestId,
            'user_id' => $actor?->id,
            'activity_type' => $type,
            'message' => $message,
            'metadata' => $metadata ?: null,
        ]);
    }

    /** Something a person wrote. */
    public function recordMessage(DocumentRequest $request, User $sender, string $message): RequestActivity
    {
        return $this->activities->create([
            'document_request_id' => $request->id,
            'user_id' => $sender->id,
            'activity_type' => ActivityType::Message,
            'message' => $message,
        ]);
    }

    /**
     * @param RequestActivity|null $message null = attached to the request form itself
     * @param list<UploadedFile> $files
     * @param Closure(UploadedFile, string): array $store from PrivateFileService::transaction()
     */
    public function attach(DocumentRequest $request, ?RequestActivity $message, User $uploader, array $files, Closure $store): void
    {
        foreach ($files as $file) {
            $attachment = $this->activities->createAttachment($store($file, "requests/{$request->id}/attachments") + [
                'document_request_id' => $request->id,
                'request_activity_id' => $message?->id,
                'uploaded_by' => $uploader->id,
            ]);
            $this->audit->record(AuditAction::AttachmentUploaded, $uploader, $attachment, [
                'request_id' => $request->id,
                'mime_type' => $attachment->mime_type,
                'file_size' => $attachment->file_size,
            ]);
        }
    }
}
