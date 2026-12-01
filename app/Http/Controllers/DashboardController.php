<?php

namespace App\Http\Controllers;

use App\Services\BezettingCalculationService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly BezettingCalculationService $bezettingService)
    {
    }

    public function index(): View
    {
        $summary = $this->bezettingService->getDashboardSummary();
        $unmapped = $this->bezettingService->getUnmappedSummary();

        return view('dashboard.index', [
            'summary' => $summary,
            'unmapped' => $unmapped,
        ]);
    }
}
