<?php

namespace App\Http\Controllers\Requests;

use App\Enums\ActivityType;
use App\Enums\Permission;
use App\Enums\Setting;
use App\Http\Controllers\Controller;
use App\Http\Requests\Requests\AttachmentRules;
use App\Http\Requests\Requests\CorrectPatientRequest;
use App\Http\Requests\Requests\ListRequestsRequest;
use App\Http\Requests\Requests\SubmitRequestRequest;
use App\Http\Resources\RequestActivityResource;
use App\Http\Resources\RequestAttachmentResource;
use App\Http\Resources\RequestDetailResource;
use App\Http\Resources\RequestListResource;
use App\Models\DocumentRequest;
use App\Services\DocumentCategoryService;
use App\Services\DocumentRequestService;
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

    public function create(): Response
    {
        $this->authorize(Permission::RequestsCreate->value);

        return Inertia::render('Requests/Create', [
            'categories' => $this->categories->options(activeOnly: true),
            'upload' => $this->uploadLimits(),
        ]);
    }

    public function store(SubmitRequestRequest $request): RedirectResponse
    {
        $created = $this->requests->submit($request->toDto());

        return redirect()->route('requests.show', $created->reference_number)->with('success', "Request {$created->reference_number} submitted.");
    }

    public function show(Request $request, DocumentRequest $documentRequest, RequestWorkflowService $workflow): Response
    {
        $this->authorize('view', $documentRequest);
        $user = $request->user();
        $converses = $user->can('converse', $documentRequest);
        $documentRequest = $this->requests->details($documentRequest, $converses);

        return Inertia::render('Requests/Show', [
            'request' => new RequestDetailResource($documentRequest),
            'timeline' => RequestActivityResource::collection($documentRequest->activities->where('activity_type', ActivityType::StatusChange)->values()),
            'conversation' => $converses ? RequestActivityResource::collection($documentRequest->activities) : null,
            'attachments' => $converses ? RequestAttachmentResource::collection($documentRequest->attachments) : [],
            'actions' => array_map(fn ($action) => [
                'value' => $action->value,
                'label' => $action->label(),
                'reason_label' => $action->reasonLabel(),
                'needs_reason' => $action->needsReason(),
            ], $workflow->availableActions($user, $documentRequest)),
            'can' => [
                'message' => $converses && $documentRequest->status->isOpen(),
                'correct_patient' => $user->can('correctPatient', $documentRequest) && $this->requests->canCorrectPatient($documentRequest),
            ],
            'upload' => $this->uploadLimits(),
        ]);
    }

    public function updatePatient(CorrectPatientRequest $request, DocumentRequest $documentRequest): RedirectResponse
    {
        $this->requests->correctPatient($documentRequest, $request->toDto(), $request->user());

        return back()->with('success', 'Patient details saved.');
    }

    private function uploadLimits(): array
    {
        return ['max_files' => AttachmentRules::MAX_FILES, 'max_mb' => $this->settings->get(Setting::MaxUploadMb)];
    }
}
