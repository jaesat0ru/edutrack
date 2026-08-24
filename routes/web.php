<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\TaskController;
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
})->name('student-dashboard')->middleware(['auth', 'role:team_member,team_leader']);

Route::middleware(['auth', 'role:team_member,team_leader'])->group(function () {
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::get('/contribution', [ContributionController::class, 'index'])->name('contribution.index');
});

Route::middleware(['auth', 'role:team_leader'])->group(function () {
    Route::post('/workgroups/{workgroup}/tasks', fn () => 'Assign task')
        ->name('tasks.assign');
    Route::delete('/tasks/{task}', fn () => 'Delete task')
        ->name('tasks.delete');
    Route::get('/workgroups/{workgroup}', fn () => 'Manage workgroup')
        ->name('workgroups.manage');
    Route::get('/workgroups/{workgroup}/progress', fn () => 'Manage workgroup progress')
        ->name('workgroups.progress');
});

Route::middleware(['auth', 'role:lecturer'])->group(function () {
    Route::get('/reports/create', fn () => 'Generate report')->name('reports.create');
    Route::post('/plagiarism/check', fn () => 'Plagiarism check queued')->name('plagiarism.check');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/system-data', fn () => 'System data management')->name('admin.system-data');
});
