<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\GenerateReportRequest;
use App\Models\ReportLog;
use App\Services\Management\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    /**
     * Tampilkan halaman pusat Laporan Audit dan riwayat laporan.
     */
    public function index(Request $request): View
    {
        $logs = ReportLog::with('user')
            ->latest()
            ->paginate(10);

        return view('management.reports-mine.index', compact('logs'));
    }

    /**
     * Generate dan unduh laporan audit (PDF / Excel).
     */
    public function generate(GenerateReportRequest $request)
    {
        $validated = $request->validated();
        $reportType = $validated['report_type'];
        $format = $validated['format'];

        $reportData = $this->reportService->buildReportData($reportType, $validated);

        if ($format === 'pdf') {
            return $this->reportService->exportPdf($reportData, $request->user());
        }

        return $this->reportService->exportExcel($reportData, $request->user());
    }
}
