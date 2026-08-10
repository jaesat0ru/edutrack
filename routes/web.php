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