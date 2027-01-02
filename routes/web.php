<?php

use App\Http\Controllers\Academic\ClassJournalController;
use App\Http\Controllers\Academic\ClassPromotionController;
use App\Http\Controllers\Academic\GradeController;
use App\Http\Controllers\Academic\LessonScheduleController;
use App\Http\Controllers\Academic\ReportCardController;
use App\Http\Controllers\Academic\TeachingAssignmentController;
use App\Http\Controllers\Academic\TeachingJournalController;
use App\Http\Controllers\Administration\IncomingLetterController;
use App\Http\Controllers\Administration\LetterDispositionController;
use App\Http\Controllers\Administration\LetterRequestController;
use App\Http\Controllers\Administration\LetterTemplateController;
use App\Http\Controllers\Administration\OutgoingLetterController;
use App\Http\Controllers\Administration\SchoolAgendaController;
use App\Http\Controllers\Ai\AiAssistantController;
use App\Http\Controllers\Archive\DocumentController;
use App\Http\Controllers\Attendance\AttendanceRecapController;
use App\Http\Controllers\Attendance\AttendanceScanController;
use App\Http\Controllers\Attendance\AttendanceSettingController;
use App\Http\Controllers\Attendance\DailyAttendanceController;
use App\Http\Controllers\Cbt\CbtExamController;
use App\Http\Controllers\Cbt\QuestionBankController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\CashbookController;
use App\Http\Controllers\Finance\StudentBillController;
use App\Http\Controllers\Hr\EmployeeLeaveController;
use App\Http\Controllers\Inventory\InventoryController;
use App\Http\Controllers\Lms\LmsAssignmentController;
use App\Http\Controllers\Lms\LmsMaterialController;
use App\Http\Controllers\Master\AcademicPeriodController;
use App\Http\Controllers\Master\InstitutionController;
use App\Http\Controllers\Master\MasterExcelController;
use App\Http\Controllers\Master\SchoolClassController;
use App\Http\Controllers\Master\StudentController;
use App\Http\Controllers\Master\SubjectController;
use App\Http\Controllers\Master\TeacherController;
use App\Http\Controllers\Setup\SetupWizardController;
use App\Http\Controllers\System\AiSettingsController;
use App\Http\Controllers\System\AppUpdateController;
use App\Http\Controllers\System\AuditLogController;
use App\Http\Controllers\System\BackupController;
use App\Http\Controllers\System\ModuleSettingsController;
use App\Http\Controllers\System\ServerPanelController;
use App\Http\Controllers\System\UserManagementController;
use App\Models\SchoolProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/setup', [SetupWizardController::class, 'index'])->name('setup.index');
Route::post('/setup', [SetupWizardController::class, 'store'])->name('setup.store');
Route::get('/institution/logo', [InstitutionController::class, 'logo'])->name('institution.logo');

