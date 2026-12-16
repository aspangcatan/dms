<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\Setting;
use App\Http\Controllers\Controller;
use App\Http\Requests\Categories\SaveDocumentCategoryRequest;
use App\Http\Resources\DocumentCategoryResource;
use App\Models\DocumentCategory;
use App\Services\DocumentCategoryService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentCategoryController extends Controller
{
    public function __construct(private readonly DocumentCategoryService $categories)
    {
    }

    public function index(SettingsService $settings): Response
    {
        $this->authorize(Permission::CategoriesManage->value);

        return Inertia::render('Admin/DocumentCategories', [
            'categories' => DocumentCategoryResource::collection($this->categories->list()),
            'maxDays' => $settings->get(Setting::MaxAccessDays),
        ]);
    }

    public function store(SaveDocumentCategoryRequest $request): RedirectResponse
    {
        $category = $this->categories->create($request->toDto(), $request->user());

        return back()->with('success', "Category \"{$category->name}\" added.");
    }

    public function update(SaveDocumentCategoryRequest $request, DocumentCategory $documentCategory): RedirectResponse
    {
        $this->categories->update($documentCategory, $request->toDto(), $request->user());

        return back()->with('success', "Category \"{$documentCategory->name}\" saved.");
    }

    public function destroy(Request $request, DocumentCategory $documentCategory): RedirectResponse
    {
        $this->authorize(Permission::CategoriesManage->value);
        $this->categories->delete($documentCategory, $request->user());

        return back()->with('success', "Category \"{$documentCategory->name}\" deleted.");
    }
}
