<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AuditReportSelectorController extends Controller
{
    /**
     * Halaman pemilih dua versi Laporan Audit (PBI 17): Versi Tim dan Versi Saya.
     */
    public function index(): View
    {
        return view('management.reports-selector.index');
    }
}
