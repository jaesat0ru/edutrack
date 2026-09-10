<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login']);

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register']);

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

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
    Route::view('/cgpa-planner', 'dashboard.cgpa-planner')->name('cgpa-planner');
    Route::view('/history', 'dashboard.history')->name('history');
    Route::view('/settings', 'dashboard.settings')->name('settings');
    Route::post('/settings/profile-photo', [ProfilePhotoController::class, 'update'])
        ->name('settings.profile-photo.update');
});


Route::middleware(['auth', 'role:team_member,team_leader'])->group(function () {

    Route::get('/tasks', [TaskController::class, 'index'])
        ->name('tasks.index');

    Route::get('/tasks/{task}', [TaskController::class, 'show'])
        ->name('tasks.show');

    Route::put('/tasks/{task}', [TaskController::class, 'update'])
        ->name('tasks.update');

    Route::get('/contribution', [ContributionController::class, 'index'])
        ->name('contribution.index');
});


Route::middleware(['auth', 'role:team_leader'])->group(function () {

    Route::post('/workgroups/{workgroup}/tasks', function () {
        return 'Assign task';
    })->name('tasks.assign');

    Route::delete('/tasks/{task}', function () {
        return 'Delete task';
    })->name('tasks.delete');

    Route::get('/workgroups/{workgroup}', function () {
        return 'Manage workgroup';
    })->name('workgroups.manage');

    Route::get('/workgroups/{workgroup}/progress', function () {
        return 'Manage workgroup progress';
    })->name('workgroups.progress');
});


Route::middleware(['auth', 'role:lecturer'])->group(function () {

    Route::get('/reports/create', function () {
        return 'Generate report';
    })->name('reports.create');

    Route::post('/plagiarism/check', function () {
        return 'Plagiarism check queued';
    })->name('plagiarism.check');
});


Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::view('/admin', 'admin.dashboard')->name('admin.dashboard');
    Route::view('/admin/subjects', 'admin.manage-subjects')->name('admin.subjects');
    Route::view('/admin/workgroups', 'admin.manage-workgroups')->name('admin.workgroups');
    Route::view('/admin/system-data', 'admin.manage-system-data')->name('admin.system-data');
});


Route::middleware(['auth', 'role:team_leader,lecturer'])
    ->prefix('workgroups/{workgroup}')
    ->group(function () {

        Route::get('/tasks', [TaskController::class, 'workgroupIndex'])
            ->name('workgroups.tasks.index');

        Route::get('/tasks/create', [TaskController::class, 'create'])
            ->name('workgroups.tasks.create');

        Route::post('/tasks', [TaskController::class, 'store'])
            ->name('workgroups.tasks.store');

        Route::get('/tasks/{task}', [TaskController::class, 'show'])
            ->name('workgroups.tasks.show');

        Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])
            ->name('workgroups.tasks.edit');

        Route::put('/tasks/{task}', [TaskController::class, 'update'])
            ->name('workgroups.tasks.update');

        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])
            ->name('workgroups.tasks.destroy');
    });