<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CgpaController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\Lecturer;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WorkgroupController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/forgot-password', function () {
    return 'Forgot password page coming soon!';
})->name('password.request');

Route::get('/student-dashboard', function () {
    return view('dashboard.student');
})
    ->name('student-dashboard')
    ->middleware(['auth', 'role:team_member,team_leader']);

Route::get('/history', function () {
    return view('dashboard.history');
})->name('history');

Route::get('/history', function () {
    return view('dashboard.history');
})->name('history');

Route::get('/cgpa-planner', function () {
    return view('dashboard.cgpa-planner');
})->name('cgpa-planner');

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

    Route::get('/history', [HistoryController::class, 'index'])->name('history');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');

    Route::get('/contribution', [ContributionController::class, 'index'])->name('contribution.index');
});

Route::middleware(['auth', 'role:team_member,team_leader,lecturer'])->group(function () {
    Route::view('/settings', 'dashboard.settings')->name('settings');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings/alerts', [SettingsController::class, 'updateAlerts'])->name('settings.alerts.update');
    Route::post('/settings/profile-photo', [ProfilePhotoController::class, 'update'])->name('settings.profile-photo.update');
});

Route::middleware(['auth', 'role:team_leader'])->group(function () {
    Route::get('/workgroups/{workgroup}', [WorkgroupController::class, 'manage'])->name('workgroups.manage');
    Route::put('/workgroups/{workgroup}', [WorkgroupController::class, 'update'])->name('workgroups.update');
    Route::get('/workgroups/{workgroup}/progress', [WorkgroupController::class, 'progress'])->name('workgroups.progress');
    Route::post('/workgroups/{workgroup}/progress', [WorkgroupController::class, 'storeProgress'])->name('workgroups.progress.store');
});

Route::middleware(['auth', 'role:lecturer'])->prefix('lecturer')->name('lecturer.')->group(function () {
    Route::get('/', function () {
        return view('dashboard.lecturer');
    })->name('dashboard');
    Route::get('/monitoring-data', [Lecturer\MonitoringController::class, 'index'])->name('monitoring.data');
    Route::get('/plagiarism/checker', [Lecturer\PlagiarismController::class, 'checker'])->name('plagiarism.checker');
    Route::get('/workgroups/{workgroup}', [Lecturer\MonitoringController::class, 'show'])->name('workgroups.show');
    Route::get('/subjects/{subject}/trend', [Lecturer\SubjectTrendController::class, 'show'])->name('subjects.trend');
    Route::post('/students/{student}/cgpa-records', [Lecturer\AcademicRecordController::class, 'store'])->name('students.cgpa-records.store');
});

Route::middleware(['auth', 'role:lecturer'])->group(function () {
    Route::get('/reports/create', [Lecturer\ReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [Lecturer\ReportController::class, 'store'])->name('reports.store');
    Route::get('/reports/{report}/file', [Lecturer\ReportController::class, 'file'])->name('reports.download');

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

Route::middleware(['auth', 'role:team_leader,lecturer'])
    ->prefix('workgroups/{workgroup}')
    ->group(function () {
        Route::get('/tasks', [TaskController::class, 'workgroupIndex'])->name('workgroups.tasks.index');
        Route::get('/tasks/create', [TaskController::class, 'create'])->name('workgroups.tasks.create');
        Route::post('/tasks', [TaskController::class, 'store'])->name('workgroups.tasks.store');
        Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('workgroups.tasks.show');
        Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('workgroups.tasks.edit');
        Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('workgroups.tasks.update');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('workgroups.tasks.destroy');
    });