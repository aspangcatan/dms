<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\RequestDocument;
use App\Models\User;
use App\Services\DocumentAccessService;
use Illuminate\Auth\Access\Response;

/**
 * view, download and share are for doctors; the rest is for staff. Refusals to
 * see a file look like a missing page, so nobody can learn which documents
 * exist by trying ids.
 */
class RequestDocumentPolicy
{
    public function __construct(private readonly DocumentAccessService $access)
    {
    }

    public function view(User $user, RequestDocument $document): Response
    {
        return $this->respond($this->access->canViewDocument($user, $document));
    }

    public function download(User $user, RequestDocument $document): Response
    {
        return $this->respond($this->access->canDownloadDocument($user, $document));
    }

    public function share(User $user, RequestDocument $document): Response
    {
        return $this->respond($this->access->canShareDocument($user, $document));
    }

    public function preview(User $user, RequestDocument $document): Response
    {
        return $this->respond($this->staffWith($user, Permission::DocumentsManage));
    }

    public function extendAccess(User $user, RequestDocument $document): bool
    {
        return $this->staffWith($user, Permission::AccessExtend);
    }

    public function revokeAccess(User $user, RequestDocument $document): bool
    {
        return $this->staffWith($user, Permission::AccessRevoke);
    }

    /** Also for lifting the block again. */
    public function restrict(User $user, RequestDocument $document): bool
    {
        return $this->staffWith($user, Permission::DocumentsRestrict);
    }

    private function staffWith(User $user, Permission $permission): bool
    {
        return $user->can(Permission::RequestsViewAll->value) && $user->can($permission->value);
    }

    private function respond(bool $allowed): Response
    {
        return $allowed ? Response::allow() : Response::denyAsNotFound();
    }
}
