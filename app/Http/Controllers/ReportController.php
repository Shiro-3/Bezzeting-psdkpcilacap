<?php

namespace App\Http\Controllers;

use App\Services\ReportingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportingService $reportingService)
    {
    }

    public function index(Request $request): View
    {
        $selectedType = $request->input('type', 'bezetting');
        if (! isset(ReportingService::REPORTS[$selectedType])) {
            $selectedType = 'bezetting';
        }

        $previewDataset = $this->reportingService->buildReportDataset($selectedType);

        return view('reports.index', [
            'reports' => ReportingService::REPORTS,
            'selectedType' => $selectedType,
            'previewDataset' => $previewDataset,
        ]);
    }

    public function excel(string $type): StreamedResponse
    {
        return $this->reportingService->exportExcel($type);
    }

    public function pdf(string $type): Response
    {
        return $this->reportingService->exportPdf($type);
    }
}
