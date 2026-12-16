<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SaveAccessSettingsRequest;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AccessSettingsController extends Controller
{
    public function __construct(private readonly SettingsService $settings)
    {
    }

    public function edit(): Response
    {
        $this->authorize(Permission::SettingsManage->value);

        return Inertia::render('Admin/AccessSettings', ['settings' => $this->settings->accessSettings()->toSettings()]);
    }

    public function update(SaveAccessSettingsRequest $request): RedirectResponse
    {
        $this->settings->saveAccessSettings($request->toDto(), $request->user());

        return back()->with('success', 'Access settings saved.');
    }
}
