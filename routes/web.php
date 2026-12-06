<?php

use App\Http\Controllers\Master\AcademicPeriodController;
use App\Http\Controllers\Master\SubjectController;
use App\Http\Controllers\Setup\SetupWizardController;
use App\Http\Controllers\System\ServerPanelController;
use Illuminate\Support\Facades\Route;

Route::get('/setup', [SetupWizardController::class, 'index'])->name('setup.index');
Route::post('/setup', [SetupWizardController::class, 'store'])->name('setup.store');

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::middleware(['role:admin,staf_tu'])->prefix('master')->name('master.')->group(function () {
        Route::get('academic-periods', [AcademicPeriodController::class, 'index'])->name('academic-periods.index');
        Route::post('academic-periods', [AcademicPeriodController::class, 'store'])->name('academic-periods.store');
        Route::put('academic-periods/{academic_period}', [AcademicPeriodController::class, 'update'])->name('academic-periods.update');
        Route::post('academic-periods/{academic_period}/activate', [AcademicPeriodController::class, 'activate'])->name('academic-periods.activate');
        Route::delete('academic-periods/{academic_period}', [AcademicPeriodController::class, 'destroy'])->name('academic-periods.destroy');

        Route::get('subjects', [SubjectController::class, 'index'])->name('subjects.index');
        Route::post('subjects', [SubjectController::class, 'store'])->name('subjects.store');
        Route::put('subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
        Route::delete('subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');
    });

    Route::middleware(['role:admin'])->prefix('system')->name('system.')->group(function () {
        Route::get('server', [ServerPanelController::class, 'index'])->name('server.index');
        Route::post('server/start', [ServerPanelController::class, 'start'])->name('server.start');
        Route::post('server/stop', [ServerPanelController::class, 'stop'])->name('server.stop');
        Route::patch('server/port', [ServerPanelController::class, 'updatePort'])->name('server.port');
    });
});

require __DIR__.'/settings.php';
