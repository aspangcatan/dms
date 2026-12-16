<?php

namespace App\Services;

use App\DataTransferObjects\Requests\PostMessageData;
use App\Enums\AuditAction;
use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\RequestAttachment;
use App\Models\User;
use App\Repositories\Contracts\DocumentRequestRepository;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The private thread between the requesting doctor and Medical Records. */
class RequestConversationService
{
    public function __construct(
        private readonly DocumentRequestRepository $requests,
        private readonly RequestActivityService $activities,
        private readonly RequestWorkflowService $workflow,
        private readonly RequestNotificationService $notifications,
        private readonly PrivateFileService $files,
        private readonly AuditService $audit,
    ) {
    }

    public function post(PostMessageData $data): void
    {
        $request = $this->files->transaction(function ($store) use ($data) {
            $request = $this->requests->lock($data->request->id);

            if (! Gate::forUser($data->sender)->allows('converse', $request)) {
                throw new BusinessRuleException('You are not allowed to do this.');
            }

            if (! $request->status->isOpen()) {
                throw new BusinessRuleException("This conversation is closed because the request is {$request->status->label()}.");
            }

            $message = $this->activities->recordMessage($request, $data->sender, $data->message ?? '');
            $this->activities->attach($request, $message, $data->sender, $data->attachments, $store);

            if ($request->status === RequestStatus::ForClarification && $request->requested_by === $data->sender->id) {
                $this->workflow->clarificationAnswered($request, $data->sender);
            }

            return $request;
        });

        $this->notifications->messagePosted($request, $data->sender);
    }

    public function openAttachment(RequestAttachment $attachment, User $user): StreamedResponse
    {
        $response = $this->files->display($attachment->storage_disk, $attachment->storage_path, $attachment->original_filename, $attachment->mime_type);
        $this->audit->record(AuditAction::AttachmentViewed, $user, $attachment, ['request_id' => $attachment->document_request_id]);

        return $response;
    }
}
