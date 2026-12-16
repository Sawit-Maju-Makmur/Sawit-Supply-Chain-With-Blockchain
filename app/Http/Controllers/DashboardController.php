<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Officer\SustainabilityDashboardController;
use App\Services\DashboardService;
use App\Services\SustainabilityDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function supplier(Request $request): View
    {
        return view('dashboards.pemasok', (new DashboardService)->supplierSummary($request->user()));
    }

    public function officer(Request $request, SustainabilityDashboardService $service): View
    {
        return (new SustainabilityDashboardController($service))->index($request);
    }

    public function management(): View
    {
        return view('dashboards.management', (new DashboardService)->systemSummary());
    }

    public function exporter(Request $request): View
    {
        return view('dashboards.eksportir', (new DashboardService)->exporterSummary($request->user()));
    }
}
