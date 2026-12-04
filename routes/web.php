<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\WorkTaskController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirectorDashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\KpiPlanController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PersonnelController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\LanguageLeadController;
use App\Http\Controllers\LanguageStudentController;
use App\Http\Controllers\LanguageProgramController;
use App\Http\Controllers\LanguageClassController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\LanguageDashboardController;
use App\Http\Controllers\SystemDashboardController;
use App\Http\Controllers\LanguageCollaboratorController;
use App\Http\Controllers\LanguageCourseController;
use App\Http\Controllers\LanguageDiscountController;
use App\Http\Controllers\LanguageTuitionController;
use App\Http\Controllers\LanguageTargetController;
use App\Http\Controllers\LanguageTargetSubmissionController;
use App\Http\Controllers\RealtimeController;
use App\Http\Controllers\PersonalSettingsController;
use App\Http\Controllers\AdminSystemTestController;
use App\Http\Controllers\AdministrativeDocumentController;
use App\Http\Controllers\AdministrativeWeeklyReportController;
use App\Http\Controllers\TeacherTeachingLoadController;
use App\Http\Controllers\TrashController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.submit');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/personal-settings', [PersonalSettingsController::class, 'edit'])->name('personal-settings.edit');
    Route::put('/personal-settings', [PersonalSettingsController::class, 'update'])->name('personal-settings.update');
    Route::get('/change-password', [ProfileController::class, 'password'])->name('profile.password');
    Route::put('/change-password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::middleware('password.changed')->group(function () {
        Route::get('/attendance', [\App\Http\Controllers\AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/admin', [\App\Http\Controllers\AttendanceController::class, 'index'])->name('attendance.admin');
        Route::put('/attendance/settings', [\App\Http\Controllers\AttendanceController::class, 'settings'])->name('attendance.settings');
        Route::post('/attendance/sync', [\App\Http\Controllers\AttendanceController::class, 'sync'])->name('attendance.sync');
        Route::post('/attendance/{schedule}/punch', [\App\Http\Controllers\AttendanceController::class, 'punch'])->whereNumber('schedule')->middleware('throttle:30,1')->name('attendance.punch');
        Route::get('my-teaching-schedules/print', [\App\Http\Controllers\TeachingScheduleController::class, 'printDocument'])->middleware('permission:teaching_schedules,view')->name('teaching-schedules.personal.print');
        Route::get('my-teaching-schedules/pdf', [\App\Http\Controllers\TeachingScheduleController::class, 'downloadPdf'])->middleware('permission:teaching_schedules,view')->name('teaching-schedules.personal.pdf');
        Route::get('teaching-schedules/print', [\App\Http\Controllers\TeachingScheduleController::class, 'printDocument'])->middleware('permission:teaching_schedules,view')->name('teaching-schedules.print');
        Route::get('teaching-schedules/pdf', [\App\Http\Controllers\TeachingScheduleController::class, 'downloadPdf'])->middleware('permission:teaching_schedules,view')->name('teaching-schedules.pdf');
        Route::post('teaching-schedules/publish', [\App\Http\Controllers\TeachingScheduleController::class, 'publish'])->middleware(['permission:teaching_schedules,view','permission:teaching_schedules,create'])->name('teaching-schedules.publish');
        Route::get('my-teaching-schedules', [\App\Http\Controllers\TeachingScheduleController::class, 'index'])->middleware('permission:teaching_schedules,view')->name('teaching-schedules.personal');
        Route::delete('teaching-schedules/bulk', [\App\Http\Controllers\TeachingScheduleController::class, 'bulkDestroy'])->middleware(['permission:teaching_schedules,view','permission:teaching_schedules,delete'])->name('teaching-schedules.bulk-destroy');
        Route::resource('teaching-schedules', \App\Http\Controllers\TeachingScheduleController::class)
            ->only(['index', 'store', 'update', 'destroy'])->middleware('permission:teaching_schedules,view')
            ->middlewareFor('store', 'permission:teaching_schedules,create')
            ->middlewareFor('update', 'permission:teaching_schedules,update')
            ->middlewareFor('destroy', 'permission:teaching_schedules,delete');
        Route::get('/admin/system-test', [AdminSystemTestController::class, 'index'])->name('admin.system-test');
        Route::get('/admin/system-test/catalog', [AdminSystemTestController::class, 'catalog'])->name('admin.system-test.catalog');
        Route::get('/admin/system-test/collaborators/{languageCollaborator}/diagnose', [AdminSystemTestController::class, 'diagnoseCollaboratorDetail'])->name('admin.system-test.collaborators.diagnose');
        Route::get('/admin/trash', [TrashController::class, 'index'])->middleware('permission:logs,view')->name('admin.trash.index');
        Route::patch('/admin/trash/{type}/{id}/restore', [TrashController::class, 'restore'])->middleware('permission:logs,view')->name('admin.trash.restore');
        Route::get('/welcome', [WelcomeController::class, 'index'])->name('welcome');
        Route::get('/plans', [WelcomeController::class, 'plans'])->name('plans.index');
        Route::get('/tasks', [WorkTaskController::class, 'index'])->middleware('permission:work_tasks,view')->name('tasks.index');
        Route::post('/tasks', [WorkTaskController::class, 'store'])->middleware('permission:work_tasks,create')->name('tasks.store');
        Route::get('/tasks/{task}', [WorkTaskController::class, 'show'])->middleware('permission:work_tasks,view')->name('tasks.show');
        Route::patch('/tasks/{task}/pin', [WorkTaskController::class, 'togglePin'])->middleware('permission:work_tasks,view')->name('tasks.pin');
        Route::put('/tasks/{task}', [WorkTaskController::class, 'update'])->middleware('permission:work_tasks,update')->name('tasks.update');
        Route::patch('/tasks/{task}/acknowledge', [WorkTaskController::class, 'acknowledge'])->middleware('permission:work_tasks,view')->name('tasks.acknowledge');
        Route::patch('/tasks/{task}/complete', [WorkTaskController::class, 'complete'])->middleware('permission:work_tasks,view')->name('tasks.complete');
        Route::patch('/tasks/{task}/assignee-status', [WorkTaskController::class, 'updateAssigneeStatus'])->middleware('permission:work_tasks,view')->name('tasks.assignee-status');
        Route::patch('/tasks/{task}/close', [WorkTaskController::class, 'close'])->middleware('permission:work_tasks,update')->name('tasks.close');
        Route::post('/tasks/{task}/comments', [WorkTaskController::class, 'comment'])->middleware('permission:work_tasks,view')->name('tasks.comments.store');
        Route::delete('/tasks/{task}/comments/{comment}', [WorkTaskController::class, 'retractComment'])->middleware('permission:work_tasks,view')->name('tasks.comments.retract');
        Route::get('/tasks/{task}/attachments/{attachment}', [WorkTaskController::class, 'downloadAttachment'])->middleware('permission:work_tasks,view')->name('tasks.attachments.download');
        Route::delete('/tasks/{task}/attachments/{attachment}', [WorkTaskController::class, 'destroyAttachment'])->middleware('permission:work_tasks,update')->name('tasks.attachments.destroy');
        Route::delete('/tasks/{task}', [WorkTaskController::class, 'destroy'])->middleware('permission:work_tasks,delete')->name('tasks.destroy');
        Route::get('/administration/weekly-reports', [AdministrativeWeeklyReportController::class, 'index'])->middleware('permission:administration,view')->name('administration.weekly.index');
        Route::post('/administration/weekly-periods', [AdministrativeWeeklyReportController::class, 'storePeriod'])->middleware('permission:administration,export')->name('administration.weekly.periods.store');
        Route::put('/administration/weekly-periods/{period}', [AdministrativeWeeklyReportController::class, 'updatePeriod'])->middleware('permission:administration,export')->name('administration.weekly.periods.update');
        Route::delete('/administration/weekly-periods/{period}', [AdministrativeWeeklyReportController::class, 'destroyPeriod'])->middleware('permission:administration,export')->name('administration.weekly.periods.destroy');
        Route::patch('/administration/weekly-report-items/{item}/work-area', [AdministrativeWeeklyReportController::class, 'updateWorkArea'])->middleware('permission:administration,export')->name('administration.weekly.items.work-area');
        Route::post('/administration/weekly-reports', [AdministrativeWeeklyReportController::class, 'save'])->middleware('permission:administration,create')->name('administration.weekly.save');
        Route::delete('/administration/weekly-reports/{report}', [AdministrativeWeeklyReportController::class, 'destroyReport'])->middleware('permission:administration,view')->name('administration.weekly.destroy');
        Route::post('/administration/weekly-reports/check', [AdministrativeWeeklyReportController::class, 'check'])->middleware('permission:administration,view')->name('administration.weekly.check');
        Route::get('/administration/weekly-summary', [AdministrativeWeeklyReportController::class, 'summary'])->middleware('permission:administration,export')->name('administration.weekly.summary');
        Route::post('/administration/weekly-summary', [AdministrativeWeeklyReportController::class, 'compile'])->middleware('permission:administration,export')->name('administration.weekly.compile');
        Route::get('/administration/documents/{document}/attachments/{attachment}', [AdministrativeDocumentController::class, 'download'])->middleware('permission:administration,view')->name('administration.documents.attachments.download');
        Route::delete('/administration/documents/{document}/attachments/{attachment}', [AdministrativeDocumentController::class, 'destroyAttachment'])->middleware('permission:administration,update')->name('administration.documents.attachments.destroy');
        Route::resource('/administration/documents', AdministrativeDocumentController::class)
            ->except('show')
            ->names('administration.documents')
            ->middleware('permission:administration,view')
            ->middlewareFor(['create', 'store'], 'permission:administration,create')
            ->middlewareFor(['edit', 'update'], 'permission:administration,update')
            ->middlewareFor('destroy', 'permission:administration,delete');
        Route::get('/guide', [WelcomeController::class, 'guide'])->name('guide');
        Route::post('/plans', [WelcomeController::class, 'store'])->name('plans.store');
        Route::put('/plans/{plan}', [WelcomeController::class, 'update'])->name('plans.update');
        Route::patch('/plans/{plan}/toggle', [WelcomeController::class, 'toggle'])->name('plans.toggle');
        Route::delete('/plans/{plan}', [WelcomeController::class, 'destroy'])->name('plans.destroy');
        Route::get('/', [SystemDashboardController::class, 'index'])->name('dashboard');
        Route::get('/director/operations', [DirectorDashboardController::class, 'index'])->name('director.dashboard');
        Route::get('/realtime/status', [RealtimeController::class, 'status'])->name('realtime.status');
        Route::get('/system-dashboard-export', [SystemDashboardController::class, 'export'])->middleware('permission:system_dashboard,export')->name('dashboard.export');
        Route::get('/kpi-dashboard', [DashboardController::class, 'index'])->name('kpi-dashboard.index');
        Route::get('/language-dashboard', [LanguageDashboardController::class, 'index'])->name('language-dashboard.index');
        Route::get('/language-dashboard-export', [LanguageDashboardController::class, 'export'])->middleware('permission:language_dashboard_all,export')->name('language-dashboard.export');
        Route::redirect('/settings/theme', '/settings/appearance');
        Route::get('/settings/{section}', [ThemeController::class, 'section'])->middleware('permission:software_settings,view')->whereIn('section', ['general','appearance','payment','ai'])->name('settings.edit');
        Route::put('/settings/{section}', [ThemeController::class, 'updateSection'])->middleware('permission:software_settings,update')->whereIn('section', ['general','appearance','payment','ai'])->name('settings.update');

        Route::get('/language-leads-export', [LanguageLeadController::class,'export'])->middleware('permission:language_leads,export')->name('language-leads.export');
        Route::get('/language-consulting', [LanguageLeadController::class,'consulting'])->middleware('permission:language_consulting,view')->name('language-consulting.index');
        Route::get('/language-target-submissions',[LanguageTargetSubmissionController::class,'index'])->middleware('permission:language_target_submissions,view')->name('language-target-submissions.index');
        Route::post('/language-target-submissions',[LanguageTargetSubmissionController::class,'store'])->middleware('permission:language_target_submissions,create')->name('language-target-submissions.store');
        Route::post('/language-leads/{languageLead}/convert', [LanguageLeadController::class,'convert'])->middleware('permission:language_leads,update')->name('language-leads.convert');
        Route::resource('language-leads', LanguageLeadController::class)->middleware('permission:language_leads,view')->middlewareFor(['create','store'],'permission:language_leads,create')->middlewareFor(['edit','update'],'permission:language_leads,update')->middlewareFor('destroy','permission:language_leads,delete');
        Route::get('/language-students/template', [LanguageStudentController::class, 'template'])->middleware('permission:language_students,create')->name('language-students.template');
        Route::post('/language-students/import', [LanguageStudentController::class, 'import'])->middleware(['permission:language_students,create','permission:language_classes,update'])->name('language-students.import');
        Route::get('/language-students/duplicates', [LanguageStudentController::class, 'duplicates'])->middleware('permission:language_students,view')->name('language-students.duplicates');
        Route::post('/language-students/merge-all-duplicates', [LanguageStudentController::class, 'mergeAllDuplicates'])->middleware(['permission:language_students,update','permission:language_students,delete'])->name('language-students.merge-all-duplicates');
        Route::post('/language-students/{languageStudent}/merge-duplicates', [LanguageStudentController::class, 'mergeDuplicates'])->middleware(['permission:language_students,update','permission:language_students,delete'])->name('language-students.merge-duplicates');
        Route::post('/language-students/{languageStudent}/enrollments', [LanguageStudentController::class, 'storeEnrollment'])->middleware(['permission:language_students,update','permission:language_classes,update'])->name('language-students.enrollments.store');
        Route::delete('/language-students/{languageStudent}/enrollments/{enrollment}', [LanguageStudentController::class, 'destroyEnrollment'])->middleware(['permission:language_students,update','permission:language_classes,update'])->name('language-students.enrollments.destroy');
        Route::resource('language-students', LanguageStudentController::class)->middleware('permission:language_students,view')->middlewareFor(['create','store'],'permission:language_students,create')->middlewareFor(['edit','update'],'permission:language_students,update')->middlewareFor('destroy','permission:language_students,delete');
        Route::resource('language-programs', LanguageProgramController::class)->except('show')->middleware('permission:language_programs,view')->middlewareFor(['create','store'],'permission:language_programs,create')->middlewareFor(['edit','update'],'permission:language_programs,update')->middlewareFor('destroy','permission:language_programs,delete');
        Route::post('/language-programs/{languageProgram}/levels', [LanguageProgramController::class, 'storeLevel'])->middleware('permission:language_programs,create')->name('language-programs.levels.store');
        Route::delete('/language-programs/{languageProgram}/levels/{level}', [LanguageProgramController::class, 'destroyLevel'])->middleware('permission:language_programs,delete')->name('language-programs.levels.destroy');
        Route::get('/teacher-classes',[LanguageClassController::class,'teacherIndex'])->middleware('permission:teacher_classes,view')->name('teacher-classes.index');
        Route::get('/teacher-classes/teaching-load',[TeacherTeachingLoadController::class,'index'])->middleware('permission:teacher_classes,view')->name('teacher-classes.teaching-load.index');
        Route::get('/teacher-classes/teaching-load/pdf',[TeacherTeachingLoadController::class,'pdf'])->middleware('permission:teacher_classes,view')->name('teacher-classes.teaching-load.pdf');
        Route::get('/teacher-classes/teaching-load/word',[TeacherTeachingLoadController::class,'word'])->middleware('permission:teacher_classes,view')->name('teacher-classes.teaching-load.word');
        Route::post('/teacher-classes/teaching-load',[TeacherTeachingLoadController::class,'store'])->middleware('permission:teacher_classes,update')->name('teacher-classes.teaching-load.store');
        Route::get('/teaching-load-management',[TeacherTeachingLoadController::class,'managementIndex'])->middleware('permission:teaching_load_management,view')->name('teaching-load-management.index');
        Route::get('/teacher-classes/{languageClass}/gradebook',[LanguageClassController::class,'gradebook'])->middleware('permission:teacher_classes,view')->name('teacher-classes.gradebook');
        Route::get('/teacher-classes/{languageClass}/print-lesson-book',[LanguageClassController::class,'printLessonBook'])->middleware('permission:teacher_classes,view')->name('teacher-classes.lesson-book.print');
        Route::post('/teacher-classes/{languageClass}/enrollments',[LanguageClassController::class,'teacherEnroll'])->middleware('permission:language_classes,update')->name('teacher-classes.enrollments.store');
        Route::get('/teacher-classes/{languageClass}/enrollments-template',[LanguageClassController::class,'enrollmentTemplate'])->middleware('permission:language_classes,update')->name('teacher-classes.enrollments.template');
        Route::post('/teacher-classes/{languageClass}/enrollments-import',[LanguageClassController::class,'importEnrollments'])->middleware('permission:language_classes,update')->name('teacher-classes.enrollments.import');
        Route::post('/teacher-classes/{languageClass}/attendance',[LanguageClassController::class,'storeAttendance'])->middleware('permission:teacher_classes,update')->name('teacher-classes.attendance.store');
        Route::post('/teacher-classes/{languageClass}/lesson-book',[LanguageClassController::class,'storeLessonBook'])->middleware('permission:teacher_classes,update')->name('teacher-classes.lesson-book.store');
        Route::delete('/teacher-classes/{languageClass}/lessons/{lesson}',[LanguageClassController::class,'destroyLesson'])->middleware('permission:teacher_classes,update')->name('teacher-classes.lessons.destroy');
        Route::put('/teacher-classes/{languageClass}/progress',[LanguageClassController::class,'saveMonthlyProgress'])->middleware('permission:teacher_classes,update')->name('teacher-classes.progress.update');
        Route::patch('/teacher-classes/{languageClass}/sessions',[LanguageClassController::class,'updateCompletedSessions'])->middleware('permission:teacher_classes,update')->name('teacher-classes.sessions.update');
        Route::patch('/teacher-classes/{languageClass}/completion-request',[LanguageClassController::class,'requestCompletion'])->middleware('permission:teacher_classes,update')->name('teacher-classes.completion.request');
        Route::patch('/teacher-classes/{languageClass}/close',[LanguageClassController::class,'closeClass'])->middleware('permission:language_classes,update')->name('teacher-classes.close');
        Route::post('/teacher-classes/{languageClass}/enrollments/{enrollment}/scores',[LanguageClassController::class,'storeScore'])->middleware('permission:teacher_classes,update')->name('teacher-classes.scores.store');
        Route::delete('/teacher-classes/{languageClass}/enrollments/{enrollment}/scores/{score}',[LanguageClassController::class,'destroyScore'])->middleware('permission:teacher_classes,update')->name('teacher-classes.scores.destroy');
        Route::patch('/teacher-classes/{languageClass}/enrollments/{enrollment}/status',[LanguageClassController::class,'updateEnrollmentStatus'])->middleware('permission:teacher_classes,update')->name('teacher-classes.enrollments.status');
        Route::get('/language-classes-template', [LanguageClassController::class, 'template'])->middleware('permission:language_classes,create')->name('language-classes.template');
        Route::post('/language-classes-import', [LanguageClassController::class, 'import'])->middleware('permission:language_classes,create')->name('language-classes.import');
        Route::resource('language-classes', LanguageClassController::class)->except('show')->middleware('permission:language_classes,view')->middlewareFor(['create','store'],'permission:language_classes,create')->middlewareFor(['edit','update'],'permission:language_classes,update')->middlewareFor('destroy','permission:language_classes,delete');
        Route::patch('/language-classes/{id}/restore', [LanguageClassController::class, 'restore'])->middleware('permission:language_classes,delete')->name('language-classes.restore');
        Route::post('/language-classes/{languageClass}/duplicate', [LanguageClassController::class, 'duplicate'])->middleware('permission:language_classes,update')->name('language-classes.duplicate');
        Route::post('/language-classes/{languageClass}/enrollments', [LanguageClassController::class, 'enroll'])->middleware('permission:language_classes,update')->name('language-classes.enrollments.store');
        Route::get('/language-classes/{languageClass}/enrollments-template', [LanguageClassController::class, 'enrollmentTemplate'])->middleware('permission:language_classes,update')->name('language-classes.enrollments.template');
        Route::post('/language-classes/{languageClass}/enrollments-import', [LanguageClassController::class, 'importEnrollments'])->middleware('permission:language_classes,update')->name('language-classes.enrollments.import');
        Route::get('/language-classes/{languageClass}/enrollments/{enrollment}/transfer', [LanguageClassController::class, 'transferForm'])->middleware('permission:language_classes,update')->name('language-classes.enrollments.transfer.create');
        Route::post('/language-classes/{languageClass}/enrollments/{enrollment}/transfer', [LanguageClassController::class, 'transfer'])->middleware('permission:language_classes,update')->name('language-classes.enrollments.transfer.store');
        Route::delete('/language-classes/{languageClass}/enrollments/{enrollment}', [LanguageClassController::class, 'unenroll'])->middleware('permission:language_classes,update')->name('language-classes.enrollments.destroy');
        Route::get('/language-classes/{languageClass}', [LanguageClassController::class, 'show'])->middleware('permission:language_classes,view')->name('language-classes.show');

        Route::get('/language-collaborators-export',[LanguageCollaboratorController::class,'export'])->middleware('permission:language_collaborators,export')->name('language-collaborators.export');
        Route::get('/language-collaborators/{languageCollaborator}/referrals-export',[LanguageCollaboratorController::class,'exportReferrals'])->middleware('permission:language_collaborators,export')->name('language-collaborators.referrals.export');
        Route::get('/language-collaborators/{languageCollaborator}',[LanguageCollaboratorController::class,'show'])->middleware('permission:language_collaborators,view')->name('language-collaborators.show');
        Route::resource('language-collaborators',LanguageCollaboratorController::class)->except('show')->middleware('permission:language_collaborators,view')->middlewareFor(['create','store'],'permission:language_collaborators,create')->middlewareFor(['edit','update'],'permission:language_collaborators,update')->middlewareFor('destroy','permission:language_collaborators,delete');
        Route::get('/language-center-courses-export',[LanguageCourseController::class,'export'])->middleware('permission:language_courses,export')->name('language-center-courses.export');
        Route::resource('language-center-courses',LanguageCourseController::class)->except('show')->middleware('permission:language_courses,view')->middlewareFor(['create','store'],'permission:language_courses,create')->middlewareFor(['edit','update'],'permission:language_courses,update')->middlewareFor('destroy','permission:language_courses,delete');
        Route::get('/language-discounts-export',[LanguageDiscountController::class,'export'])->middleware('permission:language_discounts,export')->name('language-discounts.export');
        Route::resource('language-discounts',LanguageDiscountController::class)->except('show')->middleware('permission:language_discounts,view')->middlewareFor(['create','store'],'permission:language_discounts,create')->middlewareFor(['edit','update'],'permission:language_discounts,update')->middlewareFor('destroy','permission:language_discounts,delete');
        Route::get('/language-tuition-export',[LanguageTuitionController::class,'export'])->middleware('permission:language_tuition,export')->name('language-tuition.export');
        Route::get('/language-tuition-overview',[LanguageTuitionController::class,'overview'])->middleware('permission:language_tuition_overview,view')->name('language-tuition.overview');
        Route::get('/language-tuition-by-class',[LanguageTuitionController::class,'byClass'])->middleware('permission:language_tuition_by_class,view')->name('language-tuition.by-class.index');
        Route::get('/language-tuition-by-class/{languageClass}',[LanguageTuitionController::class,'showByClass'])->middleware('permission:language_tuition_by_class,view')->name('language-tuition.by-class.show');
        Route::get('/language-tuition',[LanguageTuitionController::class,'index'])->middleware('permission:language_tuition,view')->name('language-tuition.index');
        Route::delete('/language-tuition', [LanguageTuitionController::class, 'bulkDestroy'])->middleware('permission:language_tuition,delete')->name('language-tuition.bulk-destroy');
        Route::get('/language-tuition-monthly',[LanguageTuitionController::class,'monthly'])->middleware('permission:language_tuition,view')->name('language-tuition.monthly');
        Route::get('/language-tuition-monthly/pdf',[LanguageTuitionController::class,'monthlyPdf'])->middleware('permission:language_tuition,view')->name('language-tuition.monthly.pdf');
        Route::post('/language-tuition-monthly/shift-paid-date',[LanguageTuitionController::class,'bulkShiftMonthlyPaidAtDate'])->middleware('permission:language_tuition,update')->name('language-tuition.monthly.shift-paid-date');
        Route::get('/language-tuition/template',[LanguageTuitionController::class,'template'])->middleware('permission:language_tuition,update')->name('language-tuition.template');
        Route::get('/language-tuition/outstanding-sheet',[LanguageTuitionController::class,'outstandingSheet'])->middleware('permission:language_tuition,update')->name('language-tuition.outstanding-sheet');
        Route::post('/language-tuition/import',[LanguageTuitionController::class,'import'])->middleware('permission:language_tuition,update')->name('language-tuition.import');
        Route::post('/language-tuition/monthly-sync/check',[LanguageTuitionController::class,'checkMonthlySync'])->middleware('permission:language_tuition,update')->name('language-tuition.monthly-sync.check');
        Route::post('/language-tuition/monthly-sync/apply',[LanguageTuitionController::class,'applyMonthlySync'])->middleware('permission:language_tuition,update')->name('language-tuition.monthly-sync.apply');
        Route::post('/language-tuition/monthly-sync/shift-paid-date',[LanguageTuitionController::class,'shiftPaidAtDate'])->middleware('permission:language_tuition,update')->name('language-tuition.monthly-sync.shift-paid-date');
        Route::get('/language-tuition/create',[LanguageTuitionController::class,'create'])->middleware('permission:language_tuition,create')->name('language-tuition.create');
        Route::get('/language-tuition/{languageTuition}',[LanguageTuitionController::class,'show'])->middleware('permission:language_tuition,view')->name('language-tuition.show');
        Route::post('/language-tuition',[LanguageTuitionController::class,'store'])->middleware('permission:language_tuition,create')->name('language-tuition.store');
        Route::patch('/language-tuition/discount/highest', [LanguageTuitionController::class, 'bulkApplyHighest'])->middleware('permission:language_tuition,update')->name('language-tuition.discount.bulk-highest');
        Route::patch('/language-tuition/{languageTuition}/discount',[LanguageTuitionController::class,'updateDiscount'])->middleware('permission:language_tuition,update')->name('language-tuition.discount.update');
        Route::post('/language-tuition/{languageTuition}/pay',[LanguageTuitionController::class,'pay'])->middleware('permission:language_tuition,update')->name('language-tuition.pay');
        Route::post('/language-tuition-payments/{languageTuitionPayment}/confirm-receipt',[LanguageTuitionController::class,'confirmPendingReceipt'])->middleware('permission:language_tuition,update')->name('language-tuition.confirm-receipt');
        Route::patch('/language-tuition-payments/{languageTuitionPayment}/cancel-receipt',[LanguageTuitionController::class,'cancelReceipt'])->middleware('permission:language_tuition,update')->name('language-tuition.cancel-receipt');
        Route::get('/language-tuition-payments/{languageTuitionPayment}/receipt/pdf',[LanguageTuitionController::class,'receiptPdf'])->middleware('permission:language_tuition,view')->name('language-tuition.receipt.pdf');
        Route::get('/language-tuition-payments/{languageTuitionPayment}/receipt/print',[LanguageTuitionController::class,'receiptPrint'])->middleware('permission:language_tuition,view')->name('language-tuition.receipt.print');
        Route::get('/language-tuition/{languageTuition}/qr-download',[LanguageTuitionController::class,'downloadQr'])->middleware('permission:language_tuition,view')->name('language-tuition.qr-download');
        Route::get('/language-targets-export',[LanguageTargetController::class,'export'])->middleware('permission:language_targets,export')->name('language-targets.export');
        Route::get('/language-targets',[LanguageTargetController::class,'index'])->middleware('permission:language_targets,view')->name('language-targets.index');

        Route::get('/personnels', [PersonnelController::class, 'index'])->middleware('permission:personnel,view')->name('personnels.index');
        Route::get('/personnels/create', [PersonnelController::class, 'create'])->middleware('permission:personnel,create')->name('personnels.create');
        Route::post('/personnels', [PersonnelController::class, 'store'])->middleware('permission:personnel,create')->name('personnels.store');
        Route::get('/personnels/{personnel}/edit', [PersonnelController::class, 'edit'])->middleware('permission:personnel,update')->name('personnels.edit');
        Route::put('/personnels/{personnel}', [PersonnelController::class, 'update'])->middleware('permission:personnel,update')->name('personnels.update');
        Route::patch('/personnels/{personnel}/toggle', [PersonnelController::class, 'toggle'])->middleware('permission:personnel,update')->name('personnels.toggle');
        Route::delete('/personnels/{personnel}', [PersonnelController::class, 'destroy'])->middleware('permission:personnel,delete')->name('personnels.destroy');
        Route::delete('/personnels', [PersonnelController::class, 'bulkDestroy'])->middleware('permission:personnel,delete')->name('personnels.bulk-destroy');
        Route::patch('/personnels/{id}/restore', [PersonnelController::class, 'restore'])->middleware('permission:personnel,delete')->name('personnels.restore');
        Route::delete('/personnels/{id}/force', [PersonnelController::class, 'forceDestroy'])->middleware('permission:personnel,delete')->name('personnels.force-destroy');

        Route::get('/users', [UserController::class, 'index'])->middleware('permission:users,view')->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->middleware('permission:users,create')->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->middleware('permission:users,create')->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users,update')->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:users,update')->name('users.update');
        Route::patch('/users/{user}/toggle', [UserController::class, 'toggle'])->middleware('permission:users,update')->name('users.toggle');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->middleware('permission:users,update')->name('users.reset-password');
        Route::get('/users/{user}/permissions', [UserController::class, 'permissions'])->middleware('permission:users,update')->name('users.permissions');
        Route::put('/users/{user}/permissions', [UserController::class, 'updatePermissions'])->middleware('permission:users,update')->name('users.permissions.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('permission:users,delete')->name('users.destroy');
        Route::delete('/users', [UserController::class, 'bulkDestroy'])->middleware('permission:users,delete')->name('users.bulk-destroy');
        Route::patch('/users/{id}/restore', [UserController::class, 'restore'])->middleware('permission:users,delete')->name('users.restore');

        Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles,view')->name('roles.index');
        Route::get('/roles/create', [RoleController::class, 'create'])->middleware('permission:roles,create')->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles,create')->name('roles.store');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->middleware('permission:roles,update')->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles,update')->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles,delete')->name('roles.destroy');
        Route::delete('/roles', [RoleController::class, 'bulkDestroy'])->middleware('permission:roles,delete')->name('roles.bulk-destroy');

        Route::get('/courses', [CourseController::class, 'index'])->middleware('permission:courses,view')->name('courses.index');
        Route::get('/courses/create', [CourseController::class, 'create'])->middleware('permission:courses,create')->name('courses.create');
        Route::post('/courses', [CourseController::class, 'store'])->middleware('permission:courses,create')->name('courses.store');
        Route::get('/courses/{course}/edit', [CourseController::class, 'edit'])->middleware('permission:courses,update')->name('courses.edit');
        Route::put('/courses/{course}', [CourseController::class, 'update'])->middleware('permission:courses,update')->name('courses.update');
        Route::patch('/courses/{course}/toggle', [CourseController::class, 'toggle'])->middleware('permission:courses,update')->name('courses.toggle');
        Route::delete('/courses/{course}', [CourseController::class, 'destroy'])->middleware('permission:courses,delete')->name('courses.destroy');
        Route::delete('/courses', [CourseController::class, 'bulkDestroy'])->middleware('permission:courses,delete')->name('courses.bulk-destroy');
        Route::patch('/courses/{id}/restore', [CourseController::class, 'restore'])->middleware('permission:courses,delete')->name('courses.restore');
        Route::delete('/courses/{id}/force', [CourseController::class, 'forceDestroy'])->middleware('permission:courses,delete')->name('courses.force-destroy');

        Route::get('/kpis', [KpiPlanController::class, 'index'])->middleware('permission:kpis,view')->name('kpis.index');
        Route::get('/kpis/create', [KpiPlanController::class, 'create'])->middleware('permission:kpis,create')->name('kpis.create');
        Route::post('/kpis', [KpiPlanController::class, 'store'])->middleware('permission:kpis,create')->name('kpis.store');
        Route::get('/kpis/{plan}', [KpiPlanController::class, 'show'])->middleware('permission:kpis,view')->name('kpis.show');
        Route::get('/kpis/{plan}/edit', [KpiPlanController::class, 'edit'])->middleware('permission:kpis,update')->name('kpis.edit');
        Route::put('/kpis/{plan}', [KpiPlanController::class, 'update'])->middleware('permission:kpis,update')->name('kpis.update');
        Route::delete('/kpis', [KpiPlanController::class, 'bulkDestroyPlans'])->middleware('permission:kpis,delete')->name('kpis.bulk-destroy');
        Route::delete('/kpis/{plan}', [KpiPlanController::class, 'destroyPlan'])->middleware('permission:kpis,delete')->name('kpis.destroy');
        Route::get('/kpis/{plan}/targets/create', [KpiPlanController::class, 'createTarget'])->middleware('permission:kpis,create')->name('kpis.targets.create');
        Route::post('/kpis/{plan}/targets', [KpiPlanController::class, 'storeTarget'])->middleware('permission:kpis,create')->name('kpis.targets.store');
        Route::get('/kpis/{plan}/targets/{target}/edit', [KpiPlanController::class, 'editTarget'])->middleware('permission:kpis,update')->name('kpis.targets.edit');
        Route::put('/kpis/{plan}/targets/{target}', [KpiPlanController::class, 'updateTarget'])->middleware('permission:kpis,update')->name('kpis.targets.update');
        Route::delete('/kpis/{plan}/targets/{target}', [KpiPlanController::class, 'destroyTarget'])->middleware('permission:kpis,delete')->name('kpis.targets.destroy');
        Route::delete('/kpis/{plan}/targets', [KpiPlanController::class, 'bulkDestroyTargets'])->middleware('permission:kpis,delete')->name('kpis.targets.bulk-destroy');
        Route::get('/kpis/{plan}/import', [KpiPlanController::class, 'importForm'])->middleware('permission:kpis,create')->name('kpis.import');
        Route::post('/kpis/{plan}/import', [KpiPlanController::class, 'import'])->middleware('permission:kpis,create')->name('kpis.import.store');
        Route::get('/kpis-template', [KpiPlanController::class, 'template'])->middleware('permission:kpis,view')->name('kpis.template');

        Route::get('/imports', [ImportController::class, 'index'])->middleware('permission:imports,view')->name('imports.index');
        Route::get('/imports/records', [ImportController::class, 'records'])->middleware('permission:imports,view')->name('imports.records');
        Route::get('/imports/records/create', [ImportController::class, 'createRecord'])->middleware('permission:imports,create')->name('imports.records.create');
        Route::post('/imports/records', [ImportController::class, 'storeRecord'])->middleware('permission:imports,create')->name('imports.records.store');
        Route::get('/imports/records/{record}/edit', [ImportController::class, 'editRecord'])->middleware('permission:imports,update')->name('imports.records.edit');
        Route::put('/imports/records/{record}', [ImportController::class, 'updateRecord'])->middleware('permission:imports,update')->name('imports.records.update');
        Route::delete('/imports/records/{record}', [ImportController::class, 'destroyRecord'])->middleware('permission:imports,delete')->name('imports.records.destroy');
        Route::delete('/imports/records', [ImportController::class, 'bulkDestroyRecords'])->middleware('permission:imports,delete')->name('imports.records.bulk-destroy');
        Route::get('/imports/create', [ImportController::class, 'create'])->middleware('permission:imports,create')->name('imports.create');
        Route::post('/imports', [ImportController::class, 'store'])->middleware('permission:imports,create')->name('imports.store');
        Route::get('/imports-template', [ImportController::class, 'template'])->middleware('permission:imports,view')->name('imports.template');
        Route::get('/imports/batches/{batch}', [ImportController::class, 'show'])->middleware('permission:imports,view')->name('imports.show');
        Route::get('/imports/batches/{batch}/download', [ImportController::class, 'download'])->middleware('permission:imports,view')->name('imports.download');

        Route::get('/reports', [ReportController::class, 'index'])->middleware('permission:reports,view')->name('reports.index');
        Route::get('/reports/recruitment-kpi', [ReportController::class, 'recruitmentKpi'])->middleware('permission:reports,view')->name('reports.recruitment-kpi');
        Route::get('/reports/teaching-load-kpi', [ReportController::class, 'teachingLoadKpi'])->middleware('permission:reports,view')->name('reports.teaching-load-kpi');
        Route::get('/reports/export', [ReportController::class, 'export'])->middleware('permission:reports,export')->name('reports.export');

        Route::get('/payments', [PaymentController::class, 'index'])->middleware('permission:payments,view')->name('payments.index');
        Route::post('/payments/calculate', [PaymentController::class, 'calculate'])->middleware('permission:payments,create')->name('payments.calculate');
        Route::patch('/payments/{payment}/approve', [PaymentController::class, 'approve'])->middleware('permission:payments,update')->name('payments.approve');
        Route::patch('/payments/{payment}/paid', [PaymentController::class, 'paid'])->middleware('permission:payments,update')->name('payments.paid');
        Route::patch('/payments/{payment}/cancel', [PaymentController::class, 'cancel'])->middleware('permission:payments,update')->name('payments.cancel');
        Route::get('/tools', [ToolController::class, 'index'])->middleware('permission:tools,view')->name('tools.index');
        Route::get('/tools/shipping-label', [ToolController::class, 'shippingIndex'])->middleware('permission:tools,view')->name('tools.shipping.index');
        Route::get('/tools/tuition-qr', [ToolController::class, 'tuitionIndex'])->middleware('permission:tools,view')->name('tools.tuition.index');
        Route::get('/tools/tuition-qr/image/{index}', [ToolController::class, 'previewTuitionQrImage'])->whereNumber('index')->middleware('permission:tools,view')->name('tools.tuition.image');
        Route::post('/tools/shipping-label/print', [ToolController::class, 'printShippingLabel'])->middleware('permission:tools,create')->name('tools.shipping.print');
        Route::get('/tools/tuition-qr/download-all', [ToolController::class, 'downloadAllPreviewTuitionQrs'])->middleware('permission:tools,view')->name('tools.tuition.download-all');
        Route::get('/tools/tuition-qr/download/{index}', [ToolController::class, 'downloadPreviewTuitionQr'])->whereNumber('index')->middleware('permission:tools,view')->name('tools.tuition.download');
        Route::get('/tools/tuition-qr/template', [ToolController::class, 'tuitionQrTemplate'])->middleware('permission:tools,view')->name('tools.tuition.template');
        Route::get('/tools/tuition-qr/preview', [ToolController::class, 'showTuitionQrPreview'])->middleware('permission:tools,view')->name('tools.tuition.preview.show');
        Route::post('/tools/tuition-qr/preview', [ToolController::class, 'previewTuitionQrs'])->middleware('permission:tools,create')->name('tools.tuition.preview');

        Route::get('/logs', [LogController::class, 'index'])->middleware('permission:logs,view')->name('logs.index');
    });
});
