<?php

use App\Http\Controllers\Admin\BlockedDateController;
use App\Http\Controllers\Admin\ClassScheduleController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::resource('rooms', RoomController::class);
Route::resource('class-schedules', ClassScheduleController::class)->except('show');
Route::resource('organizations', OrganizationController::class);
Route::post('organizations/{organization}/members', [OrganizationController::class, 'addMember'])->name('organizations.members.store');
Route::delete('organizations/{organization}/members/{member}', [OrganizationController::class, 'removeMember'])->name('organizations.members.destroy');
Route::resource('blocked-dates', BlockedDateController::class)->except('show');
Route::resource('users', UserController::class);
