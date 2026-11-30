<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/bookings/{booking}/letter', [BookingController::class, 'letter'])->name('bookings.letter');
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('/calendar/events', [CalendarController::class, 'events'])->name('calendar.events');
});

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin/verifications')
    ->name('admin.verifications.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\VerificationController::class, 'index'])->name('index');
        Route::get('/{booking}', [\App\Http\Controllers\Admin\VerificationController::class, 'show'])->name('show');
        Route::patch('/{booking}/approve', [\App\Http\Controllers\Admin\VerificationController::class, 'approve'])->name('approve');
        Route::patch('/{booking}/reject', [\App\Http\Controllers\Admin\VerificationController::class, 'reject'])->name('reject');
    });

Route::get('/reports', [ReportController::class, 'index'])
    ->middleware(['auth', 'role:admin,kepsek'])
    ->name('reports.index');

require __DIR__.'/auth.php';
