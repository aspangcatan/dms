<?php

namespace App\Http\Controllers\Documents;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReceivedShareResource;
use App\Models\DocumentShare;
use App\Services\DocumentSharingService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SharedWithMeController extends Controller
{
    public function __invoke(Request $request, DocumentSharingService $sharing): Response
    {
        $this->authorize(Permission::DocumentsAccess->value);

        return Inertia::render('Documents/SharedWithMe', [
            'shares' => $sharing->sharedWith($request->user())->through(fn (DocumentShare $share) => (new ReceivedShareResource($share))->resolve()),
        ]);
    }
}
