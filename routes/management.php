<?php

use App\Http\Controllers\Management\AuditReportController;
use App\Http\Controllers\Management\AuditReportSelectorController;
use App\Http\Controllers\Management\ReportController;
use App\Http\Controllers\Management\SupplierController;
use App\Http\Controllers\Officer\AssessmentCriteriaVersionController;
use App\Http\Controllers\Officer\AssessmentCriterionController;
use App\Http\Controllers\Officer\AssessmentReviewController;
use App\Http\Controllers\Officer\DocumentReviewController;
use App\Http\Controllers\Officer\TraceabilityController;
use App\Http\Middleware\EnsureUserHasRole;
use App\Models\AssessmentCriterion;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('management')->name('management.')->group(function () {

    // Hanya Management: export dan ubah status (AC4, AC6, AC7)
    Route::middleware(EnsureUserHasRole::class.':management')->group(function () {
        Route::get('suppliers/export', [SupplierController::class, 'export'])->name('suppliers.export');
        Route::patch('suppliers/{supplier}/status', [SupplierController::class, 'updateStatus'])->name('suppliers.status');

        // Halaman pemilih dua versi Laporan Audit (PBI 17)
        Route::get('laporan-audit', [AuditReportSelectorController::class, 'index'])->name('reports.selector');

        // PBI 17 Versi Saya (rename pengenal route agar tidak bentrok dengan versi tim)
        Route::get('reports-mine', [ReportController::class, 'index'])->name('reports-mine.index');
        Route::post('reports-mine/generate', [ReportController::class, 'generate'])->name('reports-mine.generate');
    });

    // Management dan Sustainability Officer (SO hanya melihat)
    Route::middleware(EnsureUserHasRole::class.':management,sustainability_officer')->group(function () {
        Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');

        Route::get('reports', [AuditReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}/preview', [AuditReportController::class, 'preview'])->name('reports.preview');
        Route::get('reports/{report}/pdf', [AuditReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('reports/{report}/print', [AuditReportController::class, 'print'])->name('reports.print');
        Route::get('reports/{report}/excel', [AuditReportController::class, 'excel'])->name('reports.excel');
    });
});

Route::middleware(['auth', 'verified', EnsureUserHasRole::class.':sustainability_officer'])
    ->prefix('officer')
    ->name('officer.')
    ->group(function () {
        Route::get('assessment-criteria/versions', [AssessmentCriteriaVersionController::class, 'index'])
            ->name('criteria.versions.index');
        Route::post('assessment-criteria/versions', [AssessmentCriteriaVersionController::class, 'store'])
            ->name('criteria.versions.store');
        Route::get('assessment-criteria', [AssessmentCriterionController::class, 'index'])
            ->name('criteria.index');
        Route::put('assessment-criteria/{category}', [AssessmentCriterionController::class, 'updateCategory'])
            ->whereIn('category', array_keys(AssessmentCriterion::CATEGORIES))
            ->name('criteria.update');
        Route::get('self-assessments', [AssessmentReviewController::class, 'index'])
            ->name('self-assessments.index');
        Route::get('self-assessments/{assessment}', [AssessmentReviewController::class, 'show'])
            ->name('self-assessments.show');
        Route::get('documents', [DocumentReviewController::class, 'index'])
            ->name('documents.index');
        Route::get('documents/{document}/file', [DocumentReviewController::class, 'download'])
            ->name('documents.download');
        Route::patch('documents/{document}/review', [DocumentReviewController::class, 'review'])
            ->name('documents.review');
        Route::get('traceability', [TraceabilityController::class, 'index'])
            ->name('traceability.index');
        Route::get('traceability/{pengirimanTbs}', [TraceabilityController::class, 'show'])
            ->name('traceability.show');
        Route::patch('traceability/{pengirimanTbs}/status', [TraceabilityController::class, 'updateStatus'])
            ->name('traceability.status');
    });
