<?php

use App\Http\Controllers\Master\AcademicPeriodController;
use App\Http\Controllers\Master\StudentController;
use App\Http\Controllers\Master\SubjectController;
use App\Http\Controllers\Master\TeacherController;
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

        Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::put('teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
        Route::post('teachers/generate-accounts', [TeacherController::class, 'generateAllAccounts'])->name('teachers.generate-all-accounts');
        Route::post('teachers/{teacher}/generate-account', [TeacherController::class, 'generateAccount'])->name('teachers.generate-account');
        Route::post('teachers/{teacher}/reset-password', [TeacherController::class, 'resetPassword'])->name('teachers.reset-password');

        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::post('students', [StudentController::class, 'store'])->name('students.store');
        Route::put('students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::post('students/generate-accounts', [StudentController::class, 'generateAllAccounts'])->name('students.generate-all-accounts');
        Route::post('students/{student}/generate-account', [StudentController::class, 'generateAccount'])->name('students.generate-account');
        Route::post('students/{student}/reset-password', [StudentController::class, 'resetPassword'])->name('students.reset-password');
    });

    Route::middleware(['role:admin'])->prefix('system')->name('system.')->group(function () {
        Route::get('server', [ServerPanelController::class, 'index'])->name('server.index');
        Route::post('server/start', [ServerPanelController::class, 'start'])->name('server.start');
        Route::post('server/stop', [ServerPanelController::class, 'stop'])->name('server.stop');
        Route::patch('server/port', [ServerPanelController::class, 'updatePort'])->name('server.port');
    });
});

require __DIR__.'/settings.php';