Route::get('/', function (Request $request) {
    if ($request->user() !== null && SchoolProfile::current() !== null) {
        return redirect()->route('dashboard');
    }

    return Inertia::render('welcome', [
        'status' => $request->session()->get('status'),
    ]);
})->name('home');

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

    Route::middleware(['role:super_admin,operator,headmaster,head_of_administration'])->group(function () {
        Route::get('system/update-check', AppUpdateController::class)->name('system.update-check');
        Route::post('system/update-download', [AppUpdateController::class, 'download'])->name('system.update-download');
        Route::get('system/update-download/status', [AppUpdateController::class, 'downloadStatus'])->name('system.update-download.status');
        Route::post('system/update-download/open', [AppUpdateController::class, 'openDownloaded'])->name('system.update-download.open');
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
        Route::post('server/tunnel/config', [ServerPanelController::class, 'updateTunnelConfig'])->name('server.tunnel.config');
        Route::post('server/tunnel/start', [ServerPanelController::class, 'startTunnel'])->name('server.tunnel.start');
        Route::post('server/tunnel/stop', [ServerPanelController::class, 'stopTunnel'])->name('server.tunnel.stop');

        Route::middleware(['module:ai'])->group(function () {
            Route::get('ai', [AiSettingsController::class, 'index'])->name('ai.index');
            Route::post('ai', [AiSettingsController::class, 'update'])->name('ai.update');
            Route::post('ai/test', [AiSettingsController::class, 'test'])->name('ai.test');
        });

        Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
        Route::post('backups/export-native', [BackupController::class, 'exportNative'])->name('backups.export-native');
        Route::post('backups/restore', [BackupController::class, 'restore'])->name('backups.restore');
        Route::post('backups/import-native', [BackupController::class, 'importNative'])->name('backups.import-native');
        Route::get('backups/{filename}/download', [BackupController::class, 'download'])->name('backups.download');
        Route::delete('backups/{filename}', [BackupController::class, 'destroy'])->name('backups.destroy');
    });

    Route::middleware(['role:super_admin'])->prefix('system')->name('system.')->group(function () {
        Route::get('modules', [ModuleSettingsController::class, 'index'])->name('modules.index');
        Route::post('modules', [ModuleSettingsController::class, 'update'])->name('modules.update');
    });

    Route::middleware(['role:super_admin,headmaster,operator'])->prefix('system')->name('system.')->group(function () {
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    Route::middleware(['module:archive'])->prefix('archive')->name('archive.')->group(function () {
        Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    });

    Route::middleware(['module:administration'])->prefix('administration')->name('administration.')->group(function () {
        Route::middleware(['role:super_admin,headmaster,operator,head_of_administration,staff'])->group(function () {
            Route::get('incoming-letters', [IncomingLetterController::class, 'index'])->name('incoming-letters.index');
            Route::post('incoming-letters', [IncomingLetterController::class, 'store'])->name('incoming-letters.store');
            Route::post('incoming-letters/{incoming_letter}', [IncomingLetterController::class, 'update'])->name('incoming-letters.update');
            Route::delete('incoming-letters/{incoming_letter}', [IncomingLetterController::class, 'destroy'])->name('incoming-letters.destroy');
            Route::post('incoming-letters/{incoming_letter}/dispositions', [LetterDispositionController::class, 'store'])->name('incoming-letters.dispositions.store');

            Route::get('templates', [LetterTemplateController::class, 'index'])->name('templates.index');
            Route::post('templates/seed-defaults', [LetterTemplateController::class, 'seedDefaults'])->name('templates.seed-defaults');
            Route::post('templates/classifications', [LetterTemplateController::class, 'storeClassification'])->name('templates.classifications.store');
            Route::put('templates/classifications/{classification}', [LetterTemplateController::class, 'updateClassification'])->name('templates.classifications.update');
            Route::delete('templates/classifications/{classification}', [LetterTemplateController::class, 'destroyClassification'])->name('templates.classifications.destroy');
            Route::post('templates/numbering', [LetterTemplateController::class, 'updateNumbering'])->name('templates.numbering.update');
            Route::post('templates/letterhead', [LetterTemplateController::class, 'updateLetterhead'])->name('templates.letterhead.update');
            Route::post('templates', [LetterTemplateController::class, 'storeTemplate'])->name('templates.store');
            Route::put('templates/{template}', [LetterTemplateController::class, 'updateTemplate'])->name('templates.update');
            Route::delete('templates/{template}', [LetterTemplateController::class, 'destroyTemplate'])->name('templates.destroy');

            Route::get('outgoing-letters', [OutgoingLetterController::class, 'index'])->name('outgoing-letters.index');
            Route::post('outgoing-letters', [OutgoingLetterController::class, 'store'])->name('outgoing-letters.store');
            Route::put('outgoing-letters/{outgoing_letter}', [OutgoingLetterController::class, 'update'])->name('outgoing-letters.update');
            Route::post('outgoing-letters/{outgoing_letter}/issue', [OutgoingLetterController::class, 'issue'])->name('outgoing-letters.issue');
            Route::post('outgoing-letters/{outgoing_letter}/archive', [OutgoingLetterController::class, 'archive'])->name('outgoing-letters.archive');
            Route::delete('outgoing-letters/{outgoing_letter}', [OutgoingLetterController::class, 'destroy'])->name('outgoing-letters.destroy');
        });

        Route::get('outgoing-letters/{outgoing_letter}/pdf', [OutgoingLetterController::class, 'pdf'])->name('outgoing-letters.pdf');

        Route::get('letter-requests', [LetterRequestController::class, 'index'])->name('letter-requests.index');
        Route::post('letter-requests', [LetterRequestController::class, 'store'])->name('letter-requests.store');
        Route::post('letter-requests/{letter_request}/approve', [LetterRequestController::class, 'approve'])->name('letter-requests.approve');
        Route::post('letter-requests/{letter_request}/reject', [LetterRequestController::class, 'reject'])->name('letter-requests.reject');

        Route::get('agendas', [SchoolAgendaController::class, 'index'])->name('agendas.index');
        Route::post('agendas', [SchoolAgendaController::class, 'store'])->name('agendas.store');
        Route::put('agendas/{school_agenda}', [SchoolAgendaController::class, 'update'])->name('agendas.update');
        Route::delete('agendas/{school_agenda}', [SchoolAgendaController::class, 'destroy'])->name('agendas.destroy');

        Route::middleware(['role:super_admin,headmaster,operator,head_of_administration,staff,teacher,treasurer'])->group(function () {
            Route::get('incoming-letters/{incoming_letter}/download', [IncomingLetterController::class, 'download'])->name('incoming-letters.download');
            Route::get('incoming-letters/{incoming_letter}/disposition-sheet', [IncomingLetterController::class, 'dispositionSheet'])->name('incoming-letters.disposition-sheet');

            Route::get('dispositions', [LetterDispositionController::class, 'index'])->name('dispositions.index');
            Route::patch('dispositions/{disposition}', [LetterDispositionController::class, 'updateStatus'])->name('dispositions.update');
            Route::delete('dispositions/{disposition}', [LetterDispositionController::class, 'destroy'])->name('dispositions.destroy');
        });
    });

    Route::prefix('academic')->name('academic.')->group(function () {
        Route::middleware(['module:schedule'])->group(function () {
            Route::middleware(['role:super_admin,headmaster,operator,head_of_administration,teacher'])->group(function () {
                Route::get('teaching-assignments', [TeachingAssignmentController::class, 'index'])->name('teaching-assignments.index');
                Route::post('teaching-assignments', [TeachingAssignmentController::class, 'store'])->name('teaching-assignments.store');
                Route::post('teaching-assignments/bulk', [TeachingAssignmentController::class, 'storeBulk'])->name('teaching-assignments.bulk');
                Route::post('teaching-assignments/class-matrix', [TeachingAssignmentController::class, 'storeClassMatrix'])->name('teaching-assignments.class-matrix');
                Route::post('teaching-assignments/copy-period', [TeachingAssignmentController::class, 'copyFromPeriod'])->name('teaching-assignments.copy-period');
                Route::put('teaching-assignments/teacher-availability/{teacher}', [TeachingAssignmentController::class, 'updateAvailability'])->name('teaching-assignments.teacher-availability');
                Route::get('teaching-assignments/excel/template', [TeachingAssignmentController::class, 'excelTemplate'])->name('teaching-assignments.excel.template');
                Route::get('teaching-assignments/excel/export', [TeachingAssignmentController::class, 'excelExport'])->name('teaching-assignments.excel.export');
                Route::post('teaching-assignments/excel/preview', [TeachingAssignmentController::class, 'excelPreview'])->name('teaching-assignments.excel.preview');
                Route::post('teaching-assignments/excel/commit', [TeachingAssignmentController::class, 'excelCommit'])->name('teaching-assignments.excel.commit');
                Route::put('teaching-assignments/{teaching_assignment}', [TeachingAssignmentController::class, 'update'])->name('teaching-assignments.update');
                Route::delete('teaching-assignments/{teaching_assignment}', [TeachingAssignmentController::class, 'destroy'])->name('teaching-assignments.destroy');
            });

            Route::get('schedules', [LessonScheduleController::class, 'index'])->name('schedules.index');
            Route::get('schedules/print', [LessonScheduleController::class, 'print'])->name('schedules.print');
            Route::post('schedules', [LessonScheduleController::class, 'store'])->name('schedules.store');
            Route::post('schedules/time-slots', [LessonScheduleController::class, 'updateTimeSlots'])->name('schedules.time-slots.update');
            Route::post('schedules/generate', [LessonScheduleController::class, 'generate'])->name('schedules.generate');
            Route::put('schedules/{lesson_schedule}', [LessonScheduleController::class, 'update'])->name('schedules.update');
            Route::delete('schedules/{lesson_schedule}', [LessonScheduleController::class, 'destroy'])->name('schedules.destroy');
        });

        Route::middleware(['module:grading'])->group(function () {
            Route::middleware(['role:super_admin,headmaster,operator,head_of_administration,teacher'])->group(function () {
                Route::get('grades', [GradeController::class, 'index'])->name('grades.index');
                Route::post('grades/bulk', [GradeController::class, 'saveBulk'])->name('grades.bulk');
                Route::post('grades/weights', [GradeController::class, 'updateWeights'])->name('grades.weights');
            });

            Route::get('report-cards', [ReportCardController::class, 'index'])->name('report-cards.index');
            Route::post('report-cards/notes', [ReportCardController::class, 'saveNote'])->name('report-cards.notes.save');
            Route::get('report-cards/{student}/pdf', [ReportCardController::class, 'pdf'])->name('report-cards.pdf');

            Route::middleware(['role:super_admin,headmaster,operator,head_of_administration'])->group(function () {
                Route::get('promotions', [ClassPromotionController::class, 'index'])->name('promotions.index');
                Route::post('promotions', [ClassPromotionController::class, 'promote'])->name('promotions.promote');
            });
        });

        Route::middleware(['module:journals', 'role:super_admin,headmaster,operator,head_of_administration,teacher'])->group(function () {
            Route::get('teaching-journals', [TeachingJournalController::class, 'index'])->name('teaching-journals.index');
            Route::post('teaching-journals', [TeachingJournalController::class, 'store'])->name('teaching-journals.store');
            Route::delete('teaching-journals/{teaching_journal}', [TeachingJournalController::class, 'destroy'])->name('teaching-journals.destroy');
            Route::get('teaching-journals/{teaching_assignment}/pdf/{section?}', [TeachingJournalController::class, 'pdf'])->name('teaching-journals.pdf');

            Route::get('class-journals', [ClassJournalController::class, 'index'])->name('class-journals.index');
            Route::post('class-journals', [ClassJournalController::class, 'store'])->name('class-journals.store');
            Route::delete('class-journals/{class_journal}', [ClassJournalController::class, 'destroy'])->name('class-journals.destroy');
            Route::get('class-journals/{school_class}/pdf/{section?}', [ClassJournalController::class, 'pdf'])->name('class-journals.pdf');
        });
    });

    Route::middleware(['module:hr', 'role:super_admin,headmaster,operator,head_of_administration,staff,teacher,treasurer'])->prefix('hr')->name('hr.')->group(function () {
        Route::get('leaves', [EmployeeLeaveController::class, 'index'])->name('leaves.index');
        Route::post('leaves', [EmployeeLeaveController::class, 'store'])->name('leaves.store');
        Route::post('leaves/{leave}/approve', [EmployeeLeaveController::class, 'approve'])->name('leaves.approve');
        Route::post('leaves/{leave}/reject', [EmployeeLeaveController::class, 'reject'])->name('leaves.reject');
        Route::get('leaves/{leave}/attachment', [EmployeeLeaveController::class, 'downloadAttachment'])->name('leaves.attachment');
    });

    Route::middleware(['module:attendance'])->prefix('attendance')->name('attendance.')->group(function () {
        Route::middleware(['role:super_admin,headmaster,operator,head_of_administration,staff,teacher'])->group(function () {
            Route::get('scanner', [AttendanceScanController::class, 'index'])->name('scanner.index');
            Route::post('scanner/process', [AttendanceScanController::class, 'process'])->name('scanner.process');

            Route::get('recap', [AttendanceRecapController::class, 'index'])->name('recap.index');
            Route::get('recap/export', [AttendanceRecapController::class, 'export'])->name('recap.export');
        });

        Route::get('daily', [DailyAttendanceController::class, 'index'])->name('daily.index');
        Route::post('daily/students', [DailyAttendanceController::class, 'saveStudents'])->name('daily.students.save');
        Route::post('daily/teachers', [DailyAttendanceController::class, 'saveTeachers'])->name('daily.teachers.save');

        Route::get('settings', [AttendanceSettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [AttendanceSettingController::class, 'updateSettings'])->name('settings.update');
        Route::post('holidays', [AttendanceSettingController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('holidays/{holiday}', [AttendanceSettingController::class, 'destroyHoliday'])->name('holidays.destroy');
        Route::get('qr-cards', [AttendanceSettingController::class, 'qrCards'])->name('qr-cards.print');
    });

    Route::middleware(['module:cbt'])->prefix('cbt')->name('cbt.')->group(function () {
        Route::middleware(['role:super_admin,headmaster,operator,head_of_administration,teacher'])->group(function () {
            Route::get('question-banks', [QuestionBankController::class, 'index'])->name('question-banks.index');
            Route::post('question-banks', [QuestionBankController::class, 'store'])->name('question-banks.store');
            Route::get('question-banks/template', [QuestionBankController::class, 'template'])->name('question-banks.template');
            Route::get('question-banks/{question_bank}', [QuestionBankController::class, 'show'])->name('question-banks.show');
            Route::delete('question-banks/{question_bank}', [QuestionBankController::class, 'destroy'])->name('question-banks.destroy');
            Route::post('question-banks/{question_bank}/questions', [QuestionBankController::class, 'storeQuestion'])->name('question-banks.questions.store');
            Route::delete('question-banks/{question_bank}/questions/{question}', [QuestionBankController::class, 'destroyQuestion'])->name('question-banks.questions.destroy');
            Route::post('question-banks/{question_bank}/import', [QuestionBankController::class, 'import'])->name('question-banks.import');
        });

        Route::get('exams', [CbtExamController::class, 'index'])->name('exams.index');
        Route::post('exams', [CbtExamController::class, 'store'])->name('exams.store');
        Route::patch('exams/{cbt_exam}/status', [CbtExamController::class, 'updateStatus'])->name('exams.status');
        Route::delete('exams/{cbt_exam}', [CbtExamController::class, 'destroy'])->name('exams.destroy');
        Route::post('exams/{cbt_exam}/start', [CbtExamController::class, 'start'])->name('exams.start');
        Route::get('exams/{cbt_exam}/take', [CbtExamController::class, 'take'])->name('exams.take');
        Route::get('exams/{cbt_exam}/results', [CbtExamController::class, 'results'])->name('exams.results');
        Route::get('exams/{cbt_exam}/results/export', [CbtExamController::class, 'exportResults'])->name('exams.results.export');

        Route::post('attempts/{attempt}/answer', [CbtExamController::class, 'saveAnswer'])->name('attempts.answer');
        Route::post('attempts/{attempt}/violation', [CbtExamController::class, 'recordViolation'])->name('attempts.violation');
        Route::post('attempts/{attempt}/submit', [CbtExamController::class, 'submit'])->name('attempts.submit');
        Route::post('answers/{answer}/grade', [CbtExamController::class, 'gradeEssay'])->name('answers.grade');
    });

    Route::middleware(['module:lms'])->prefix('lms')->name('lms.')->group(function () {
        Route::get('materials', [LmsMaterialController::class, 'index'])->name('materials.index');
        Route::post('materials', [LmsMaterialController::class, 'store'])->name('materials.store');
        Route::get('materials/{lms_material}/download', [LmsMaterialController::class, 'download'])->name('materials.download');
        Route::delete('materials/{lms_material}', [LmsMaterialController::class, 'destroy'])->name('materials.destroy');

        Route::get('assignments', [LmsAssignmentController::class, 'index'])->name('assignments.index');
        Route::post('assignments', [LmsAssignmentController::class, 'store'])->name('assignments.store');
        Route::post('assignments/{lms_assignment}/submit', [LmsAssignmentController::class, 'submit'])->name('assignments.submit');
        Route::delete('assignments/{lms_assignment}', [LmsAssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::post('submissions/{submission}/grade', [LmsAssignmentController::class, 'grade'])->name('submissions.grade');
        Route::get('submissions/{submission}/download', [LmsAssignmentController::class, 'downloadSubmission'])->name('submissions.download');
    });

    Route::middleware(['module:finance'])->prefix('finance')->name('finance.')->group(function () {
        Route::middleware(['role:super_admin,headmaster,treasurer,operator,head_of_administration'])->group(function () {
            Route::get('cashbook', [CashbookController::class, 'index'])->name('cashbook.index');
            Route::post('cashbook/funds', [CashbookController::class, 'storeFund'])->name('cashbook.funds.store');
            Route::post('cashbook/transactions', [CashbookController::class, 'storeTransaction'])->name('cashbook.transactions.store');
            Route::get('cashbook/transactions/{transaction}/receipt', [CashbookController::class, 'downloadReceipt'])->name('cashbook.transactions.receipt');
            Route::delete('cashbook/transactions/{transaction}', [CashbookController::class, 'destroyTransaction'])->name('cashbook.transactions.destroy');
            Route::get('cashbook/export', [CashbookController::class, 'export'])->name('cashbook.export');
        });

        Route::get('bills', [StudentBillController::class, 'index'])->name('bills.index');
        Route::post('bills/fee-types', [StudentBillController::class, 'storeFeeType'])->name('bills.fee-types.store');
        Route::post('bills/generate', [StudentBillController::class, 'generateBulk'])->name('bills.generate');
        Route::post('bills/{bill}/pay', [StudentBillController::class, 'recordPayment'])->name('bills.pay');
        Route::delete('bills/{bill}', [StudentBillController::class, 'destroyBill'])->name('bills.destroy');
        Route::get('payments/{payment}/receipt', [StudentBillController::class, 'receiptPdf'])->name('payments.receipt');
    });

    Route::middleware(['module:inventory', 'role:super_admin,headmaster,operator,head_of_administration,staff,teacher,treasurer'])->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('items', [InventoryController::class, 'index'])->name('items.index');
        Route::post('locations', [InventoryController::class, 'storeLocation'])->name('locations.store');
        Route::post('items', [InventoryController::class, 'storeItem'])->name('items.store');
        Route::delete('items/{item}', [InventoryController::class, 'destroyItem'])->name('items.destroy');
        Route::post('loans', [InventoryController::class, 'storeLoan'])->name('loans.store');
        Route::post('loans/{loan}/return', [InventoryController::class, 'returnLoan'])->name('loans.return');
        Route::post('maintenances', [InventoryController::class, 'storeMaintenance'])->name('maintenances.store');
    });

    Route::middleware(['module:ai'])->prefix('ai')->name('ai.')->group(function () {
        Route::get('assistant', [AiAssistantController::class, 'index'])->name('assistant.index');
        Route::post('conversations', [AiAssistantController::class, 'storeConversation'])->name('conversations.store');
        Route::post('send', [AiAssistantController::class, 'send'])->name('send');
        Route::delete('conversations/{conversation}', [AiAssistantController::class, 'destroyConversation'])->name('conversations.destroy');
    });
});

require __DIR__.'/settings.php';
