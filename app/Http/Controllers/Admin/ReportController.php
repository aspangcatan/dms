<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ViewReportRequest;
use App\Services\DocumentCategoryService;
use App\Services\ReportService;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __invoke(ViewReportRequest $request, ReportService $reports, DocumentCategoryService $categories): Response
    {
        $filters = $request->toDto();

        return Inertia::render('Admin/Reports', [
            'report' => $reports->build($filters),
            'waiting' => $reports->waitingNow(),
            'filters' => $filters->toArray(),
            'categories' => $categories->options(activeOnly: false),
        ]);
    }
}
