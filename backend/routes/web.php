<?php

use App\Http\Controllers\SchoolApplicationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/school-applications', [SchoolApplicationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('school-applications.store');

Route::middleware(['auth', 'platform.admin'])
    ->prefix('platform')
    ->name('platform.')
    ->group(function () {
        Route::get('/school-applications', [SchoolApplicationController::class, 'index'])
            ->name('school-applications.index');
        Route::post('/school-applications/{schoolApplication}/approve', [SchoolApplicationController::class, 'approve'])
            ->name('school-applications.approve');
        Route::post('/school-applications/{schoolApplication}/reject', [SchoolApplicationController::class, 'reject'])
            ->name('school-applications.reject');
    });
