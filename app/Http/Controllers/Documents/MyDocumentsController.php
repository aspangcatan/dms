<?php

namespace App\Http\Controllers\Documents;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Resources\EndedAccessResource;
use App\Models\DocumentAccessGrant;
use App\Services\DoctorDocumentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** A doctor's own list: what can be opened now, and what no longer can. */
class MyDocumentsController extends Controller
{
    public function __invoke(Request $request, DoctorDocumentService $documents): Response
    {
        $this->authorize(Permission::DocumentsAccess->value);
        $user = $request->user();

        return Inertia::render('Documents/Index', [
            'documents' => $documents->ready($user),
            'ended' => $documents->ended($user)->through(fn (DocumentAccessGrant $grant) => (new EndedAccessResource($grant))->resolve()),
        ]);
    }
}
