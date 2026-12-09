<?php

use App\Http\Controllers\LahanController;
use App\Http\Controllers\LandAreaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SelfAssessmentController;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return view('landing');
})->name('home');

Route::resource('assessments', SelfAssessmentController::class)
    ->only(['index', 'create', 'store', 'show', 'destroy']);

Route::get('/dashboard', function () {
    $user = auth()->user();
    $role = EnsureUserHasRole::roleOf($user);

    return match (true) {
        $user->hasRole('sustainability_officer') || $role === 'sustainability_officer' => redirect()->route('officer.dashboard'),
        $user->hasRole('management') || $role === 'management'                         => redirect()->route('management.dashboard'),
        $user->hasRole('eksportir_importir') || $role === 'eksportir_importir'         => redirect()->route('eksportir.dashboard'),
        $user->hasRole('pemasok') || $role === 'pemasok'                               => redirect()->route('pemasok.dashboard'),
        default                                                                        => abort(403, 'Akun belum memiliki role.'),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/pemasok/dashboard', [\App\Http\Controllers\DashboardController::class, 'supplier'])
        ->middleware('role:pemasok')->name('pemasok.dashboard');

    Route::get('/officer/dashboard', [\App\Http\Controllers\DashboardController::class, 'officer'])
        ->middleware('role:sustainability_officer')->name('officer.dashboard');

    Route::get('/management/dashboard', [\App\Http\Controllers\Management\DashboardController::class, 'index'])
        ->middleware('role:management')->name('management.dashboard');

    Route::get('/eksportir/dashboard', [\App\Http\Controllers\DashboardController::class, 'exporter'])
        ->middleware('role:eksportir_importir')->name('eksportir.dashboard');
});

Route::middleware(['auth', 'role:pemasok'])->group(function () {
    Route::get('/pemasok/profil-usaha', [\App\Http\Controllers\Supplier\SupplierProfileController::class, 'edit'])->name('pemasok.profile.edit');
    Route::put('/pemasok/profil-usaha', [\App\Http\Controllers\Supplier\SupplierProfileController::class, 'update'])->name('pemasok.profile.update');
    Route::get('/pemasok/documents', [\App\Http\Controllers\Supplier\SupplierDocumentController::class, 'index'])->name('pemasok.documents.index');
    Route::post('/pemasok/documents/{lahan}', [\App\Http\Controllers\Supplier\SupplierDocumentController::class, 'store'])->name('pemasok.documents.store');
    Route::get('/pemasok/documents/{document}/file', [\App\Http\Controllers\Supplier\SupplierDocumentController::class, 'download'])->name('pemasok.documents.download');
    Route::get('/pemasok/self-assessment', [SelfAssessmentController::class, 'index'])->name('assessments.index');
    Route::get('/pemasok/self-assessment/create', [SelfAssessmentController::class, 'create'])->name('assessments.create');
    Route::post('/pemasok/self-assessment', [SelfAssessmentController::class, 'store'])->name('assessments.store');
    Route::get('/pemasok/self-assessment/{assessment}', [SelfAssessmentController::class, 'show'])->name('assessments.show');
    Route::delete('/pemasok/self-assessment/{assessment}', [SelfAssessmentController::class, 'destroy'])->name('assessments.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::resource('land-areas', LandAreaController::class)->only(['create', 'store']);
Route::resource('land_areas', LandAreaController::class)->only(['create', 'store']);
Route::resource('lahan', LahanController::class);

require __DIR__.'/management.php';
