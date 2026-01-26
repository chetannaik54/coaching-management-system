<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Redirect('login');
});

Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'branch.scope', 'check.onboarding'])
    ->name('dashboard');

Route::middleware(['auth', 'branch.scope'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Enhanced profile routes
    Route::get('/profile/fields', [ProfileController::class, 'getFields'])->name('profile.fields');
    Route::get('/profile/emergency-contacts', [ProfileController::class, 'getEmergencyContacts'])->name('profile.emergency-contacts');
    Route::post('/profile/emergency-contacts', [ProfileController::class, 'updateEmergencyContacts'])->name('profile.emergency-contacts.update');
    
    // Notification routes
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/notifications/count', [\App\Http\Controllers\NotificationController::class, 'getUnreadCount'])->name('notifications.count');
    
    // Calendar routes
    Route::prefix('calendar')->name('calendar.')->group(function () {
        Route::get('/', [\App\Http\Controllers\CalendarController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\CalendarController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\CalendarController::class, 'store'])->name('store');
        Route::get('/event/{id}', [\App\Http\Controllers\CalendarController::class, 'show'])->name('event');
        Route::get('/event/{id}/edit', [\App\Http\Controllers\CalendarController::class, 'edit'])->name('edit');
        Route::put('/event/{id}', [\App\Http\Controllers\CalendarController::class, 'update'])->name('update');
        Route::delete('/event/{id}', [\App\Http\Controllers\CalendarController::class, 'destroy'])->name('destroy');
        Route::get('/api/events', [\App\Http\Controllers\CalendarController::class, 'getEvents'])->name('api.events');
    });
    
    // Schedule routes
    Route::prefix('schedule')->name('schedule.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ScheduleController::class, 'index'])->name('index');
        Route::get('/table', [\App\Http\Controllers\ScheduleController::class, 'table'])->name('table');
        Route::get('/current-class', [\App\Http\Controllers\ScheduleController::class, 'currentClass'])->name('current-class');
        Route::get('/batch/{batch}', [\App\Http\Controllers\ScheduleController::class, 'batch'])->name('batch');
        Route::get('/api', [\App\Http\Controllers\ScheduleController::class, 'api'])->name('api');
        Route::get('/conflicts', [\App\Http\Controllers\ScheduleController::class, 'conflicts'])->name('conflicts');
    });
    
    // Test notification route (only in debug mode)
    if (config('app.debug')) {
        Route::post('/notifications/test', function() {
            $user = Auth::user();
            $notificationService = new \App\Services\NotificationService();
            $notificationService->createTestNotification($user, 'assignment');
            return back()->with('success', 'Test notification created!');
        })->name('notifications.test');
    }
    
    // Student management routes with permission middleware
    Route::middleware('permission:students.view')->group(function () {
        Route::get('students', [\App\Http\Controllers\StudentController::class, 'index'])->name('students.index');
        Route::get('students/{student}', [\App\Http\Controllers\StudentController::class, 'show'])->name('students.show');
    });
    
    Route::middleware('permission:students.create')->group(function () {
        Route::get('students/create', [\App\Http\Controllers\StudentController::class, 'create'])->name('students.create');
        Route::post('students', [\App\Http\Controllers\StudentController::class, 'store'])->name('students.store');
    });
    
    Route::middleware('permission:students.edit')->group(function () {
        Route::get('students/{student}/edit', [\App\Http\Controllers\StudentController::class, 'edit'])->name('students.edit');
        Route::put('students/{student}', [\App\Http\Controllers\StudentController::class, 'update'])->name('students.update');
        Route::patch('students/{student}/toggle-status', [\App\Http\Controllers\StudentController::class, 'toggleStatus'])
            ->name('students.toggle-status');
    });
    
    Route::middleware('permission:students.delete')->group(function () {
        Route::delete('students/{student}', [\App\Http\Controllers\StudentController::class, 'destroy'])->name('students.destroy');
    });

    // Batch management routes
    Route::resource('batches', \App\Http\Controllers\BatchController::class);
    Route::post('batches/check-conflicts', [\App\Http\Controllers\BatchController::class, 'checkConflicts'])->name('batches.check-conflicts');

    // Fee management routes
    Route::resource('fees', \App\Http\Controllers\FeeController::class);
    
    // Fee assignment routes
    Route::prefix('fees')->name('fees.')->group(function () {
        Route::get('assignments', [\App\Http\Controllers\FeeAssignmentController::class, 'index'])->name('assignments.index');
        Route::get('{fee}/assign', [\App\Http\Controllers\FeeAssignmentController::class, 'create'])->name('assignments.create');
        Route::post('{fee}/assign', [\App\Http\Controllers\FeeAssignmentController::class, 'store'])->name('assignments.store');
        Route::get('{fee}/assignments', [\App\Http\Controllers\FeeAssignmentController::class, 'show'])->name('assignments.show');
        Route::delete('{fee}/assignments/{student}', [\App\Http\Controllers\FeeAssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::post('bulk-assign', [\App\Http\Controllers\FeeAssignmentController::class, 'bulkAssignToNewEnrollments'])->name('assignments.bulk-assign');
        Route::post('students/{student}/auto-assign', [\App\Http\Controllers\FeeAssignmentController::class, 'autoAssign'])->name('assignments.auto-assign');
        
        // Fee reporting routes
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [\App\Http\Controllers\FeeReportController::class, 'index'])->name('index');
            Route::get('collection', [\App\Http\Controllers\FeeReportController::class, 'collectionReport'])->name('collection');
            Route::get('outstanding', [\App\Http\Controllers\FeeReportController::class, 'outstandingDues'])->name('outstanding');
            Route::get('analytics', [\App\Http\Controllers\FeeReportController::class, 'analytics'])->name('analytics');
            Route::get('reminders', [\App\Http\Controllers\FeeReportController::class, 'generateReminders'])->name('reminders');
            Route::post('update-statuses', [\App\Http\Controllers\FeeReportController::class, 'updateStatuses'])->name('update-statuses');
        });
    });
    
    // Payment recording routes
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('record', [\App\Http\Controllers\PaymentRecordController::class, 'index'])->name('record.index');
        Route::get('record/search', [\App\Http\Controllers\PaymentRecordController::class, 'search'])->name('record.search');
        Route::get('record/bulk', [\App\Http\Controllers\PaymentRecordController::class, 'bulkCreate'])->name('record.bulk-create');
        Route::post('record/bulk', [\App\Http\Controllers\PaymentRecordController::class, 'bulkStore'])->name('record.bulk-store');
        Route::get('record/{feeRecord}', [\App\Http\Controllers\PaymentRecordController::class, 'create'])->name('record.create');
        Route::post('record/{feeRecord}', [\App\Http\Controllers\PaymentRecordController::class, 'store'])->name('record.store');
        Route::get('view/{feeRecord}', [\App\Http\Controllers\PaymentRecordController::class, 'show'])->name('record.show');
        Route::get('receipt/{feeRecord}', [\App\Http\Controllers\PaymentRecordController::class, 'downloadReceipt'])->name('record.receipt');
        Route::post('receipt/{feeRecord}/update', [\App\Http\Controllers\PaymentRecordController::class, 'updateReceipt'])->name('record.receipt.update');
        Route::delete('receipt/{feeRecord}', [\App\Http\Controllers\PaymentRecordController::class, 'deleteReceipt'])->name('record.receipt.delete');
    });

    // Assignment management routes
    Route::resource('assignments', \App\Http\Controllers\AssignmentController::class);

    // Test management routes
    Route::resource('tests', \App\Http\Controllers\TestController::class);

    // Test Results management routes
    Route::prefix('test-results')->name('test-results.')->group(function () {
        Route::get('/', [\App\Http\Controllers\TestResultController::class, 'index'])->name('index');
        Route::get('/test/{test}', [\App\Http\Controllers\TestResultController::class, 'show'])->name('show');
        Route::get('/test/{test}/attempt/{attempt}', [\App\Http\Controllers\TestResultController::class, 'showStudentResult'])->name('student-result');
        Route::patch('/test/{test}/toggle-visibility', [\App\Http\Controllers\TestResultController::class, 'toggleVisibility'])->name('toggle-visibility');
        Route::post('/bulk-publish', [\App\Http\Controllers\TestResultController::class, 'bulkPublish'])->name('bulk-publish');
        Route::get('/export', [\App\Http\Controllers\TestResultController::class, 'export'])->name('export');
    });

    // Announcement management routes
    Route::resource('announcements', \App\Http\Controllers\AnnouncementController::class);

    // Branch management routes
    Route::resource('branches', \App\Http\Controllers\BranchController::class);

    // Lead management routes
    Route::resource('leads', \App\Http\Controllers\LeadController::class);
    Route::get('leads/{lead}/convert', [\App\Http\Controllers\LeadController::class, 'showConvertForm'])->name('leads.convert-form');
    Route::post('leads/{lead}/convert-to-student', [\App\Http\Controllers\LeadController::class, 'convertToStudent'])->name('leads.convert-to-student');
    Route::post('leads/{lead}/mark-as-lost', [\App\Http\Controllers\LeadController::class, 'markAsLost'])->name('leads.mark-as-lost');
    Route::get('leads/pending/follow-up', [\App\Http\Controllers\LeadController::class, 'pendingFollowUp'])->name('leads.pending-followup');
    
    // Lead analytics routes
    Route::prefix('leads/analytics')->name('leads.analytics.')->group(function () {
        Route::get('/', [\App\Http\Controllers\LeadAnalyticsController::class, 'index'])->name('index');
        Route::get('/data', [\App\Http\Controllers\LeadAnalyticsController::class, 'data'])->name('data');
        Route::get('/conversion-tracking', [\App\Http\Controllers\LeadAnalyticsController::class, 'conversionTracking'])->name('conversion-tracking');
        Route::get('/source-analysis', [\App\Http\Controllers\LeadAnalyticsController::class, 'sourceAnalysis'])->name('source-analysis');
        Route::get('/pipeline-forecast', [\App\Http\Controllers\LeadAnalyticsController::class, 'pipelineForecast'])->name('pipeline-forecast');
        Route::get('/export', [\App\Http\Controllers\LeadAnalyticsController::class, 'export'])->name('export');
    });

    // Study Material management routes
    Route::resource('study-materials', \App\Http\Controllers\StudyMaterialController::class);
    Route::get('study-materials/{material}/download', [\App\Http\Controllers\StudyMaterialController::class, 'download'])->name('study-materials.download');
    Route::get('study-materials/{material}/view', [\App\Http\Controllers\StudyMaterialController::class, 'view'])->name('study-materials.view');
    Route::get('study-materials/{material}/versions', [\App\Http\Controllers\StudyMaterialController::class, 'versions'])->name('study-materials.versions');
    Route::post('study-materials/{material}/restore/{version}', [\App\Http\Controllers\StudyMaterialController::class, 'restore'])->name('study-materials.restore');

    // User management routes
    Route::resource('users', \App\Http\Controllers\UserController::class);
    Route::patch('users/{user}/toggle-status', [\App\Http\Controllers\UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::post('users/bulk-assign-role', [\App\Http\Controllers\UserController::class, 'bulkAssignRole'])->name('users.bulk-assign-role');

    // Student Portal Routes (only for students)
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Student\StudentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/classes', [\App\Http\Controllers\Student\StudentPortalController::class, 'classes'])->name('classes');
        Route::get('/schedule', [\App\Http\Controllers\Student\StudentPortalController::class, 'schedule'])->name('schedule');
        Route::get('/attendance', [\App\Http\Controllers\Student\StudentPortalController::class, 'attendance'])->name('attendance');
        Route::get('/assignments', [\App\Http\Controllers\Student\StudentPortalController::class, 'assignments'])->name('assignments');
        Route::get('/assignment/{assignment}/submit', [\App\Http\Controllers\Student\AssignmentSubmissionController::class, 'create'])->name('assignment-submit.create');
        Route::post('/assignment/{assignment}/submit', [\App\Http\Controllers\Student\AssignmentSubmissionController::class, 'store'])->name('assignment-submit.store');
        Route::get('/submission/{submission}', [\App\Http\Controllers\Student\AssignmentSubmissionController::class, 'show'])->name('submission.show');
        Route::get('/submission/{submission}/attachment/{attachmentIndex}', [\App\Http\Controllers\Student\AssignmentSubmissionController::class, 'downloadAttachment'])->name('submission.download-attachment');
        
        // Test System Routes
        Route::prefix('tests')->name('tests.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Student\StudentTestController::class, 'index'])->name('index');
            Route::get('/{test}', [\App\Http\Controllers\Student\StudentTestController::class, 'show'])->name('show');
            Route::post('/{test}/start', [\App\Http\Controllers\Student\StudentTestController::class, 'start'])->name('start');
            Route::get('/{test}/{attempt}/take', [\App\Http\Controllers\Student\StudentTestController::class, 'take'])->name('take');
            Route::post('/{test}/{attempt}/save-answer', [\App\Http\Controllers\Student\StudentTestController::class, 'saveAnswer'])->name('save-answer');
            Route::post('/{test}/{attempt}/submit', [\App\Http\Controllers\Student\StudentTestController::class, 'submit'])->name('submit');
            Route::get('/{test}/{attempt}/result', [\App\Http\Controllers\Student\StudentTestController::class, 'result'])->name('result');
            Route::get('/{test}/{attempt}/review', [\App\Http\Controllers\Student\StudentTestController::class, 'review'])->name('review');
        });
        Route::get('/results', [\App\Http\Controllers\Student\StudentPortalController::class, 'results'])->name('results');
        Route::get('/study-materials', [\App\Http\Controllers\Student\StudentPortalController::class, 'studyMaterials'])->name('study-materials');
        Route::get('/doubts', [\App\Http\Controllers\Student\StudentPortalController::class, 'doubts'])->name('doubts');
        Route::post('/doubts', [\App\Http\Controllers\DoubtController::class, 'store'])->name('doubts.store');
        Route::get('/doubts/{doubt}', [\App\Http\Controllers\DoubtController::class, 'show'])->name('doubts.show');
        Route::delete('/doubts/{doubt}', [\App\Http\Controllers\DoubtController::class, 'destroy'])->name('doubts.destroy');
        
        // Unified Support Center
        Route::get('/support', [\App\Http\Controllers\Student\UnifiedSupportController::class, 'index'])->name('support.index');
        Route::post('/support/ticket', [\App\Http\Controllers\Student\StudentFeaturesController::class, 'storeTicket'])->name('support.ticket.store');
        Route::get('/fees', [\App\Http\Controllers\Student\StudentPortalController::class, 'fees'])->name('fees');
        
        // New Features
        Route::get('/certificates', [\App\Http\Controllers\Student\StudentFeaturesController::class, 'certificates'])->name('certificates');
        Route::get('/leaderboard', [\App\Http\Controllers\Student\StudentFeaturesController::class, 'leaderboard'])->name('leaderboard');
        Route::get('/helpdesk', [\App\Http\Controllers\Student\StudentFeaturesController::class, 'helpdesk'])->name('helpdesk');
        Route::get('/helpdesk/create', [\App\Http\Controllers\Student\StudentFeaturesController::class, 'createTicket'])->name('helpdesk.create');
        Route::post('/helpdesk', [\App\Http\Controllers\Student\StudentFeaturesController::class, 'storeTicket'])->name('helpdesk.store');
        Route::get('/referral', [\App\Http\Controllers\Student\StudentFeaturesController::class, 'referral'])->name('referral');

        // Analytics Routes
        Route::prefix('analytics')->name('analytics.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Student\StudentAnalyticsController::class, 'index'])->name('index');
            Route::get('/performance-trends', [\App\Http\Controllers\Student\StudentAnalyticsController::class, 'performanceTrends'])->name('performance-trends');
            Route::get('/subject-performance', [\App\Http\Controllers\Student\StudentAnalyticsController::class, 'subjectPerformance'])->name('subject-performance');
            Route::get('/attendance-analytics', [\App\Http\Controllers\Student\StudentAnalyticsController::class, 'attendanceAnalytics'])->name('attendance-analytics');
            Route::get('/improvement-suggestions', [\App\Http\Controllers\Student\StudentAnalyticsController::class, 'improvementSuggestions'])->name('improvement-suggestions');
            Route::get('/goal-tracking', [\App\Http\Controllers\Student\StudentAnalyticsController::class, 'goalTracking'])->name('goal-tracking');
        });

        // Payment Routes
        Route::prefix('payments')->name('payments.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Student\PaymentController::class, 'index'])->name('index');
            Route::get('/fee/{fee}', [\App\Http\Controllers\Student\PaymentController::class, 'create'])->name('create');
            Route::post('/fee/{fee}', [\App\Http\Controllers\Student\PaymentController::class, 'store'])->name('store');
            Route::get('/{payment}', [\App\Http\Controllers\Student\PaymentController::class, 'show'])->name('show');
            Route::get('/{payment}/receipt', [\App\Http\Controllers\Student\PaymentController::class, 'downloadReceipt'])->name('receipt');
            Route::get('/{payment}/retry', [\App\Http\Controllers\Student\PaymentController::class, 'retry'])->name('retry');
            Route::post('/success', [\App\Http\Controllers\Student\PaymentController::class, 'success'])->name('success');
            Route::get('/failure', [\App\Http\Controllers\Student\PaymentController::class, 'failure'])->name('failure');
        });
    });

    // Teacher Portal Routes (only for teachers)
    Route::middleware('role:teacher')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Teacher\TeacherDashboardController::class, 'index'])->name('dashboard');
        Route::get('/batches', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'batches'])->name('batches');
        Route::get('/schedule', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'schedule'])->name('schedule');
        // Route::get('/assignments', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'assignments'])->name('assignments'); // Removed - conflicts with assignment grading routes
        // Route::get('/tests', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'tests'])->name('tests'); // Removed - conflicts with test management routes
        Route::get('/study-materials', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'studyMaterials'])->name('study-materials');
        Route::get('/lesson-planner', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'lessonPlanner'])->name('lesson-planner');
        Route::get('/syllabus-tracking', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'syllabusTracking'])->name('syllabus-tracking');
        Route::get('/class-notes', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'classNotes'])->name('class-notes');
        Route::get('/student-progress', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'studentProgress'])->name('student-progress');
        Route::get('/test-analysis', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'testAnalysis'])->name('test-analysis');
        Route::get('/attendance-insights', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'attendanceInsights'])->name('attendance-insights');
        Route::get('/announcements', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'announcements'])->name('announcements');
        Route::get('/messages', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'messages'])->name('messages');
        Route::get('/doubts', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'doubts'])->name('doubts');
        Route::post('/doubts/{doubt}/answer', [\App\Http\Controllers\DoubtController::class, 'answer'])->name('doubts.answer');
        Route::get('/certificates', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'certificates'])->name('certificates');

        // Leave Request Routes
        Route::prefix('leave-request')->name('leave-request.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Teacher\TeacherLeaveController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Teacher\TeacherLeaveController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Teacher\TeacherLeaveController::class, 'store'])->name('store');
            Route::get('/{leave}', [\App\Http\Controllers\Teacher\TeacherLeaveController::class, 'show'])->name('show');
            Route::get('/{leave}/edit', [\App\Http\Controllers\Teacher\TeacherLeaveController::class, 'edit'])->name('edit');
            Route::put('/{leave}', [\App\Http\Controllers\Teacher\TeacherLeaveController::class, 'update'])->name('update');
            Route::delete('/{leave}', [\App\Http\Controllers\Teacher\TeacherLeaveController::class, 'cancel'])->name('cancel');
        });

        // Availability Route
        Route::get('/availability', [\App\Http\Controllers\Teacher\TeacherLeaveController::class, 'availability'])->name('availability');

        // Attendance Routes
        Route::prefix('attendance')->name('attendance.')->group(function () {
            Route::get('/todays-classes', [\App\Http\Controllers\Teacher\AttendanceController::class, 'todaysClasses'])->name('todays-classes');
            Route::get('/{batch}/mark', [\App\Http\Controllers\Teacher\AttendanceController::class, 'markAttendance'])->name('mark');
            Route::post('/{batch}/store', [\App\Http\Controllers\Teacher\AttendanceController::class, 'storeAttendance'])->name('store');
            Route::get('/{batch}/history', [\App\Http\Controllers\Teacher\AttendanceController::class, 'history'])->name('history');
            Route::get('/{batch}/{date}/edit', [\App\Http\Controllers\Teacher\AttendanceController::class, 'editAttendance'])->name('edit');
            Route::put('/{batch}/{date}/update', [\App\Http\Controllers\Teacher\AttendanceController::class, 'updateAttendance'])->name('update');
            Route::get('/{batch}/student/{student}/stats', [\App\Http\Controllers\Teacher\AttendanceController::class, 'studentStats'])->name('student-stats');
        });

        // Assignment Grading Routes
        Route::prefix('assignments')->name('assignments.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Teacher\AssignmentGradingController::class, 'index'])->name('index');
            Route::get('/{assignment}/submissions', [\App\Http\Controllers\Teacher\AssignmentGradingController::class, 'submissions'])->name('submissions');
            Route::get('/{submission}/grade', [\App\Http\Controllers\Teacher\AssignmentGradingController::class, 'grade'])->name('grade');
            Route::post('/{submission}/grade', [\App\Http\Controllers\Teacher\AssignmentGradingController::class, 'storeGrade'])->name('store-grade');
            Route::put('/{submission}/grade', [\App\Http\Controllers\Teacher\AssignmentGradingController::class, 'updateGrade'])->name('update-grade');
            Route::post('/{assignment}/publish-grades', [\App\Http\Controllers\Teacher\AssignmentGradingController::class, 'publishGrades'])->name('publish-grades');
            Route::get('/statistics', [\App\Http\Controllers\Teacher\AssignmentGradingController::class, 'statistics'])->name('statistics');
        });

        // Analytics Routes
        Route::prefix('analytics')->name('analytics.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Teacher\TeacherAnalyticsController::class, 'index'])->name('index');
            Route::get('/performance-trends', [\App\Http\Controllers\Teacher\TeacherAnalyticsController::class, 'performanceTrends'])->name('performance-trends');
            Route::get('/grade-distribution', [\App\Http\Controllers\Teacher\TeacherAnalyticsController::class, 'gradeDistribution'])->name('grade-distribution');
            Route::get('/class-comparison', [\App\Http\Controllers\Teacher\TeacherAnalyticsController::class, 'classComparison'])->name('class-comparison');
            Route::get('/student-performance', [\App\Http\Controllers\Teacher\TeacherAnalyticsController::class, 'studentPerformance'])->name('student-performance');
        });

        // Question Bank Routes
        Route::prefix('question-bank')->name('question-bank.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Teacher\QuestionBankController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Teacher\QuestionBankController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Teacher\QuestionBankController::class, 'store'])->name('store');
            Route::get('/{questionBank}', [\App\Http\Controllers\Teacher\QuestionBankController::class, 'show'])->name('show');
            Route::get('/{questionBank}/edit', [\App\Http\Controllers\Teacher\QuestionBankController::class, 'edit'])->name('edit');
            Route::put('/{questionBank}', [\App\Http\Controllers\Teacher\QuestionBankController::class, 'update'])->name('update');
            Route::delete('/{questionBank}', [\App\Http\Controllers\Teacher\QuestionBankController::class, 'destroy'])->name('destroy');
            Route::patch('/{questionBank}/toggle-status', [\App\Http\Controllers\Teacher\QuestionBankController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/import', [\App\Http\Controllers\Teacher\QuestionBankController::class, 'import'])->name('import');
            Route::get('/export', [\App\Http\Controllers\Teacher\QuestionBankController::class, 'export'])->name('export');
            Route::get('/questions-for-test', [\App\Http\Controllers\Teacher\QuestionBankController::class, 'getQuestionsForTest'])->name('questions-for-test');
        });

        // Test Management Routes
        Route::prefix('tests')->name('tests.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Teacher\TestController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Teacher\TestController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Teacher\TestController::class, 'store'])->name('store');
            Route::get('/{test}', [\App\Http\Controllers\Teacher\TestController::class, 'show'])->name('show');
            Route::get('/{test}/edit', [\App\Http\Controllers\Teacher\TestController::class, 'edit'])->name('edit');
            Route::put('/{test}', [\App\Http\Controllers\Teacher\TestController::class, 'update'])->name('update');
            Route::delete('/{test}', [\App\Http\Controllers\Teacher\TestController::class, 'destroy'])->name('destroy');
            Route::patch('/{test}/publish', [\App\Http\Controllers\Teacher\TestController::class, 'publish'])->name('publish');
            Route::patch('/{test}/unpublish', [\App\Http\Controllers\Teacher\TestController::class, 'unpublish'])->name('unpublish');
            Route::get('/{test}/results', [\App\Http\Controllers\Teacher\TestController::class, 'results'])->name('results');
            Route::get('/{test}/duplicate', [\App\Http\Controllers\Teacher\TestController::class, 'duplicate'])->name('duplicate');
            Route::get('/attempt/{attempt}/grade', [\App\Http\Controllers\Teacher\TestController::class, 'gradeAttempt'])->name('grade-attempt');
            Route::put('/attempt/{attempt}/grade', [\App\Http\Controllers\Teacher\TestController::class, 'updateGrade'])->name('update-grade');
        });
    });

    // Admin Portal Routes (only for admin/owner)
    Route::middleware('role:admin|owner')->prefix('admin')->name('admin.')->group(function () {
        // Dashboard
        Route::get('/', [\App\Http\Controllers\Admin\AdminPortalController::class, 'dashboard'])->name('dashboard');

        // User Management
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/students', [\App\Http\Controllers\Admin\AdminPortalController::class, 'students'])->name('students');
            Route::get('/teachers', [\App\Http\Controllers\Admin\AdminPortalController::class, 'teachers'])->name('teachers');
            Route::get('/roles-permissions', [\App\Http\Controllers\Admin\AdminPortalController::class, 'rolesPermissions'])->name('roles-permissions');
        });

        // Academic Management
        Route::prefix('academic')->name('academic.')->group(function () {
            Route::get('/courses', [\App\Http\Controllers\Admin\AdminPortalController::class, 'courses'])->name('courses');
            Route::get('/subjects', [\App\Http\Controllers\Admin\AdminPortalController::class, 'subjects'])->name('subjects');
            Route::get('/batches', [\App\Http\Controllers\Admin\AdminPortalController::class, 'batches'])->name('batches');
            Route::get('/batch-timetable', [\App\Http\Controllers\Admin\AdminPortalController::class, 'batchTimetable'])->name('batch-timetable');
            Route::get('/assign-teachers', [\App\Http\Controllers\Admin\AdminPortalController::class, 'assignTeachers'])->name('assign-teachers');
        });

        // Enrollment Management
        Route::resource('enrollments', \App\Http\Controllers\EnrollmentController::class);
        Route::get('enrollments/bulk-enroll-form', [\App\Http\Controllers\EnrollmentController::class, 'bulkEnrollForm'])->name('enrollments.bulk-enroll-form');
        Route::post('enrollments/bulk-enroll', [\App\Http\Controllers\EnrollmentController::class, 'bulkEnroll'])->name('enrollments.bulk-enroll');

        // Batch Assignment
        Route::resource('batch-assignments', \App\Http\Controllers\BatchAssignmentController::class, ['except' => ['create', 'store']]);
        Route::get('batch-assignments/{teacher}/batches', [\App\Http\Controllers\BatchAssignmentController::class, 'teacherBatches'])->name('batch-assignments.teacher-batches');

        // Attendance Management
        Route::prefix('attendance')->name('attendance.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\AttendanceController::class, 'index'])->name('index');
            Route::get('/student', [\App\Http\Controllers\Admin\AttendanceController::class, 'studentAttendance'])->name('student');
            Route::get('/teacher', [\App\Http\Controllers\Admin\AdminPortalController::class, 'teacherAttendance'])->name('teacher');
            Route::get('/reports', [\App\Http\Controllers\Admin\AttendanceController::class, 'reports'])->name('reports');
            Route::get('/corrections', [\App\Http\Controllers\Admin\AttendanceController::class, 'corrections'])->name('corrections');
            Route::post('/corrections', [\App\Http\Controllers\Admin\AttendanceController::class, 'updateCorrections'])->name('corrections.update');
            Route::get('/student/{student}/details', [\App\Http\Controllers\Admin\AttendanceController::class, 'studentDetails'])->name('student-details');
            Route::get('/export', [\App\Http\Controllers\Admin\AttendanceController::class, 'exportReport'])->name('export');
        });

        // Assignments & Tests
        Route::prefix('assignments')->name('assignments.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\AdminPortalController::class, 'assignments'])->name('index');
        });

        Route::prefix('tests')->name('tests.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\AdminPortalController::class, 'tests'])->name('index');
            Route::get('/results-publishing', [\App\Http\Controllers\Admin\AdminPortalController::class, 'resultsPublishing'])->name('results-publishing');
        });

        // Content Management
        Route::prefix('content')->name('content.')->group(function () {
            Route::get('/study-materials', [\App\Http\Controllers\Admin\AdminPortalController::class, 'studyMaterials'])->name('study-materials');
        });

        // Fees & Payments
        Route::prefix('fees')->name('fees.')->group(function () {
            Route::get('/fee-plans', [\App\Http\Controllers\Admin\AdminPortalController::class, 'feePlans'])->name('fee-plans');
            Route::get('/collection', [\App\Http\Controllers\Admin\AdminPortalController::class, 'feeCollection'])->name('collection');
            Route::get('/discounts', [\App\Http\Controllers\Admin\AdminPortalController::class, 'discounts'])->name('discounts');
            Route::get('/receipts', [\App\Http\Controllers\Admin\AdminPortalController::class, 'receipts'])->name('receipts');
        });

        // Communication
        Route::prefix('communication')->name('communication.')->group(function () {
            Route::get('/announcements', [\App\Http\Controllers\Admin\AdminPortalController::class, 'announcements'])->name('announcements');
            Route::get('/notification-templates', [\App\Http\Controllers\Admin\AdminPortalController::class, 'notificationTemplates'])->name('notification-templates');
        });

        // Messages (Admin only)
        Route::resource('messages', \App\Http\Controllers\MessageController::class);
        Route::post('/messages/{message}/send', [\App\Http\Controllers\MessageController::class, 'send'])->name('messages.send');
        Route::post('/messages/{message}/retry', [\App\Http\Controllers\MessageController::class, 'retry'])->name('messages.retry');
        Route::post('/messages/recipients', [\App\Http\Controllers\MessageController::class, 'getRecipients'])->name('messages.recipients');
        Route::get('/messages/{message}/tracking', [\App\Http\Controllers\MessageController::class, 'tracking'])->name('messages.tracking');

        // Notification Settings
        Route::prefix('notification-settings')->name('notification-settings.')->group(function () {
            Route::get('/', [\App\Http\Controllers\NotificationSettingsController::class, 'index'])->name('index');
            Route::post('/test', [\App\Http\Controllers\NotificationSettingsController::class, 'testConnection'])->name('test');
            Route::post('/send-test', [\App\Http\Controllers\NotificationSettingsController::class, 'sendTestMessage'])->name('send-test');
            Route::get('/stats', [\App\Http\Controllers\NotificationSettingsController::class, 'getDeliveryStats'])->name('stats');
        });

        // Reports & Analytics
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/attendance', [\App\Http\Controllers\Admin\AdminPortalController::class, 'reportAttendance'])->name('attendance');
            Route::get('/fees', [\App\Http\Controllers\Admin\AdminPortalController::class, 'reportFees'])->name('fees');
            Route::get('/test-performance', [\App\Http\Controllers\Admin\AdminPortalController::class, 'reportTestPerformance'])->name('test-performance');
            Route::get('/engagement', [\App\Http\Controllers\Admin\AdminPortalController::class, 'reportEngagement'])->name('engagement');
        });

        // Settings
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/institute-profile', [\App\Http\Controllers\Admin\AdminPortalController::class, 'instituteProfile'])->name('institute-profile');
            Route::get('/branches', [\App\Http\Controllers\Admin\AdminPortalController::class, 'branches'])->name('branches');
            Route::get('/academic-year', [\App\Http\Controllers\Admin\AdminPortalController::class, 'academicYear'])->name('academic-year');
            Route::get('/holidays', [\App\Http\Controllers\Admin\AdminPortalController::class, 'holidays'])->name('holidays');
            Route::get('/working-hours', [\App\Http\Controllers\Admin\AdminPortalController::class, 'workingHours'])->name('working-hours');
            Route::get('/theme-branding', [\App\Http\Controllers\Admin\AdminPortalController::class, 'themeBranding'])->name('theme-branding');
            Route::get('/integrations', [\App\Http\Controllers\Admin\AdminPortalController::class, 'integrations'])->name('integrations');
        });

        // Support & Audit
        Route::prefix('support')->name('support.')->group(function () {
            Route::get('/helpdesk', [\App\Http\Controllers\Admin\AdminPortalController::class, 'helpdesk'])->name('helpdesk');
        });

        // Excel Import Routes
        Route::prefix('imports')->name('imports.')->group(function () {
            Route::get('/', [\App\Http\Controllers\ExcelImportController::class, 'index'])->name('index');
            Route::post('/preview', [\App\Http\Controllers\ExcelImportController::class, 'preview'])->name('preview');
            Route::post('/students', [\App\Http\Controllers\ExcelImportController::class, 'importStudents'])->name('students');
            Route::post('/batches', [\App\Http\Controllers\ExcelImportController::class, 'importBatches'])->name('batches');
            Route::post('/fees', [\App\Http\Controllers\ExcelImportController::class, 'importFees'])->name('fees');
            Route::get('/sample', [\App\Http\Controllers\ExcelImportController::class, 'downloadSample'])->name('sample');
            Route::get('/headers', [\App\Http\Controllers\ExcelImportController::class, 'getHeaders'])->name('headers');
            Route::post('/cleanup', [\App\Http\Controllers\ExcelImportController::class, 'cleanup'])->name('cleanup');
        });

        Route::prefix('audit')->name('audit.')->group(function () {
            Route::get('/logs', [\App\Http\Controllers\Admin\AdminPortalController::class, 'auditLogs'])->name('logs');
        });
    });

    // Onboarding Routes (accessible to admin/owner)
    Route::middleware(['auth', 'branch.scope', 'role:admin|owner'])->prefix('onboarding')->name('onboarding.')->group(function () {
        Route::get('/', [\App\Http\Controllers\OnboardingController::class, 'index'])->name('index');
        Route::get('/step1', [\App\Http\Controllers\OnboardingController::class, 'step1'])->name('step1');
        Route::post('/step1', [\App\Http\Controllers\OnboardingController::class, 'processStep1'])->name('process-step1');
        Route::get('/step2', [\App\Http\Controllers\OnboardingController::class, 'step2'])->name('step2');
        Route::post('/step2', [\App\Http\Controllers\OnboardingController::class, 'processStep2'])->name('process-step2');
        Route::get('/step3', [\App\Http\Controllers\OnboardingController::class, 'step3'])->name('step3');
        Route::post('/step3', [\App\Http\Controllers\OnboardingController::class, 'processStep3'])->name('process-step3');
        Route::get('/step4', [\App\Http\Controllers\OnboardingController::class, 'step4'])->name('step4');
        Route::post('/complete', [\App\Http\Controllers\OnboardingController::class, 'complete'])->name('complete');
        Route::get('/skip', [\App\Http\Controllers\OnboardingController::class, 'skip'])->name('skip');
    });

    // Message History Routes (accessible to all authenticated users)
    Route::middleware(['auth', 'branch.scope'])->group(function () {
        Route::get('/messages-history', [\App\Http\Controllers\MessageController::class, 'history'])->name('messages.history');
        Route::post('/messages/{message}/mark-read', [\App\Http\Controllers\MessageController::class, 'markAsRead'])->name('messages.mark-read');
    });

    // Owner Portal Routes (only for owner)
    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        // Dashboard - Health-focused
        Route::get('/', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'dashboard'])->name('dashboard');
        
        // REVENUE & FINANCE - Money clarity, not accounting noise
        Route::prefix('revenue')->name('revenue.')->group(function () {
            Route::get('/fee-overview', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'feeOverview'])->name('fee-overview');
            Route::get('/forecast', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'revenueForecast'])->name('forecast');
            Route::get('/defaulters', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'feeDefaulters'])->name('defaulters');
            Route::get('/discounts-waivers', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'discountsWaivers'])->name('discounts-waivers');
            Route::get('/payment-modes', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'paymentModesSplit'])->name('payment-modes');
        });
        
        // STUDENTS - Visibility + churn prevention
        Route::prefix('students')->name('students.')->group(function () {
            Route::get('/all-students', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'allStudents'])->name('all-students');
            Route::get('/churn-risk', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'churnRiskList'])->name('churn-risk');
            Route::get('/attendance-trends', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'attendanceTrends'])->name('attendance-trends');
            Route::get('/academic-progress', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'academicProgress'])->name('academic-progress');
            Route::get('/{student}/timeline', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'studentTimeline'])->name('timeline');
        });
        
        // BATCHES & OPERATIONS - Capacity + utilization control
        Route::prefix('batches')->name('batches.')->group(function () {
            Route::get('/batch-health', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'batchHealth'])->name('batch-health');
            Route::get('/capacity', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'batchCapacity'])->name('capacity');
            Route::get('/timetable', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'timetable'])->name('timetable');
            Route::get('/comparison', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'batchComparison'])->name('comparison');
        });
        
        // TEACHERS - Reduce dependency risk
        Route::prefix('teachers')->name('teachers.')->group(function () {
            Route::get('/overview', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'teacherOverview'])->name('overview');
            Route::get('/dependency', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'teacherDependency'])->name('dependency');
            Route::get('/effectiveness', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'teacherEffectiveness'])->name('effectiveness');
            Route::get('/risk-alerts', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'teacherRiskAlerts'])->name('risk-alerts');
            Route::get('/content-coverage', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'contentCoverage'])->name('content-coverage');
        });
        
        // ENQUIRIES & ADMISSIONS - Growth visibility
        Route::prefix('enquiries')->name('enquiries.')->group(function () {
            Route::get('/leads-inbox', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'leadsInbox'])->name('leads-inbox');
            Route::get('/conversion-funnel', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'conversionFunnel'])->name('conversion-funnel');
            Route::get('/counsellor-performance', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'counsellorPerformance'])->name('counsellor-performance');
            Route::get('/source-roi', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'sourceROI'])->name('source-roi');
        });
        
        // COMMUNICATION - Controlled, logged communication
        Route::prefix('communication')->name('communication.')->group(function () {
            Route::get('/broadcasts', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'broadcasts'])->name('broadcasts');
            Route::get('/automated-messages', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'automatedMessages'])->name('automated-messages');
            Route::get('/parent-communication-log', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'parentCommunicationLog'])->name('parent-communication-log');
            Route::get('/escalations', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'escalations'])->name('escalations');
        });
        
        // REPORTS & ANALYTICS - Monthly/quarterly review
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/monthly-business', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'monthlyBusinessReport'])->name('monthly-business');
            Route::get('/batch-performance', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'batchPerformanceReport'])->name('batch-performance');
            Route::get('/teacher-performance', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'teacherPerformanceReport'])->name('teacher-performance');
            Route::get('/student-progress', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'studentProgressReport'])->name('student-progress');
            Route::get('/custom-exports', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'customExports'])->name('custom-exports');
        });
        
        // SETTINGS & CONTROL - Ownership & governance
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/institute-settings', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'instituteSettings'])->name('institute-settings');
            Route::get('/roles-permissions', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'rolesPermissions'])->name('roles-permissions');
            Route::get('/automation-rules', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'automationRules'])->name('automation-rules');
            Route::get('/integrations', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'integrations'])->name('integrations');
        });
        
        // AUTOMATION SYSTEM - Intelligent automation management
        Route::prefix('automation')->name('automation.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Owner\AutomationController::class, 'index'])->name('index');
            Route::get('/rules', [\App\Http\Controllers\Owner\AutomationController::class, 'rules'])->name('rules');
            Route::get('/summaries', [\App\Http\Controllers\Owner\AutomationController::class, 'summaries'])->name('summaries');
            Route::post('/generate-summary', [\App\Http\Controllers\Owner\AutomationController::class, 'generateSummary'])->name('generate-summary');
            Route::patch('/rules/{rule}/toggle', [\App\Http\Controllers\Owner\AutomationController::class, 'toggleRule'])->name('rules.toggle');
            Route::get('/statistics', [\App\Http\Controllers\Owner\AutomationController::class, 'statistics'])->name('statistics');
        });
        
        // AUDIT & HISTORY - Trust & accountability
        Route::prefix('audit')->name('audit.')->group(function () {
            Route::get('/activity-log', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'activityLog'])->name('activity-log');
            Route::get('/fee-edits-history', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'feeEditsHistory'])->name('fee-edits-history');
            Route::get('/discount-approval-trail', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'discountApprovalTrail'])->name('discount-approval-trail');
            Route::get('/data-changes-log', [\App\Http\Controllers\Owner\OwnerHealthController::class, 'dataChangesLog'])->name('data-changes-log');
        });

        // Legacy Dashboard (keep for backward compatibility)
        Route::get('/legacy-dashboard', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'dashboard'])->name('legacy-dashboard');

        // Business Overview
        Route::prefix('business')->name('business.')->group(function () {
            Route::get('/revenue-analytics', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'revenueAnalytics'])->name('revenue-analytics');
            Route::get('/collection-summary', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'collectionSummary'])->name('collection-summary');
            Route::get('/due-tracking', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'dueTracking'])->name('due-tracking');
        });

        // Branch Management
        Route::prefix('branches')->name('branches.')->group(function () {
            Route::get('/list', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'branches'])->name('list');
            Route::get('/performance', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'branchPerformance'])->name('performance');
            Route::get('/edit', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'editBranch'])->name('edit');
            Route::get('/assign-admin', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'assignAdmin'])->name('assign-admin');
        });

        // Users & Roles
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/admins', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'admins'])->name('admins');
            Route::get('/teachers', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'teachers'])->name('teachers');
            Route::get('/students', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'students'])->name('students');
            Route::get('/permissions-overview', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'permissionsOverview'])->name('permissions-overview');
        });

        // Academic Insights
        Route::prefix('academic')->name('academic.')->group(function () {
            Route::get('/batch-performance', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'batchPerformance'])->name('batch-performance');
            Route::get('/subject-performance', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'subjectPerformance'])->name('subject-performance');
            Route::get('/test-success-rate', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'testSuccessRate'])->name('test-success-rate');
            Route::get('/inactive-students', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'inactiveStudents'])->name('inactive-students');
        });

        // Fees & Payments
        Route::prefix('fees')->name('fees.')->group(function () {
            Route::get('/collections-report', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'collectionsReport'])->name('collections-report');
            Route::get('/pending-dues', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'pendingDues'])->name('pending-dues');
            Route::get('/discount-approvals', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'discountApprovals'])->name('discount-approvals');
            Route::get('/refund-approvals', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'refundApprovals'])->name('refund-approvals');
        });

        // Attendance Management
        Route::prefix('attendance')->name('attendance.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Owner\AttendanceController::class, 'index'])->name('index');
            Route::get('/reports', [\App\Http\Controllers\Owner\AttendanceController::class, 'reports'])->name('reports');
            Route::get('/branch-analytics', [\App\Http\Controllers\Owner\AttendanceController::class, 'branchAnalytics'])->name('branch-analytics');
            Route::get('/teacher-performance', [\App\Http\Controllers\Owner\AttendanceController::class, 'teacherPerformance'])->name('teacher-performance');
            Route::get('/thresholds', [\App\Http\Controllers\Owner\AttendanceController::class, 'thresholds'])->name('thresholds');
            Route::post('/thresholds', [\App\Http\Controllers\Owner\AttendanceController::class, 'updateThresholds'])->name('thresholds.update');
            Route::get('/export', [\App\Http\Controllers\Owner\AttendanceController::class, 'exportReport'])->name('export');
        });

        // Teacher Performance
        Route::prefix('teacher-performance')->name('teacher-performance.')->group(function () {
            Route::get('/attendance', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'teacherAttendance'])->name('attendance');
            Route::get('/class-completion', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'classCompletionRate'])->name('class-completion');
            Route::get('/student-feedback', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'studentFeedback'])->name('student-feedback');
            Route::get('/substitute-patterns', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'substitutePatterns'])->name('substitute-patterns');
        });

        // Admissions & Leads
        Route::prefix('admissions')->name('admissions.')->group(function () {
            Route::get('/new-inquiries', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'newInquiries'])->name('new-inquiries');
            Route::get('/lead-pipeline', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'leadPipeline'])->name('lead-pipeline');
            Route::get('/follow-up-tracking', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'followUpTracking'])->name('follow-up-tracking');
            Route::get('/conversion-report', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'conversionReport'])->name('conversion-report');
        });

        // Communication & Branding
        Route::prefix('communication')->name('communication.')->group(function () {
            Route::get('/global-announcements', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'globalAnnouncements'])->name('global-announcements');
            Route::get('/reports-summary', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'reportsSummary'])->name('reports-summary');
            Route::get('/institute-branding', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'instituteBranding'])->name('institute-branding');
        });

        // Reports
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/export', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'exportReports'])->name('export');
            Route::get('/student', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'studentReport'])->name('student');
            Route::get('/fee', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'feeReport'])->name('fee');
            Route::get('/attendance', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'attendanceReport'])->name('attendance');
            Route::get('/test-analytics', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'testAnalyticsReport'])->name('test-analytics');
        });

        // System Settings
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/academic-year-setup', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'academicYearSetup'])->name('academic-year-setup');
            Route::get('/fee-templates', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'feeTemplates'])->name('fee-templates');
            Route::get('/payment-gateway', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'paymentGateway'])->name('payment-gateway');
            Route::get('/communication-integration', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'communicationIntegration'])->name('communication-integration');
            Route::get('/audit-settings', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'auditSettings'])->name('audit-settings');
        });

        // Audit & Security
        Route::prefix('audit')->name('audit.')->group(function () {
            Route::get('/login-history', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'loginHistory'])->name('login-history');
            Route::get('/critical-changes-log', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'criticalChangesLog'])->name('critical-changes-log');
            Route::get('/fee-edits-approvals', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'feeEditsApprovals'])->name('fee-edits-approvals');
            Route::get('/data-backup', [\App\Http\Controllers\Owner\OwnerPortalController::class, 'dataBackup'])->name('data-backup');
        });
    });
});

// WhatsApp Webhook Routes (outside auth middleware for webhook access)
Route::prefix('webhooks')->name('webhooks.')->group(function () {
    Route::get('/whatsapp', [\App\Http\Controllers\WhatsAppWebhookController::class, 'verify'])->name('whatsapp.verify');
    Route::post('/whatsapp', [\App\Http\Controllers\WhatsAppWebhookController::class, 'handle'])->name('whatsapp.handle');
});
