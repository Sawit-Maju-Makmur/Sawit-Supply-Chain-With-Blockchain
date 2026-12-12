<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function supplier(Request $request): View
    {
        return view('dashboards.pemasok', (new DashboardService())->supplierSummary($request->user()));
    }

    public function officer(Request $request, \App\Services\SustainabilityDashboardService $service): View
    {
        return (new \App\Http\Controllers\Officer\SustainabilityDashboardController($service))->index($request);
    }

    public function management(): View
    {
        return view('dashboards.management', (new DashboardService())->systemSummary());
    }

    public function exporter(): View
    {
        return view('dashboards.eksportir', (new DashboardService())->systemSummary());
    }
}
