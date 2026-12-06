<?php

use App\Http\Controllers\Archive\DocumentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master\AcademicPeriodController;
use App\Http\Controllers\Master\InstitutionController;
use App\Http\Controllers\Master\MasterExcelController;
use App\Http\Controllers\Master\SchoolClassController;
use App\Http\Controllers\Master\StudentController;
use App\Http\Controllers\Master\SubjectController;
use App\Http\Controllers\Master\TeacherController;
use App\Http\Controllers\Setup\SetupWizardController;
use App\Http\Controllers\System\AuditLogController;
use App\Http\Controllers\System\BackupController;
use App\Http\Controllers\System\ServerPanelController;
use App\Http\Controllers\System\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/setup', [SetupWizardController::class, 'index'])->name('setup.index');
Route::post('/setup', [SetupWizardController::class, 'store'])->name('setup.store');
Route::get('/institution/logo', [InstitutionController::class, 'logo'])->name('institution.logo');

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::middleware(['role:super_admin,operator,head_of_administration'])->prefix('master')->name('master.')->group(function () {
        Route::get('institution', [InstitutionController::class, 'edit'])->name('institution.edit');
        Route::post('institution', [InstitutionController::class, 'update'])->name('institution.update');

        Route::get('academic-periods', [AcademicPeriodController::class, 'index'])->name('academic-periods.index');
        Route::post('academic-periods', [AcademicPeriodController::class, 'store'])->name('academic-periods.store');
        Route::put('academic-periods/{academic_period}', [AcademicPeriodController::class, 'update'])->name('academic-periods.update');
        Route::post('academic-periods/{academic_period}/activate', [AcademicPeriodController::class, 'activate'])->name('academic-periods.activate');
        Route::delete('academic-periods/{academic_period}', [AcademicPeriodController::class, 'destroy'])->name('academic-periods.destroy');

        Route::get('subjects', [SubjectController::class, 'index'])->name('subjects.index');
        Route::post('subjects', [SubjectController::class, 'store'])->name('subjects.store');
        Route::post('subjects/seed-defaults', [SubjectController::class, 'seedDefaults'])->name('subjects.seed-defaults');
        Route::put('subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
        Route::delete('subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

        Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::post('teachers/generate-accounts', [TeacherController::class, 'generateAllAccounts'])->name('teachers.generate-all-accounts');
        Route::get('teachers/{teacher}', [TeacherController::class, 'show'])->name('teachers.show');
        Route::put('teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
        Route::post('teachers/{teacher}/generate-account', [TeacherController::class, 'generateAccount'])->name('teachers.generate-account');
        Route::post('teachers/{teacher}/reset-password', [TeacherController::class, 'resetPassword'])->name('teachers.reset-password');
        Route::post('teachers/{teacher}/assignments', [TeacherController::class, 'storeAssignment'])->name('teachers.assignments.store');
        Route::delete('teachers/{teacher}/assignments/{assignment}', [TeacherController::class, 'destroyAssignment'])->name('teachers.assignments.destroy');

        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::post('students', [StudentController::class, 'store'])->name('students.store');
        Route::post('students/generate-accounts', [StudentController::class, 'generateAllAccounts'])->name('students.generate-all-accounts');
        Route::post('students/generate-nism', [StudentController::class, 'generateAllNism'])->name('students.generate-all-nism');
        Route::post('students/bulk-graduate', [StudentController::class, 'bulkGraduate'])->name('students.bulk-graduate');
        Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');
        Route::put('students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::post('students/{student}/generate-nism', [StudentController::class, 'generateNism'])->name('students.generate-nism');
        Route::post('students/{student}/generate-account', [StudentController::class, 'generateAccount'])->name('students.generate-account');
        Route::post('students/{student}/reset-password', [StudentController::class, 'resetPassword'])->name('students.reset-password');
        Route::post('students/{student}/guardians', [StudentController::class, 'storeGuardian'])->name('students.guardians.store');
        Route::delete('students/{student}/guardians/{guardian}', [StudentController::class, 'destroyGuardian'])->name('students.guardians.destroy');

        Route::get('classes', [SchoolClassController::class, 'index'])->name('classes.index');
        Route::post('classes', [SchoolClassController::class, 'store'])->name('classes.store');
        Route::put('classes/{school_class}', [SchoolClassController::class, 'update'])->name('classes.update');
        Route::delete('classes/{school_class}', [SchoolClassController::class, 'destroy'])->name('classes.destroy');
        Route::get('classes/{school_class}/enrollments', [SchoolClassController::class, 'enrollments'])->name('classes.enrollments');
        Route::post('classes/{school_class}/enrollments', [SchoolClassController::class, 'storeEnrollments'])->name('classes.enrollments.store');
        Route::delete('classes/{school_class}/enrollments/{enrollment}', [SchoolClassController::class, 'destroyEnrollment'])->name('classes.enrollments.destroy');

        Route::get('excel/{type}/template', [MasterExcelController::class, 'template'])->name('excel.template');
        Route::get('excel/{type}/export', [MasterExcelController::class, 'export'])->name('excel.export');
        Route::post('excel/{type}/preview', [MasterExcelController::class, 'preview'])->name('excel.preview');
        Route::post('excel/{type}/commit', [MasterExcelController::class, 'commit'])->name('excel.commit');
    });

    Route::middleware(['role:super_admin,operator'])->prefix('system')->name('system.')->group(function () {
        Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::post('users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');

        Route::get('server', [ServerPanelController::class, 'index'])->name('server.index');
        Route::post('server/start', [ServerPanelController::class, 'start'])->name('server.start');
        Route::post('server/stop', [ServerPanelController::class, 'stop'])->name('server.stop');
        Route::patch('server/port', [ServerPanelController::class, 'updatePort'])->name('server.port');

        Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
        Route::post('backups/export-native', [BackupController::class, 'exportNative'])->name('backups.export-native');
        Route::post('backups/restore', [BackupController::class, 'restore'])->name('backups.restore');
        Route::post('backups/import-native', [BackupController::class, 'importNative'])->name('backups.import-native');
        Route::get('backups/{filename}/download', [BackupController::class, 'download'])->name('backups.download');
        Route::delete('backups/{filename}', [BackupController::class, 'destroy'])->name('backups.destroy');
    });

    Route::middleware(['role:super_admin,headmaster,operator'])->prefix('system')->name('system.')->group(function () {
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    Route::prefix('archive')->name('archive.')->group(function () {
        Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    });
});

require __DIR__.'/settings.php';
