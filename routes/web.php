<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CgpaController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\DailyAlertsController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\Lecturer;
use App\Http\Controllers\FinalSubmissionController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\TaskCommentController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WorkgroupController;
use Illuminate\Support\Facades\Route;

// The address on its own opens EduTrack: the login page, or your own dashboard if you are logged in.
Route::get('/', function () {
    return redirect()->route(match (request()->user()?->role) {
        'admin' => 'admin.dashboard',
        'lecturer' => 'lecturer.dashboard',
        'team_member', 'team_leader' => 'student-dashboard',
        default => 'login',
    });
})->name('home');

// The only route without login: opened daily by cron-job.org, guarded by the secret CRON_TOKEN.
// See docs/authorization-matrix.md ("Daily alerts address").
Route::get('/cron/daily-alerts/{token}', DailyAlertsController::class)
    ->middleware('throttle:10,1')
    ->name('cron.daily-alerts');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
Route::get('/reset-password/{token}', function (string $token) {
    return view('auth.reset-password', ['token' => $token, 'email' => request('email')]);
})->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');

/*
|--------------------------------------------------------------------------
| Team Member / Team Leader Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:team_member,team_leader'])->group(function () {
    Route::get('/student-dashboard', [StudentDashboardController::class, 'index'])->name('student-dashboard');
    Route::redirect('/dashboard', '/student-dashboard');

    Route::get('/cgpa-planner', [CgpaController::class, 'show'])->name('cgpa-planner');
    Route::post('/cgpa-planner/goal', [CgpaController::class, 'updateGoal'])->name('cgpa-planner.goal.update');
    Route::post('/cgpa-planner/results', [CgpaController::class, 'storeResult'])->name('cgpa-planner.results.store');
    Route::delete('/cgpa-planner/results/{record}', [CgpaController::class, 'destroyResult'])->name('cgpa-planner.results.destroy');

    Route::get('/history', [HistoryController::class, 'index'])->name('history');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Proof of work: the member uploads, the team leader reviews.
    Route::post('/tasks/{task}/submissions', [SubmissionController::class, 'store'])->name('submissions.store');
    Route::post('/submissions/{submission}/review', [SubmissionController::class, 'review'])->name('submissions.review');
    // The uploader can remove a wrong file while it is still waiting for review.
    Route::delete('/submissions/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');

    // The team leader of a workgroup uploads the final merged file.
    Route::post('/workgroups/{workgroup}/final', [FinalSubmissionController::class, 'store'])->name('final.store');

    Route::get('/contribution', [ContributionController::class, 'index'])->name('contribution.index');
});

Route::middleware(['auth', 'role:team_member,team_leader,lecturer'])->group(function () {
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings/alerts', [SettingsController::class, 'updateAlerts'])->name('settings.alerts.update');
    Route::post('/settings/profile-photo', [ProfilePhotoController::class, 'update'])->name('settings.profile-photo.update');
    Route::delete('/settings/profile-photo', [ProfilePhotoController::class, 'destroy'])->name('settings.profile-photo.destroy');
});

// The team leader is decided per workgroup, so the policies (not the account role) decide.
Route::middleware(['auth', 'role:team_member,team_leader'])->group(function () {
    Route::get('/workgroups/{workgroup}', [WorkgroupController::class, 'manage'])->name('workgroups.manage');
    Route::put('/workgroups/{workgroup}', [WorkgroupController::class, 'update'])->name('workgroups.update');
    Route::get('/workgroups/{workgroup}/progress', [WorkgroupController::class, 'progress'])->name('workgroups.progress');
    Route::post('/workgroups/{workgroup}/progress', [WorkgroupController::class, 'storeProgress'])->name('workgroups.progress.store');
});

Route::middleware(['auth', 'role:lecturer'])->prefix('lecturer')->name('lecturer.')->group(function () {
    Route::get('/', [Lecturer\TaskAssignmentController::class, 'dashboard'])->name('dashboard');
    Route::post('/workgroups', [Lecturer\TaskAssignmentController::class, 'createWorkgroup'])->name('workgroups.store');
    // Unlock a workgroup so its team leader can upload the correct final PDF.
    Route::post('/workgroups/{workgroup}/reopen', [FinalSubmissionController::class, 'reopen'])->name('workgroups.reopen');
    Route::post('/tasks', [Lecturer\TaskAssignmentController::class, 'store'])->name('tasks.store');
    Route::get('/monitoring-data', [Lecturer\MonitoringController::class, 'index'])->name('monitoring.data');
    Route::get('/plagiarism/checker', [Lecturer\PlagiarismController::class, 'checker'])->name('plagiarism.checker');
    // Compare groups of the same class: two chosen groups, or every pair in the class.
    Route::get('/plagiarism/compare', [Lecturer\PlagiarismController::class, 'compare'])->name('plagiarism.compare');
    Route::get('/plagiarism/classes/{courseClass}', [Lecturer\PlagiarismController::class, 'compareClass'])->name('plagiarism.class');
    Route::get('/workgroups/{workgroup}', [Lecturer\MonitoringController::class, 'show'])->name('workgroups.show');
    // Subject -> Class -> Group browsing and the group monitoring page.
    Route::get('/subjects/{subject}', [Lecturer\ClassBrowserController::class, 'subject'])->name('subjects.show');
    Route::get('/subjects/{subject}/classes/{className}', [Lecturer\ClassBrowserController::class, 'classGroups'])->name('classes.show');
    Route::get('/workgroups/{workgroup}/monitor', [Lecturer\ClassBrowserController::class, 'monitor'])->name('workgroups.monitor');
    Route::get('/subjects/{subject}/trend', [Lecturer\SubjectTrendController::class, 'show'])->name('subjects.trend');
    Route::post('/students/{student}/cgpa-records', [Lecturer\AcademicRecordController::class, 'store'])->name('students.cgpa-records.store');
});

Route::middleware(['auth', 'role:lecturer'])->group(function () {
    Route::get('/reports/create', [Lecturer\ReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [Lecturer\ReportController::class, 'store'])->name('reports.store');
    Route::get('/reports/{report}/file', [Lecturer\ReportController::class, 'file'])->name('reports.download');
    // Readable, printable view of a generated progress report.
    Route::get('/reports/{report}', [Lecturer\ReportController::class, 'show'])->whereNumber('report')->name('reports.show');

    Route::get('/plagiarism', [Lecturer\PlagiarismController::class, 'index'])->name('plagiarism.index');
    Route::post('/plagiarism/check', [Lecturer\PlagiarismController::class, 'store'])->name('plagiarism.check');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::view('/admin', 'admin.dashboard')->name('admin.dashboard');
    Route::get('/admin/subjects', [Admin\SubjectController::class, 'index'])->name('admin.subjects');
    Route::get('/admin/workgroups', [Admin\WorkgroupController::class, 'index'])->name('admin.workgroups');
    Route::view('/admin/system-data', 'admin.manage-system-data')->name('admin.system-data');

    Route::get('/admin/api/users', [Admin\UserController::class, 'index'])->name('admin.users.index');
    Route::post('/admin/api/users', [Admin\UserController::class, 'store'])->name('admin.users.store');
    Route::get('/admin/api/users/{user}', [Admin\UserController::class, 'show'])->name('admin.users.show');
    Route::put('/admin/api/users/{user}', [Admin\UserController::class, 'update'])->name('admin.users.update');
    Route::patch('/admin/api/users/{user}', [Admin\UserController::class, 'update'])->name('admin.users.patch');
    Route::delete('/admin/api/users/{user}', [Admin\UserController::class, 'destroy'])->name('admin.users.destroy');

    Route::post('/admin/subjects', [Admin\SubjectController::class, 'store'])->name('admin.subjects.store');
    Route::put('/admin/subjects/{subject}', [Admin\SubjectController::class, 'update'])->name('admin.subjects.update');
    Route::delete('/admin/subjects/{subject}', [Admin\SubjectController::class, 'destroy'])->name('admin.subjects.destroy');

    Route::get('/admin/classes', [Admin\CourseClassController::class, 'index'])->name('admin.classes');
    Route::post('/admin/classes', [Admin\CourseClassController::class, 'store'])->name('admin.classes.store');
    Route::put('/admin/classes/{courseClass}', [Admin\CourseClassController::class, 'update'])->name('admin.classes.update');
    Route::delete('/admin/classes/{courseClass}', [Admin\CourseClassController::class, 'destroy'])->name('admin.classes.destroy');

    Route::post('/admin/workgroups', [Admin\WorkgroupController::class, 'store'])->name('admin.workgroups.store');
    Route::put('/admin/workgroups/{workgroup}', [Admin\WorkgroupController::class, 'update'])->name('admin.workgroups.update');
    Route::delete('/admin/workgroups/{workgroup}', [Admin\WorkgroupController::class, 'destroy'])->name('admin.workgroups.destroy');
    Route::post('/admin/workgroups/{workgroup}/members', [Admin\WorkgroupController::class, 'addMember'])->name('admin.workgroups.members.add');
    Route::delete('/admin/workgroups/{workgroup}/members', [Admin\WorkgroupController::class, 'removeMember'])->name('admin.workgroups.members.remove');

    Route::get('/admin/system-data/backup', [Admin\SystemDataController::class, 'backup'])->name('admin.system-data.backup');
    Route::get('/admin/system-data/archive-reports', [Admin\SystemDataController::class, 'archiveReports'])->name('admin.system-data.archive');
    Route::get('/admin/system-data/sessions', [Admin\SystemDataController::class, 'sessions'])->name('admin.system-data.sessions');
    Route::get('/admin/system-data/logs', [Admin\SystemDataController::class, 'logs'])->name('admin.system-data.logs');
    Route::post('/admin/system-data/clear-logs', [Admin\SystemDataController::class, 'clearLogs'])->name('admin.system-data.clear-logs');
});

Route::middleware(['auth', 'role:team_member,team_leader,lecturer'])->group(function () {
    Route::prefix('workgroups/{workgroup}')->group(function () {
        Route::get('/tasks', [TaskController::class, 'workgroupIndex'])->name('workgroups.tasks.index');
        Route::get('/tasks/create', [TaskController::class, 'create'])->name('workgroups.tasks.create');
        Route::post('/tasks', [TaskController::class, 'store'])->name('workgroups.tasks.store');
        Route::get('/final', [FinalSubmissionController::class, 'download'])->name('final.download');
    });

    Route::post('/tasks/{task}/comments', [TaskCommentController::class, 'store'])->name('tasks.comments.store');
    Route::delete('/comments/{comment}', [TaskCommentController::class, 'destroy'])->name('tasks.comments.destroy');
    Route::get('/submissions/{submission}/download', [SubmissionController::class, 'download'])->name('submissions.download');
});
