<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin/login', function () {
    return view('admin.login');
})->name('admin.login');

Route::get('/admin/{any?}', function () {
    if (request('lang')) {
        app()->setLocale(request('lang'));
        session(['locale' => request('lang')]);
    }
    return view('admin.dashboard');
})->where('any', '.*');
