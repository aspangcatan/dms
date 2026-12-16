<?php

namespace App\Http\Controllers\Requests;

use App\Enums\ActivityType;
use App\Enums\Permission;
use App\Enums\Setting;
use App\Http\Controllers\Controller;
use App\Http\Requests\Requests\AttachmentRules;
use App\Http\Requests\Requests\ListRequestsRequest;
use App\Http\Requests\Requests\SubmitRequestRequest;
use App\Http\Resources\RequestActivityResource;
use App\Http\Resources\RequestDetailResource;
use App\Http\Resources\RequestDocumentResource;
use App\Http\Resources\RequestListResource;
use App\Models\DocumentRequest;
use App\Services\DocumentCategoryService;
use App\Services\DocumentRequestService;
use App\Services\RequestDocumentService;
use App\Services\RequestWorkflowService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentRequestController extends Controller
{
    public function __construct(
        private readonly DocumentRequestService $requests,
        private readonly DocumentCategoryService $categories,
        private readonly SettingsService $settings,
    ) {
    }

    public function index(ListRequestsRequest $request): Response
    {
        $user = $request->user();
        $filters = $request->toDto($this->requests->defaultQueue($user));

        return Inertia::render('Requests/Index', [
            'requests' => $this->requests->list($user, $filters)->through(fn (DocumentRequest $row) => (new RequestListResource($row))->resolve()),
            'queues' => $this->requests->queues($user),
            'filters' => $filters->toArray(),
            'categories' => $this->categories->options(activeOnly: false),
        ]);
    }

    public function store(SubmitRequestRequest $request): RedirectResponse
    {
        $created = $this->requests->submit($request->toDto());

        return redirect()->route('requests.show', $created->reference_number)->with('success', "Request {$created->reference_number} submitted.");
    }

    public function show(Request $request, DocumentRequest $documentRequest, RequestWorkflowService $workflow, RequestDocumentService $documents): Response
    {
        $this->authorize('view', $documentRequest);
        $user = $request->user();
        $converses = $user->can('converse', $documentRequest);
        $documentRequest = $this->requests->details($documentRequest, $converses);

        return Inertia::render('Requests/Show', [
            'request' => new RequestDetailResource($documentRequest),
            'timeline' => RequestActivityResource::collection($documentRequest->activities->where('activity_type', ActivityType::StatusChange)->values()),
            'conversation' => $converses ? RequestActivityResource::collection($documentRequest->activities) : null,
            'documents' => RequestDocumentResource::collection($documents->forRequest($documentRequest, $user)),
            'publishing' => $user->can('manageDocuments', $documentRequest) ? $this->publishingOptions() : null,
            'durations' => $user->can(Permission::RequestsViewAll->value) ? $this->settings->durationOptions() : null,
            'actions' => array_map(fn ($action) => [
                'value' => $action->value,
                'label' => $action->label(),
                'reason_label' => $action->reasonLabel(),
                'needs_reason' => $action->needsReason(),
            ], $workflow->availableActions($user, $documentRequest)),
            'can' => [
                'message' => $converses && $documentRequest->status->isOpen(),
                'upload_document' => $user->can('manageDocuments', $documentRequest) && $documentRequest->status->acceptsUploads(),
                'replace_document' => $user->can('manageDocuments', $documentRequest) && $documentRequest->status->acceptsReplacements(),
            ],
            'upload' => $this->uploadLimits(),
        ]);
    }

    private function publishingOptions(): array
    {
        return [
            'categories' => $this->categories->options(activeOnly: false),
            'can_download' => $this->settings->get(Setting::DefaultCanDownload),
            'can_share' => $this->settings->get(Setting::DefaultCanShare),
        ];
    }

    private function uploadLimits(): array
    {
        return ['max_files' => AttachmentRules::MAX_FILES, 'max_mb' => $this->settings->get(Setting::MaxUploadMb)];
    }
}
