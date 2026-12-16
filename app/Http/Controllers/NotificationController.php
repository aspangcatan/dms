<?php

namespace App\Http\Controllers;

use App\Services\NotificationInboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** Only ever the signed-in person's own notifications. */
    public function markAllRead(Request $request, NotificationInboxService $inbox): RedirectResponse
    {
        $inbox->markAllRead($request->user());

        return back();
    }
}
