<?php

use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\GoogleController;
use App\Http\Controllers\BookingController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

// ---------------- Public side (no login) ----------------
Route::get('/', [BookingController::class, 'create'])->name('booking.create');
Route::get('/booking/doctors', [BookingController::class, 'doctors'])->name('booking.doctors');
Route::get('/booking/slots', [BookingController::class, 'slots'])->name('booking.slots');
Route::post('/booking', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('booking.store');
Route::get('/booking/{token}', [BookingController::class, 'show'])->name('booking.show');
Route::get('/booking/{token}/cancel', [BookingController::class, 'cancelForm'])->name('booking.cancel.form');
Route::post('/booking/{token}/cancel', [BookingController::class, 'cancel'])->middleware('throttle:10,1')->name('booking.cancel');

// ---------------- Admin login ----------------
// Named "login" so Laravel's auth middleware redirects here.
Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.store');
Route::post('/admin/logout', [AuthController::class, 'logout'])->middleware('auth')->name('admin.logout');

// Everything under /admin needs: logged in ("auth") AND staff ("EnsureAdmin").
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', EnsureAdmin::class])
    ->group(function () {
        Route::get('/', fn () => redirect()->route('admin.doctors.index'))->name('home');
        Route::resource('doctors', DoctorController::class)->except(['show']);
        Route::resource('appointments', AppointmentController::class)->only(['index', 'edit', 'update', 'destroy']);
        Route::post('appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
        Route::post('appointments/{appointment}/complete', [AppointmentController::class, 'complete'])->name('appointments.complete');
        Route::post('appointments/{appointment}/resend', [AppointmentController::class, 'resend'])->middleware('throttle:10,1')->name('appointments.resend');
        Route::post('appointments/{appointment}/resend/{channel}', [AppointmentController::class, 'resendChannel'])->whereIn('channel', ['gmail', 'calendar'])->middleware('throttle:10,1')->name('appointments.resend.channel');

        // Google Calendar connection + email test
        Route::get('google', [GoogleController::class, 'index'])->name('google.index');
        Route::get('google/connect', [GoogleController::class, 'connect'])->name('google.connect');
        Route::get('google/callback', [GoogleController::class, 'callback'])->name('google.callback');
        Route::post('google/disconnect', [GoogleController::class, 'disconnect'])->name('google.disconnect');
        Route::post('google/test-mail', [GoogleController::class, 'testMail'])->middleware('throttle:5,1')->name('google.test-mail');
    });
