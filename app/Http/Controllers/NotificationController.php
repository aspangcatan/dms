<?php

namespace App\Http\Controllers;

use App\Services\NotificationInboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request, NotificationInboxService $inbox): Response
    {
        return Inertia::render('Notifications/Index', ['inbox' => $inbox->all($request->user())]);
    }

    /** Only ever the signed-in person's own notifications. */
    public function markAllRead(Request $request, NotificationInboxService $inbox): RedirectResponse
    {
        $inbox->markAllRead($request->user());

        return back();
    }
}
