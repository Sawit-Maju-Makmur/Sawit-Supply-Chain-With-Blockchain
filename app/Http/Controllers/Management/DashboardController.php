<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Services\Management\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    /**
     * Tampilkan halaman Dashboard Management (PBI 16).
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['period', 'type']);
        $metrics = $this->dashboardService->getMetrics($filters);

        return view('dashboards.management', $metrics);
    }
}
