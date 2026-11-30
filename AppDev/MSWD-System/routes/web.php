<?php
// -shaine: Maps authentication and staff workflows to their HTTP controllers.

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BeneficiaryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FamilyHeadController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\PayoutReleaseController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// -shaine: Keeps all operational pages and records behind staff authentication.
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/beneficiaries', [BeneficiaryController::class, 'index'])->name('beneficiaries.index');
    Route::get('/beneficiaries/create', [BeneficiaryController::class, 'create'])->name('beneficiaries.create');
    Route::post('/beneficiaries', [BeneficiaryController::class, 'store'])->name('beneficiaries.store');
    Route::get('/beneficiaries/{beneficiary}/edit', [BeneficiaryController::class, 'edit'])->name('beneficiaries.edit');
    Route::put('/beneficiaries/{beneficiary}', [BeneficiaryController::class, 'update'])->name('beneficiaries.update');
    Route::delete('/beneficiaries/{beneficiary}', [BeneficiaryController::class, 'destroy'])->name('beneficiaries.destroy');
    Route::post('/beneficiaries/import', [BeneficiaryController::class, 'import'])->name('beneficiaries.import');
    Route::get('/beneficiaries/export', [BeneficiaryController::class, 'export'])->name('beneficiaries.export');
    // EN: Keep beneficiary details and ID documents behind authentication; TL: Nasa ilalim ng authentication ang detalye at ID; Bisaya: Kinahanglan naka-login aron ma-access ang detalye ug ID. -shaine
    Route::get('/beneficiaries/{beneficiary}', [BeneficiaryController::class, 'show'])->name('beneficiaries.show');
    Route::get('/beneficiaries/{beneficiary}/document', [BeneficiaryController::class, 'document'])->name('beneficiaries.document');
    // EN: Status updates use PATCH to change only the verification state; TL: PATCH ang gamit para status lang ang baguhin; Bisaya: PATCH ang gamiton aron verification status ra ang mausab. -shaine
    Route::patch('/beneficiaries/{beneficiary}/verification', [BeneficiaryController::class, 'updateVerification'])
        ->name('beneficiaries.update-verification');

    Route::get('/family-heads', [FamilyHeadController::class, 'index'])->name('family-heads.index');
    Route::get('/family-heads/export', [FamilyHeadController::class, 'export'])->name('family-heads.export');
    Route::get('/family-heads/{beneficiary}', [FamilyHeadController::class, 'show'])->name('family-heads.show');
    Route::get('/family-heads/{beneficiary}/edit', [FamilyHeadController::class, 'edit'])->name('family-heads.edit');
    Route::delete('/family-heads/{beneficiary}', [FamilyHeadController::class, 'destroy'])->name('family-heads.destroy');

    Route::get('/verification', [VerificationController::class, 'index'])->name('verification.index');
    Route::post('/verification/review', [VerificationController::class, 'review'])->name('verification.review');
    Route::get('/verification/reviews/{log}', [VerificationController::class, 'showReview'])->name('verification.logs.show');
    Route::get('/verification/reviews/{log}/capture', [VerificationController::class, 'capturePhoto'])->name('verification.logs.capture');
    Route::get('/verification/reviews/{log}/id-image', [VerificationController::class, 'idImage'])->name('verification.logs.id-image');

    Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
    Route::get('/programs/create', [ProgramController::class, 'create'])->name('programs.create');
    Route::post('/programs', [ProgramController::class, 'store'])->name('programs.store');
    Route::get('/programs/{program}/edit', [ProgramController::class, 'edit'])->name('programs.edit');
    Route::put('/programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
    Route::delete('/programs/{program}', [ProgramController::class, 'destroy'])->name('programs.destroy');

    Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
    Route::get('/payouts/export', [PayoutController::class, 'export'])->name('payouts.export');

    Route::get('/payouts/{payout}/releases', [PayoutReleaseController::class, 'index'])->name('payout-releases.index');
    Route::post('/payouts/{payout}/releases', [PayoutReleaseController::class, 'store'])->name('payout-releases.store');
    Route::patch('/payout-releases/{release}/status', [PayoutReleaseController::class, 'updateStatus'])->name('payout-releases.update-status');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/audit-logs', [AuditController::class, 'index'])->name('audit-logs.index');
    Route::delete('/audit-logs/{log}', [AuditController::class, 'destroy'])->name('audit-logs.destroy');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');

    // View verified beneficiaries and manage program assignments
    Route::get('/programs/{program}/beneficiaries', [ProgramController::class, 'manageBeneficiaries'])->name('programs.beneficiaries');

    // Save selected beneficiaries to the program
    Route::post('/programs/{program}/beneficiaries', [ProgramController::class, 'assignBeneficiaries'])->name('programs.beneficiaries.assign');
});
