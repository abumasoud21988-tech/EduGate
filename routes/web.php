<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CollegeController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\CourseSectionController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\FeeController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentBlockController;
use App\Http\Controllers\EnrollmentImportController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Instructor\AnnouncementController;
use App\Http\Controllers\Instructor\AssignmentController;
use App\Http\Controllers\Instructor\AttendanceController;
use App\Http\Controllers\Instructor\ExamController;
use App\Http\Controllers\Instructor\GradebookController;
use App\Http\Controllers\Instructor\InstructorController;
use App\Http\Controllers\Instructor\LectureController;
use App\Http\Controllers\Instructor\QuestionBankController;
use App\Http\Controllers\Instructor\TimetableController as InstructorTimetableController;
use App\Http\Controllers\Student\AssignmentSubmissionController;
use App\Http\Controllers\Student\ExamAttemptController;
use App\Http\Controllers\Student\LectureProgressController;
use App\Http\Controllers\Student\StudentController;
use App\Http\Controllers\Supervisor\SupervisorController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TranscriptController;
use App\Http\Controllers\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

// استعادة كلمة المرور (للضيوف فقط)
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'subscription'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // صفحة انتهاء الاشتراك — تُعرض للمستخدم عند انتهاء اشتراك كليته
    Route::get('/subscription-expired', fn () => view('subscription-expired'))->name('subscription.expired');

    // إنهاء معاينة الأدمن والعودة إلى حسابه — خارج مجموعة role:admin لأن الجلسة أثناء
    // المعاينة تكون بحساب المستخدم المستهدف (طالب/مشرف/دكتور) وليس بحساب الأدمن.
    Route::post('/admin/impersonate/stop', [ImpersonationController::class, 'stop'])->name('admin.impersonate.stop');

    // التقويم والمواعيد — روتات مشتركة لكل الأدوار
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');

    // الجدول الأسبوعي — روت مشترك لكل الأدوار، والنطاق حسب الدور
    Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable.index');

    // الإشعارات — روت مشترك لكل الأدوار (التطبيق 4: قائمة + تحديد كمقروء)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // الملف الشخصي والصورة الشخصية (التطبيق 2: رفع آمن)
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'deleteAvatar'])->name('profile.avatar.delete');

    // المزامنة الأوفلاين — توكن Sanctum لصفحة الويب + لوحة حالة المزامنة
    Route::get('/offline-token', [SyncController::class, 'offlineToken'])->name('offline-token');
    Route::get('/sync-status', fn () => view('sync-status'))->name('sync-status');
    Route::post('/calendar/personal', [CalendarController::class, 'storePersonal'])->name('calendar.personal.store');
    Route::post('/calendar/section-events', [CalendarController::class, 'storeSection'])->name('calendar.section.store');
    Route::get('/calendar/events/{event}/edit', [CalendarController::class, 'edit'])->name('calendar.events.edit');
    Route::put('/calendar/events/{event}', [CalendarController::class, 'update'])->name('calendar.events.update');
    Route::delete('/calendar/events/{event}', [CalendarController::class, 'destroy'])->name('calendar.events.destroy');

    // عرض شعبة (السياسة تمنع الطالب غير المسجل)
    Route::get('/sections/{section}', [StudentController::class, 'showSection'])->name('sections.show');

    // المنتدى — روتات مشتركة لكل الأدوار، وسياسة view على الشعبة هي التي تحدد الصلاحية
    Route::get('/forum', [ForumController::class, 'mySections'])->name('forum.my');
    Route::get('/sections/{section}/forum', [ForumController::class, 'index'])->name('forum.index');
    Route::get('/sections/{section}/forum/create', [ForumController::class, 'create'])->name('forum.create');
    Route::post('/sections/{section}/forum', [ForumController::class, 'store'])->name('forum.store');
    Route::get('/sections/{section}/forum/{topic}', [ForumController::class, 'show'])->name('forum.show');
    Route::get('/sections/{section}/forum/{topic}/edit', [ForumController::class, 'edit'])->name('forum.edit');
    Route::put('/sections/{section}/forum/{topic}', [ForumController::class, 'update'])->name('forum.update');
    Route::delete('/sections/{section}/forum/{topic}', [ForumController::class, 'destroy'])->name('forum.destroy');
    Route::post('/sections/{section}/forum/{topic}/posts', [ForumController::class, 'storePost'])->name('forum.posts.store');
    Route::get('/sections/{section}/forum/{topic}/posts/{post}/edit', [ForumController::class, 'editPost'])->name('forum.posts.edit');
    Route::put('/sections/{section}/forum/{topic}/posts/{post}', [ForumController::class, 'updatePost'])->name('forum.posts.update');
    Route::delete('/sections/{section}/forum/{topic}/posts/{post}', [ForumController::class, 'destroyPost'])->name('forum.posts.destroy');
    Route::post('/sections/{section}/forum/{topic}/pin', [ForumController::class, 'togglePin'])->name('forum.pin');
    Route::post('/sections/{section}/forum/{topic}/lock', [ForumController::class, 'toggleLock'])->name('forum.lock');

    // المراسلة بين المستخدمين — رسائل مباشرة 1-1 داخل المنصة (بلا بريد إلكتروني)
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/create', [MessageController::class, 'create'])->name('messages.create');
    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::get('/messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}', [MessageController::class, 'reply'])->name('messages.reply');

    // استيراد الطلاب والتسجيل من Excel/CSV — مدير النظام والمشرف الأكاديمي (النطاق يُفرض في المتحكم)
    Route::middleware('role:admin,supervisor')->prefix('import')->name('import.')->group(function () {
        Route::get('/', [EnrollmentImportController::class, 'create'])->name('create');
        Route::post('/preview', [EnrollmentImportController::class, 'preview'])->name('preview');
        Route::post('/confirm', [EnrollmentImportController::class, 'confirm'])->name('confirm');
        Route::post('/cancel', [EnrollmentImportController::class, 'cancel'])->name('cancel');
        Route::get('/template.csv', [EnrollmentImportController::class, 'templateCsv'])->name('template.csv');
        Route::get('/template.xlsx', [EnrollmentImportController::class, 'templateXlsx'])->name('template.xlsx');
    });

    // عرض واجب: روت مشترك لكل الأدوار، والسياسة (view على الشعبة) هي التي تحدد الصلاحية
    // (كان سابقاً داخل مجموعة الدكتور فقط، فكان الطالب يُرفض 403 عند الضغط على الواجب)
    Route::get('/sections/{section}/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');

    // تنزيل ملف محاضرة: روت مشترك لكل الأدوار، وسياسة view على المحاضرة هي التي تحدد الصلاحية
    // (الطالب المسجل في الشعبة والمحاضرة منشورة يحق له التنزيل؛ كان سابقاً داخل مجموعة الدكتور فقط فكان الطالب يُرفض 403)
    Route::get('/lectures/{lecture}/files/{file}/download', [LectureController::class, 'downloadFile'])->name('instructor.lectures.files.download');

    // الإدارة — مدير النظام فقط
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        // اشتراك المنصة كاملة — مالك المنصة فقط (الصلاحية تُفرض في المتحكم)
        Route::get('/subscription', [\App\Http\Controllers\Admin\SubscriptionController::class, 'show'])->name('subscription');
        Route::put('/subscription', [\App\Http\Controllers\Admin\SubscriptionController::class, 'update'])->name('subscription.update');
        // معاينة واجهات الأدوار — تصفح المنصة كما يراها الطالب أو المشرف أو الدكتور
        Route::get('/preview', [ImpersonationController::class, 'index'])->name('preview');
        Route::post('/impersonate/{user}', [ImpersonationController::class, 'start'])->name('impersonate.start');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::get('/users/export', [AdminController::class, 'exportUsers'])->name('users.export');
        Route::get('/users/create', [AdminController::class, 'createUser'])->name('users.create');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::post('/users/{user}/toggle', [AdminController::class, 'toggleUser'])->name('users.toggle');
        Route::get('/users/{student}/transcript', [TranscriptController::class, 'admin'])->name('students.transcript');
        Route::get('/users/{student}/transcript/print', [TranscriptController::class, 'adminPrint'])->name('students.transcript.print');
        Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
        // الرسوم والدفع — تسجيل يدوي للرسوم والدفعات (بلا بوابة دفع إلكتروني)
        Route::get('/fees', [FeeController::class, 'index'])->name('fees.index');
        Route::get('/fees/{student}', [FeeController::class, 'show'])->name('fees.show');
        Route::get('/fees/{student}/charges/create', [FeeController::class, 'createCharge'])->name('fees.charges.create');
        Route::post('/fees/{student}/charges', [FeeController::class, 'storeCharge'])->name('fees.charges.store');
        Route::get('/fees/{student}/charges/{charge}/edit', [FeeController::class, 'editCharge'])->name('fees.charges.edit');
        Route::put('/fees/{student}/charges/{charge}', [FeeController::class, 'updateCharge'])->name('fees.charges.update');
        Route::delete('/fees/{student}/charges/{charge}', [FeeController::class, 'destroyCharge'])->name('fees.charges.destroy');
        Route::get('/fees/{student}/payments/create', [FeeController::class, 'createPayment'])->name('fees.payments.create');
        Route::post('/fees/{student}/payments', [FeeController::class, 'storePayment'])->name('fees.payments.store');
        Route::delete('/fees/{student}/payments/{payment}', [FeeController::class, 'destroyPayment'])->name('fees.payments.destroy');
        // إيقاف/فك إيقاف تسجيل طالب في شعبة لعدم السداد — مدير النظام أيضاً
        Route::post('/sections/{section}/enrollments/{student}/block', [EnrollmentBlockController::class, 'block'])->name('enrollments.block');
        Route::post('/sections/{section}/enrollments/{student}/unblock', [EnrollmentBlockController::class, 'unblock'])->name('enrollments.unblock');
        // النسخ الاحتياطي والاستعادة — مدير النظام فقط
        Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
        Route::get('/backups/{backup}/download', [BackupController::class, 'download'])->name('backups.download');
        Route::delete('/backups/{backup}', [BackupController::class, 'destroy'])->name('backups.destroy');
        Route::post('/backups/restore/upload', [BackupController::class, 'uploadRestore'])->name('backups.restore.upload');
        Route::post('/backups/restore/confirm', [BackupController::class, 'confirmRestore'])->name('backups.restore.confirm');
        Route::resource('colleges', CollegeController::class)->except(['show']);
        Route::resource('departments', DepartmentController::class)->except(['show']);
        Route::resource('programs', ProgramController::class)->except(['show']);
        // السنوات والفصول الدراسية — إدارة التقويم الأكاديمي
        Route::resource('academic-years', AcademicYearController::class)->except(['show']);
        Route::post('/academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate'])->name('academic-years.activate');
        Route::resource('semesters', SemesterController::class)->except(['show']);
        Route::post('/semesters/{semester}/activate', [SemesterController::class, 'activate'])->name('semesters.activate');
        // التطبيق 1: أرشيف المساقات + التطبيق 6: تصدير مفلتر (قبل resource)
        Route::get('/courses/archive', [CourseController::class, 'archive'])->name('courses.archive');
        Route::get('/courses/export', [CourseController::class, 'export'])->name('courses.export');
        Route::post('/courses/{id}/restore', [CourseController::class, 'restore'])->name('courses.restore');
        Route::delete('/courses/{id}/force', [CourseController::class, 'forceDelete'])->name('courses.force-delete');
        Route::resource('courses', CourseController::class)->except(['show']);
        Route::resource('sections', CourseSectionController::class)->except(['show']);
        Route::post('/sections/{section}/enroll', [CourseSectionController::class, 'enroll'])->name('sections.enroll');
    });

    // المشرف الأكاديمي
    Route::middleware('role:supervisor')->prefix('supervisor')->name('supervisor.')->group(function () {
        Route::get('/dashboard', [SupervisorController::class, 'dashboard'])->name('dashboard');
        Route::get('/reports', [SupervisorController::class, 'reports'])->name('reports');
        Route::get('/sections', [SupervisorController::class, 'sections'])->name('sections');
        Route::get('/students', [SupervisorController::class, 'students'])->name('students');
        Route::get('/students/{student}/transcript', [TranscriptController::class, 'supervisor'])->name('students.transcript');
        Route::get('/students/{student}/transcript/print', [TranscriptController::class, 'supervisorPrint'])->name('students.transcript.print');
        Route::get('/grades', [SupervisorController::class, 'grades'])->name('grades');
        Route::get('/fees', [SupervisorController::class, 'fees'])->name('fees.index');
        Route::get('/fees/{student}', [SupervisorController::class, 'feesStudent'])->name('fees.show');
        Route::post('/fees/{student}/compute-charges', [SupervisorController::class, 'computeCharges'])->name('fees.compute-charges');
        Route::post('/fees/{student}/block-all', [EnrollmentBlockController::class, 'blockAll'])->name('fees.block-all');
        Route::post('/fees/{student}/unblock-all', [EnrollmentBlockController::class, 'unblockAll'])->name('fees.unblock-all');
        // اشتراك الكليات — المشرف يتحكم في تاريخ انتهاء اشتراك أي كلية
        Route::get('/subscription', [SupervisorController::class, 'subscription'])->name('subscription');
        Route::put('/subscription/{college}', [SupervisorController::class, 'updateSubscription'])->name('subscription.update');
        // إعدادات الرسوم — سعر الساعة لكل كلية وعدد ساعات كل مساق
        Route::get('/fee-settings', [SupervisorController::class, 'feeSettings'])->name('fee-settings');
        Route::put('/fee-settings/colleges/{college}', [SupervisorController::class, 'updateCollegeRate'])->name('fee-settings.colleges.update');
        Route::put('/fee-settings/courses/{course}', [SupervisorController::class, 'updateCourseHours'])->name('fee-settings.courses.update');
        // إيقاف/فك إيقاف تسجيل طالب في شعبة لعدم السداد
        Route::post('/sections/{section}/enrollments/{student}/block', [EnrollmentBlockController::class, 'block'])->name('enrollments.block');
        Route::post('/sections/{section}/enrollments/{student}/unblock', [EnrollmentBlockController::class, 'unblock'])->name('enrollments.unblock');
        Route::get('/attendance', [SupervisorController::class, 'attendance'])->name('attendance');
        Route::get('/attendance/sections/{section}', [SupervisorController::class, 'attendanceSection'])->name('attendance.section');
        Route::get('/sections/{section}/gradebook', [SupervisorController::class, 'gradebookSection'])->name('gradebook.section');
        // تفاصيل شعبة للمشرف (نفس معالج العرض المشترك /sections/{id})
        Route::get('/sections/{section}', [StudentController::class, 'showSection'])->name('sections.show');
        Route::post('/sections/{section}/enrollments', [SupervisorController::class, 'enroll'])->name('sections.enroll');
        Route::delete('/sections/{section}/enrollments/{student}', [SupervisorController::class, 'unenroll'])->name('sections.unenroll');
        // بنك الأسئلة (قراءة فقط لمساقات الكلية)
        Route::get('/question-bank', [\App\Http\Controllers\Instructor\QuestionBankController::class, 'supervisorCourses'])->name('question-bank.courses');
        Route::get('/courses/{course}/question-bank', [\App\Http\Controllers\Instructor\QuestionBankController::class, 'supervisorIndex'])->name('question-bank.index');
    });

    // الدكتور
    Route::middleware('role:instructor')->prefix('instructor')->name('instructor.')->group(function () {
        Route::get('/dashboard', [InstructorController::class, 'dashboard'])->name('dashboard');
        Route::get('/lectures', [InstructorController::class, 'lectures'])->name('lectures');
        Route::get('/assignments', [InstructorController::class, 'assignments'])->name('assignments');
        Route::get('/exams', [InstructorController::class, 'exams'])->name('exams');
        Route::get('/sections/{section}', [InstructorController::class, 'showSection'])->name('sections.show');
        Route::get('/sections/{section}/lectures', [LectureController::class, 'index'])->name('lectures.index');
        Route::get('/sections/{section}/lectures/create', [LectureController::class, 'create'])->name('lectures.create');
        Route::post('/sections/{section}/lectures', [LectureController::class, 'store'])->name('lectures.store');
        Route::get('/sections/{section}/lectures/{lecture}/edit', [LectureController::class, 'edit'])->name('lectures.edit');
        Route::put('/sections/{section}/lectures/{lecture}', [LectureController::class, 'update'])->name('lectures.update');
        Route::delete('/sections/{section}/lectures/{lecture}', [LectureController::class, 'destroy'])->name('lectures.destroy');
        Route::get('/sections/{section}/lectures/archive', [LectureController::class, 'archive'])->name('lectures.archive');
        Route::post('/sections/{section}/lectures/{lectureId}/restore', [LectureController::class, 'restore'])->name('lectures.restore');
        Route::delete('/sections/{section}/lectures/{lectureId}/force', [LectureController::class, 'forceDelete'])->name('lectures.force-delete');
        Route::get('/sections/{section}/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('/sections/{section}/assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
        Route::post('/sections/{section}/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('/sections/{section}/assignments/{assignment}/edit', [AssignmentController::class, 'edit'])->name('assignments.edit');
        Route::put('/sections/{section}/assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
        Route::delete('/sections/{section}/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::get('/sections/{section}/assignments/archive', [AssignmentController::class, 'archive'])->name('assignments.archive');
        Route::post('/sections/{section}/assignments/{assignmentId}/restore', [AssignmentController::class, 'restore'])->name('assignments.restore');
        Route::delete('/sections/{section}/assignments/{assignmentId}/force', [AssignmentController::class, 'forceDelete'])->name('assignments.force-delete');
        Route::post('/assignments/{assignment}/submissions/{submission}/grade', [AssignmentController::class, 'grade'])->name('assignments.grade');
        Route::get('/sections/{section}/exams', [ExamController::class, 'index'])->name('exams.index');
        Route::get('/sections/{section}/exams/create', [ExamController::class, 'create'])->name('exams.create');
        Route::post('/sections/{section}/exams', [ExamController::class, 'store'])->name('exams.store');
        Route::get('/sections/{section}/exams/{exam}/edit', [ExamController::class, 'edit'])->name('exams.edit');
        Route::put('/sections/{section}/exams/{exam}', [ExamController::class, 'update'])->name('exams.update');
        Route::delete('/sections/{section}/exams/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy');
        Route::get('/sections/{section}/exams/archive', [ExamController::class, 'archive'])->name('exams.archive');
        Route::post('/sections/{section}/exams/{examId}/restore', [ExamController::class, 'restore'])->name('exams.restore');
        Route::delete('/sections/{section}/exams/{examId}/force', [ExamController::class, 'forceDelete'])->name('exams.force-delete');
        Route::get('/sections/{section}/exams/{exam}/questions', [ExamController::class, 'questions'])->name('exams.questions');
        Route::post('/sections/{section}/exams/{exam}/questions', [ExamController::class, 'storeQuestion'])->name('exams.questions.store');
        Route::get('/sections/{section}/exams/{exam}/questions/{question}/edit', [ExamController::class, 'editQuestion'])->name('exams.questions.edit');
        Route::put('/sections/{section}/exams/{exam}/questions/{question}', [ExamController::class, 'updateQuestion'])->name('exams.questions.update');
        Route::delete('/sections/{section}/exams/{exam}/questions/{question}', [ExamController::class, 'destroyQuestion'])->name('exams.questions.destroy');
        Route::get('/sections/{section}/exams/{exam}/attempts', [ExamController::class, 'attempts'])->name('exams.attempts');
        Route::get('/attempts/{attempt}/grade', [ExamController::class, 'showAttempt'])->name('exams.attempts.show');
        Route::post('/attempts/{attempt}/grade-essay', [ExamController::class, 'gradeEssay'])->name('exams.grade-essay');
        Route::get('/sections/{section}/announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('/sections/{section}/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('/sections/{section}/attendance', [AttendanceController::class, 'show'])->name('attendance.show');
        Route::post('/sections/{section}/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        // الجدول الأسبوعي — إدارة حصص الشعبة (الدكتور المالك فقط)
        Route::get('/sections/{section}/timetable', [InstructorTimetableController::class, 'show'])->name('timetable.show');
        Route::post('/sections/{section}/timetable', [InstructorTimetableController::class, 'store'])->name('timetable.store');
        Route::get('/sections/{section}/timetable/{slot}/edit', [InstructorTimetableController::class, 'edit'])->name('timetable.edit');
        Route::put('/sections/{section}/timetable/{slot}', [InstructorTimetableController::class, 'update'])->name('timetable.update');
        Route::delete('/sections/{section}/timetable/{slot}', [InstructorTimetableController::class, 'destroy'])->name('timetable.destroy');
        Route::get('/sections/{section}/gradebook', [GradebookController::class, 'index'])->name('gradebook');
        Route::get('/sections/{section}/gradebook/export', [GradebookController::class, 'export'])->name('gradebook.export');
        Route::post('/sections/{section}/gradebook/categories', [GradebookController::class, 'storeCategory'])->name('gradebook.categories.store');
        Route::put('/sections/{section}/gradebook/categories/{category}', [GradebookController::class, 'updateCategory'])->name('gradebook.categories.update');
        Route::delete('/sections/{section}/gradebook/categories/{category}', [GradebookController::class, 'destroyCategory'])->name('gradebook.categories.destroy');
        // بنك الأسئلة (مساقات الدكتور)
        Route::get('/question-bank', [\App\Http\Controllers\Instructor\QuestionBankController::class, 'courses'])->name('question-bank.courses');
        Route::get('/courses/{course}/question-bank', [\App\Http\Controllers\Instructor\QuestionBankController::class, 'index'])->name('question-bank.index');
        Route::get('/courses/{course}/question-bank/create', [\App\Http\Controllers\Instructor\QuestionBankController::class, 'create'])->name('question-bank.create');
        Route::post('/courses/{course}/question-bank', [\App\Http\Controllers\Instructor\QuestionBankController::class, 'store'])->name('question-bank.store');
        Route::get('/courses/{course}/question-bank/{item}/edit', [\App\Http\Controllers\Instructor\QuestionBankController::class, 'edit'])->name('question-bank.edit');
        Route::put('/courses/{course}/question-bank/{item}', [\App\Http\Controllers\Instructor\QuestionBankController::class, 'update'])->name('question-bank.update');
        Route::delete('/courses/{course}/question-bank/{item}', [\App\Http\Controllers\Instructor\QuestionBankController::class, 'destroy'])->name('question-bank.destroy');
        // إضافة/إزالة أسئلة البنك في الاختبار
        Route::post('/sections/{section}/exams/{exam}/bank', [ExamController::class, 'attachBankItems'])->name('exams.bank.attach');
        Route::delete('/sections/{section}/exams/{exam}/bank/{item}', [ExamController::class, 'detachBankItem'])->name('exams.bank.detach');
    });

    // الطالب
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [StudentController::class, 'dashboard'])->name('dashboard');
        Route::get('/sections', [StudentController::class, 'sections'])->name('sections');
        Route::get('/lectures', [StudentController::class, 'lectures'])->name('lectures');
        Route::get('/tasks', [StudentController::class, 'tasks'])->name('tasks');
        Route::get('/grades', [StudentController::class, 'grades'])->name('grades');
        Route::get('/transcript', [TranscriptController::class, 'student'])->name('transcript');
        Route::get('/transcript/print', [TranscriptController::class, 'studentPrint'])->name('transcript.print');
        Route::get('/attendance', [StudentController::class, 'attendance'])->name('attendance');
        Route::get('/fees', [StudentController::class, 'fees'])->name('fees');
        // (روت الإشعارات المشترك /notifications يخدم الطالب أيضاً؛ هذا الروت باقٍ للتوافق)
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
        Route::get('/sections/{section}/lectures/{lecture}', [LectureController::class, 'show'])->name('lectures.show');
        Route::post('/lectures/{lecture}/progress', [LectureProgressController::class, 'update'])->name('lectures.progress');
        Route::post('/assignments/{assignment}/submit', [AssignmentSubmissionController::class, 'store'])->name('assignments.submit');
        Route::get('/exams/{exam}/take', [ExamAttemptController::class, 'show'])->name('exams.take');
        Route::post('/exams/{exam}/start', [ExamAttemptController::class, 'start'])->name('exams.start');
        Route::post('/exams/{exam}/submit', [ExamAttemptController::class, 'submit'])->name('exams.submit');
        Route::get('/attempts/{attempt}/result', [ExamAttemptController::class, 'result'])->name('exams.result');
    });
});
