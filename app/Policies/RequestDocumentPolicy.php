<?php

namespace App\Policies;

use App\Models\RequestDocument;
use App\Models\User;
use App\Services\DocumentAccessService;
use Illuminate\Auth\Access\Response;

/**
 * Doctor access only. Refusals look like a missing page, so nobody can learn
 * which documents exist by trying ids.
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

    private function respond(bool $allowed): Response
    {
        return $allowed ? Response::allow() : Response::denyAsNotFound();
    }
}
