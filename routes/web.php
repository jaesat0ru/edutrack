<?php

use Illuminate\Support\Facades\Route;

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

Route::get('/forgot-password', function () {
    return 'Forgot password page coming soon!';
})->name('password.request');

Route::get('/dashboard', function () {
    return view('dashboard.student');
});

Route::get('/contribution', function () {
    return view('dashboard.contribution');
})->name('contribution');

Route::get('/cgpa-planner', function () {
    return view('dashboard.cgpa-planner');
});

Route::get('/history', function () {
    return view('dashboard.history');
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