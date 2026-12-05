<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LahanController;
use App\Http\Controllers\LandAreaController;
use App\Http\Controllers\Management\AuditReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SelfAssessmentController;
use App\Http\Controllers\Supplier\HarvestController;
use App\Http\Controllers\Supplier\SupplierDocumentController;
use App\Http\Controllers\Supplier\SupplierProfileController;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $user = auth()->user();
    $role = EnsureUserHasRole::roleOf($user);

    return match (true) {
        $user->hasRole('sustainability_officer') || $role === 'sustainability_officer' => redirect()->route('officer.dashboard'),
        $user->hasRole('management') || $role === 'management' => redirect()->route('management.dashboard'),
        $user->hasRole('eksportir_importir') || $role === 'eksportir_importir' => redirect()->route('eksportir.dashboard'),
        $user->hasRole('pemasok') || $role === 'pemasok' => redirect()->route('pemasok.dashboard'),
        default => abort(403, 'Akun belum memiliki role.'),
    };
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit.legacy');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', EnsureUserHasRole::class.':pemasok'])->group(function () {
    Route::get('/pemasok/dashboard', [DashboardController::class, 'supplier'])->name('pemasok.dashboard');
    Route::get('/pemasok/profil-usaha', [SupplierProfileController::class, 'edit'])->name('pemasok.profile.edit');
    Route::put('/pemasok/profil-usaha', [SupplierProfileController::class, 'update'])->name('pemasok.profile.update');
    Route::resource('lahan', LahanController::class);
    Route::get('/pemasok/documents', [SupplierDocumentController::class, 'index'])->name('pemasok.documents.index');
    Route::post('/pemasok/documents/{lahan}', [SupplierDocumentController::class, 'store'])->name('pemasok.documents.store');
    Route::get('/pemasok/documents/{document}/file', [SupplierDocumentController::class, 'download'])->name('pemasok.documents.download');
    Route::get('/pemasok/self-assessment', [SelfAssessmentController::class, 'index'])->name('assessments.index');
    Route::get('/pemasok/self-assessment/create', [SelfAssessmentController::class, 'create'])->name('assessments.create');
    Route::post('/pemasok/self-assessment', [SelfAssessmentController::class, 'store'])->name('assessments.store');
    Route::get('/pemasok/self-assessment/{assessment}', [SelfAssessmentController::class, 'show'])->name('assessments.show');
    Route::delete('/pemasok/self-assessment/{assessment}', [SelfAssessmentController::class, 'destroy'])->name('assessments.destroy');

    // ── Hasil Panen & QR Code Blockchain ────────────────────────────────────
    Route::get('/pemasok/panen', [HarvestController::class, 'index'])->name('pemasok.harvests.index');
    Route::get('/pemasok/panen/baru', [HarvestController::class, 'create'])->name('pemasok.harvests.create');
    Route::post('/pemasok/panen', [HarvestController::class, 'store'])->name('pemasok.harvests.store');
    Route::get('/pemasok/panen/{harvest}', [HarvestController::class, 'show'])->name('pemasok.harvests.show');
});

Route::get('/officer/dashboard', [DashboardController::class, 'officer'])
    ->middleware(['auth', EnsureUserHasRole::class.':sustainability_officer'])
    ->name('officer.dashboard');
Route::get('/management/dashboard', [DashboardController::class, 'management'])
    ->middleware(['auth', EnsureUserHasRole::class.':management'])
    ->name('management.dashboard');
Route::get('/eksportir/dashboard', [DashboardController::class, 'exporter'])
    ->middleware(['auth', EnsureUserHasRole::class.':eksportir_importir'])
    ->name('eksportir.dashboard');

// ── Verifikasi QR Code (publik, tanpa login) ─────────────────────────────────
Route::get('/verifikasi-panen/{token}', [HarvestController::class, 'verify'])->name('harvest.verify');
Route::patch('/verifikasi-panen/{token}/mulai-pengiriman', [HarvestController::class, 'startShipment'])
    ->middleware(['auth', EnsureUserHasRole::class.':pemasok,sustainability_officer'])
    ->name('harvest.dispatch');

Route::resource('land-areas', LandAreaController::class)->only(['create', 'store']);

require __DIR__.'/auth.php';

// === START PBI 17: Laporan Audit ===
Route::prefix('management')->name('management.reports.')->group(function () {
    Route::get('/reports', [AuditReportController::class, 'index'])->name('index');
    Route::get('/reports/{report}/preview', [AuditReportController::class, 'preview'])->name('preview');
    Route::get('/reports/{report}/pdf', [AuditReportController::class, 'pdf'])->name('pdf');
    Route::get('/reports/{report}/print', [AuditReportController::class, 'print'])->name('print');
    Route::get('/reports/{report}/excel', [AuditReportController::class, 'excel'])->name('excel');
});
// === END PBI 17 ===

require __DIR__.'/management.php';
