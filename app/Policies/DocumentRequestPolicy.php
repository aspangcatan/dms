<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\RequestAction;
use App\Models\DocumentRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Who may do what. Whether the current status allows it is decided by the services. */
class DocumentRequestPolicy
{
    /** Refusals look like a missing page, so reference numbers cannot be probed. */
    public function view(User $user, DocumentRequest $request): Response
    {
        return $this->canView($user, $request) ? Response::allow() : Response::denyAsNotFound();
    }

    /** Read and write the thread, and open its files. Administrators cannot. */
    public function converse(User $user, DocumentRequest $request): Response
    {
        $allowed = $this->isOwner($user, $request)
            ? $user->can(Permission::RequestsViewOwn->value)
            : $user->can(Permission::RequestsViewAll->value) && $user->can(Permission::RequestsProcess->value);

        return $allowed ? Response::allow() : Response::denyAsNotFound();
    }

    /** Upload, replace, publish and unpublish. */
    public function manageDocuments(User $user, DocumentRequest $request): bool
    {
        return $user->can(Permission::RequestsViewAll->value) && $user->can(Permission::DocumentsManage->value);
    }

    public function act(User $user, DocumentRequest $request, RequestAction $action): bool
    {
        return $this->canView($user, $request)
            && $user->can($action->permission()->value)
            && ($action !== RequestAction::Cancel || $this->isOwner($user, $request));
    }

    private function canView(User $user, DocumentRequest $request): bool
    {
        return $user->can(Permission::RequestsViewAll->value)
            || ($this->isOwner($user, $request) && $user->can(Permission::RequestsViewOwn->value));
    }

    private function isOwner(User $user, DocumentRequest $request): bool
    {
        return (int) $request->requested_by === $user->id;
    }
}
