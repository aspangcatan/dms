<?php

namespace App\Services;

use App\DataTransferObjects\Access\DocumentAccess;
use App\DataTransferObjects\Access\GrantAccessData;
use App\DataTransferObjects\Documents\DocumentDetailsData;
use App\DataTransferObjects\Documents\PublishDocumentData;
use App\DataTransferObjects\Documents\ReplaceDocumentData;
use App\DataTransferObjects\Documents\UploadDocumentData;
use App\Enums\ActivityType;
use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Exceptions\BusinessRuleException;
use App\Models\DocumentRequest;
use App\Models\RequestDocument;
use App\Models\RequestDocumentVersion;
use App\Models\User;
use App\Repositories\Contracts\DocumentRequestRepository;
use App\Repositories\Contracts\RequestDocumentRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Uploading, replacing, publishing and serving scans. Who may open a document
 * is never decided here: that is DocumentAccessService.
 *
 * Every change locks the request row first and the document row second.
 */
class RequestDocumentService
{
    public function __construct(
        private readonly DocumentRequestRepository $requests,
        private readonly RequestDocumentRepository $documents,
        private readonly DocumentAccessService $access,
        private readonly RequestWorkflowService $workflow,
        private readonly PermissionService $permissions,
        private readonly PrivateFileService $files,
        private readonly RequestActivityService $activities,
        private readonly RequestNotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    /** @return Collection<int, RequestDocument> doctors get only what is published right now */
    public function forRequest(DocumentRequest $request, User $user): Collection
    {
        $isStaff = $this->permissions->has($user, Permission::RequestsViewAll);
        $documents = $this->documents->forRequest($request, publishedOnly: ! $isStaff);

        return $isStaff ? $this->documents->loadAccessHistory($documents) : $documents;
    }

    /** Saved as a draft: nobody outside Medical Records can open it until it is published. */
    public function upload(UploadDocumentData $data): RequestDocument
    {
        $this->requireManager($data->uploader);

        return $this->files->transaction(function ($store) use ($data) {
            $request = $this->requests->lock($data->request->id);

            if (! $request->status->acceptsUploads()) {
                throw new BusinessRuleException("Documents cannot be uploaded while the request is {$request->status->label()}.");
            }

            $document = $this->documents->create($request, $data->details->toAttributes());
            $version = $this->saveVersion($document, $data->uploader, $store($data->file, $this->folder($document)));
            $this->audit->record(AuditAction::DocumentUploaded, $data->uploader, $document, $this->versionDetails($version));
            $this->activity($document, ActivityType::DocumentUpload, $data->uploader, 'A document was uploaded for checking.');

            return $document;
        });
    }

    /** Adds a version. Anyone with access gets the new file from their next view on. */
    public function replace(ReplaceDocumentData $data): void
    {
        $this->requireManager($data->uploader);

        $this->files->transaction(function ($store) use ($data) {
            [$request, $document] = $this->lockBoth($data->document);

            if (! $request->status->acceptsReplacements()) {
                throw new BusinessRuleException("Files cannot be replaced while the request is {$request->status->label()}.");
            }

            $version = $this->saveVersion($document, $data->uploader, $store($data->file, $this->folder($document)) + ['replacement_reason' => $data->reason]);
            $this->audit->record(AuditAction::DocumentReplaced, $data->uploader, $document, $this->versionDetails($version));
            $this->activity($document, ActivityType::DocumentUpload, $data->uploader, $document->is_published
                ? "A new version of \"{$document->title}\" was uploaded."
                : 'A document was replaced before publishing.');
        });
    }

    public function updateDetails(RequestDocument $document, DocumentDetailsData $details, User $actor): void
    {
        $this->requireManager($actor);

        DB::transaction(function () use ($document, $details, $actor) {
            [$request, $document] = $this->lockBoth($document);

            if ($document->published_at !== null || ! $request->status->acceptsUploads()) {
                throw new BusinessRuleException('These details can no longer be changed.');
            }

            $document->fill($details->toAttributes());

            if ($fields = array_keys($document->getDirty())) {
                $this->documents->update($document, []);
                $this->audit->record(AuditAction::DocumentDetailsUpdated, $actor, $document, ['fields' => $fields]);
            }
        });
    }

    /** Publishes, gives the requesting doctor access and moves the request on, all or nothing. */
    public function publish(PublishDocumentData $data): void
    {
        $this->requireManager($data->publisher);

        $request = DB::transaction(function () use ($data) {
            [$request, $document] = $this->lockBoth($data->document);
            $republishing = $document->published_at !== null;

            if ($document->is_published) {
                throw new BusinessRuleException('This document is already published.');
            }

            if ($document->restricted_at !== null) {
                throw new BusinessRuleException('This document is blocked. Lift the block before publishing it.');
            }

            if (! ($republishing ? $request->status->acceptsReplacements() : $request->status->acceptsUploads())) {
                throw new BusinessRuleException("Documents cannot be published while the request is {$request->status->label()}.");
            }

            $this->documents->update($document, ['is_published' => true, 'published_by' => $data->publisher->id, 'published_at' => now()]);
            $this->audit->record(AuditAction::DocumentPublished, $data->publisher, $document, ['request_id' => $request->id]);
            $this->activity($document, ActivityType::DocumentPublished, $data->publisher, "\"{$document->title}\" was published.");

            // Access that is still running simply works again, with its original end date.
            if (! $this->access->hasCurrentGrant($document)) {
                $this->access->grantOriginalAccess(new GrantAccessData(
                    $document,
                    $data->publisher,
                    $data->days ?? throw new BusinessRuleException('Choose how many days the doctor can open this document.'),
                    $data->canDownload,
                    $data->canShare,
                ));
            }

            $this->workflow->documentPublished($request, $data->publisher);

            return $request;
        });

        $this->notifications->documentPublished($request);
    }

    /** Blocks the doctor and everyone it was shared with. published_at stays: it records that the document once went out. */
    public function unpublish(RequestDocument $document, User $actor, string $reason): void
    {
        $this->requireManager($actor);

        DB::transaction(function () use ($document, $actor, $reason) {
            [$request, $document] = $this->lockBoth($document);

            if (! $document->is_published) {
                throw new BusinessRuleException('This document is not published.');
            }

            $this->documents->update($document, ['is_published' => false]);
            $this->audit->record(AuditAction::DocumentUnpublished, $actor, $document, ['request_id' => $request->id]);
            $this->activity($document, ActivityType::SystemEvent, $actor, "\"{$document->title}\" was taken down by Medical Records.", ['reason' => $reason]);
        });
    }

    /** New access to a document that is already out, after the earlier access ended. */
    public function giveAccess(GrantAccessData $data): void
    {
        $this->access->grantOriginalAccess($data);
        $this->notifications->documentPublished($data->document->request);
    }

    /**
     * Blocks every doctor until the block is lifted, whatever access they have.
     * Grants and shares are left alone. The reason is for staff only.
     */
    public function restrict(RequestDocument $document, User $actor, string $reason): void
    {
        $this->requirePermission($actor, Permission::DocumentsRestrict);

        DB::transaction(function () use ($document, $actor, $reason) {
            [$request, $document] = $this->lockBoth($document);

            if ($document->restricted_at !== null) {
                throw new BusinessRuleException('This document is already blocked.');
            }

            if ($document->published_at === null) {
                throw new BusinessRuleException('This document was never published, so nobody can open it.');
            }

            $this->documents->update($document, ['restricted_by' => $actor->id, 'restricted_at' => now(), 'restriction_reason' => $reason]);
            $this->audit->record(AuditAction::DocumentRestricted, $actor, $document, ['request_id' => $request->id]);
            $this->activity($document, ActivityType::SystemEvent, $actor, "\"{$document->title}\" was blocked.", ['staff_reason' => $reason]);
        });
    }

    public function unrestrict(RequestDocument $document, User $actor): void
    {
        $this->requirePermission($actor, Permission::DocumentsRestrict);

        DB::transaction(function () use ($document, $actor) {
            [$request, $document] = $this->lockBoth($document);

            if ($document->restricted_at === null) {
                throw new BusinessRuleException('This document is not blocked.');
            }

            $this->documents->update($document, ['restricted_by' => null, 'restricted_at' => null, 'restriction_reason' => null]);
            $this->audit->record(AuditAction::DocumentUnrestricted, $actor, $document, ['request_id' => $request->id]);
            $this->activity($document, ActivityType::SystemEvent, $actor, "The block on \"{$document->title}\" was lifted.");
        });
    }

    /** The current file, for a doctor. The caller has already been through DocumentAccessService. */
    public function open(RequestDocument $document, User $user, DocumentAccess $access, bool $download): StreamedResponse
    {
        $version = $document->currentVersion;
        $extension = pathinfo($version->storage_path, PATHINFO_EXTENSION);
        // Not the scanned file's own name, which can contain anything.
        $title = trim(preg_replace('/[^\pL\pN ._-]+/u', ' ', $document->title), ' .');
        $name = ($title ?: 'document') . ".{$extension}";

        $response = $this->files->display($version->storage_disk, $version->storage_path, $name, $version->mime_type, $download);
        $this->audit->record($download ? AuditAction::DocumentDownloaded : AuditAction::DocumentViewed, $user, $document, array_filter([
            'version' => $version->version,
            'grant_id' => $access->grant?->id,
            'share_id' => $access->share?->id,
        ]));

        return $response;
    }

    /** Any version, for Medical Records to check its scans. */
    public function preview(RequestDocument $document, RequestDocumentVersion $version, User $user): StreamedResponse
    {
        $response = $this->files->display($version->storage_disk, $version->storage_path, $version->original_filename, $version->mime_type);
        $this->audit->record(AuditAction::DocumentPreviewed, $user, $document, ['version' => $version->version]);

        return $response;
    }

    private function requireManager(User $user): void
    {
        $this->requirePermission($user, Permission::DocumentsManage);
    }

    private function requirePermission(User $user, Permission $permission): void
    {
        if (! $this->permissions->has($user, $permission)) {
            throw new BusinessRuleException('You are not allowed to do this.');
        }
    }

    /** @return array{DocumentRequest, RequestDocument} */
    private function lockBoth(RequestDocument $document): array
    {
        return [$this->requests->lock($document->document_request_id), $this->documents->lock($document->id)];
    }

    private function folder(RequestDocument $document): string
    {
        return "requests/{$document->document_request_id}/documents/{$document->id}";
    }

    private function saveVersion(RequestDocument $document, User $uploader, array $file): RequestDocumentVersion
    {
        return $this->documents->addVersion($document, $file + ['uploaded_by' => $uploader->id, 'uploaded_at' => now()]);
    }

    private function versionDetails(RequestDocumentVersion $version): array
    {
        return ['version' => $version->version, 'mime_type' => $version->mime_type, 'file_size' => $version->file_size, 'sha256' => $version->sha256];
    }

    private function activity(RequestDocument $document, ActivityType $type, User $actor, string $message, array $metadata = []): void
    {
        $this->activities->recordSystem($document->document_request_id, $type, $actor, $message, ['document' => $document->public_id] + $metadata);
    }
}
