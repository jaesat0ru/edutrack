<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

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


/*
|--------------------------------------------------------------------------
| Student Dashboard
|--------------------------------------------------------------------------
*/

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


    Route::get('/tasks', [TaskController::class, 'index'])
        ->name('tasks.index');

    // View a specific task
    Route::get('/tasks/{task}', [TaskController::class, 'show'])
        ->name('tasks.show');

    // Update a task
    Route::put('/tasks/{task}', [TaskController::class, 'update'])
        ->name('tasks.update');

    // View contribution
    Route::get('/contribution', [ContributionController::class, 'index'])
        ->name('contribution.index');
});


/*
|--------------------------------------------------------------------------
| Team Leader Routes
|--------------------------------------------------------------------------
*/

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


/*
|--------------------------------------------------------------------------
| Lecturer Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:lecturer'])->group(function () {

    Route::get('/reports/create', function () {
        return 'Generate report';
    })->name('reports.create');

    Route::post('/plagiarism/check', function () {
        return 'Plagiarism check queued';
    })->name('plagiarism.check');
});

Route::get('/settings', function () {
    return view('dashboard.settings');
});

Route::get('/admin', function () {
    return view('admin.dashboard');
})->name('admin.dashboard');

Route::get('/admin/subjects', function () {
    return view('admin.manage-subjects');
})->name('admin.subjects');

Route::get('/admin/workgroups', function () {
    return view('admin.manage-workgroups');
})->name('admin.workgroups');

Route::get('/admin/system-data', function () {
    return view('admin.manage-system-data');
})->name('admin.system-data');

Route::post('/logout', function () {
    return redirect('/login');
})->name('logout');
