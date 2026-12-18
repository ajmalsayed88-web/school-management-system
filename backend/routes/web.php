<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SchoolManagementController;
use App\Http\Controllers\StaffMembershipController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\SchoolApplicationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/schools/{school}/manage', [SchoolManagementController::class, 'show'])->name('schools.manage');
    Route::post('/schools/{school}/branches', [SchoolManagementController::class, 'storeBranch'])->name('schools.branches.store');
    Route::put('/schools/{school}/branches/{branch}', [SchoolManagementController::class, 'updateBranch'])->name('schools.branches.update');
    Route::post('/schools/{school}/branches/{branch}/deactivate', [SchoolManagementController::class, 'deactivateBranch'])->name('schools.branches.deactivate');
    Route::get('/schools/{school}/staff', [StaffMembershipController::class, 'index'])->name('schools.staff.index');
    Route::post('/schools/{school}/staff', [StaffMembershipController::class, 'store'])->name('schools.staff.store');
    Route::put('/schools/{school}/staff/{membership}', [StaffMembershipController::class, 'update'])->name('schools.staff.update');
    Route::post('/schools/{school}/staff/{membership}/deactivate', [StaffMembershipController::class, 'deactivate'])->name('schools.staff.deactivate');
    Route::get('/schools/{school}/students', [StudentController::class, 'index'])->name('schools.students.index');
    Route::post('/schools/{school}/students', [StudentController::class, 'store'])->name('schools.students.store');
    Route::get('/schools/{school}/students/{student}/edit', [StudentController::class, 'edit'])->name('schools.students.edit');
    Route::put('/schools/{school}/students/{student}', [StudentController::class, 'update'])->name('schools.students.update');
    Route::post('/schools/{school}/students/{student}/deactivate', [StudentController::class, 'deactivate'])->name('schools.students.deactivate');
});

Route::get('/apply', [SchoolApplicationController::class, 'create'])->name('school-applications.create');

Route::post('/school-applications', [SchoolApplicationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('school-applications.store');

Route::middleware(['auth', 'verified', 'platform.admin'])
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
