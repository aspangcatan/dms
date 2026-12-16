<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\DocumentShare;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Anyone who has nothing to do with a share gets "not found". */
class DocumentSharePolicy
{
    /** The doctor who shared it, or staff who may revoke access. */
    public function revoke(User $user, DocumentShare $share): Response
    {
        $isOwner = $share->owner_user_id === $user->id && $user->can(Permission::DocumentsAccess->value);
        $isStaff = $user->can(Permission::RequestsViewAll->value) && $user->can(Permission::AccessRevoke->value);

        return $isOwner || $isStaff ? Response::allow() : Response::denyAsNotFound();
    }

    /** The recipient, also after the share ended: that may be the problem. */
    public function report(User $user, DocumentShare $share): Response
    {
        return $share->recipient_user_id === $user->id && $user->can(Permission::DocumentsAccess->value) ? Response::allow() : Response::denyAsNotFound();
    }
}
