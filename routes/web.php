<?php

use App\Http\Controllers\Setup\SetupWizardController;
use App\Http\Controllers\System\ServerPanelController;
use Illuminate\Support\Facades\Route;

Route::get('/setup', [SetupWizardController::class, 'index'])->name('setup.index');
Route::post('/setup', [SetupWizardController::class, 'store'])->name('setup.store');

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::middleware(['role:admin'])->prefix('system')->name('system.')->group(function () {
        Route::get('server', [ServerPanelController::class, 'index'])->name('server.index');
        Route::post('server/start', [ServerPanelController::class, 'start'])->name('server.start');
        Route::post('server/stop', [ServerPanelController::class, 'stop'])->name('server.stop');
        Route::patch('server/port', [ServerPanelController::class, 'updatePort'])->name('server.port');
    });
});

require __DIR__.'/settings.php';
