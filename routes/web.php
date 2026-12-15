<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Librarian\AttendanceController;
use App\Http\Controllers\Librarian\BookController;
use App\Http\Controllers\Librarian\DashboardController as LibrarianDashboardController;
use App\Http\Controllers\Librarian\ReportController;
use App\Http\Controllers\Librarian\ReservationDeskController;
use App\Http\Controllers\Librarian\SeatController;
use App\Http\Controllers\Librarian\ZoneController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

// Landing page for visitors
Route::get('/', function () {
    return view('welcome');
});

// Main dashboard. Students see their home page, librarians are sent to theirs.
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Student-only pages (must be logged in AND be a student)
Route::middleware(['auth', 'role:student'])->group(function () {
    // Seat bookings
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');

    // Book catalogue and reservations
    Route::get('/catalogue', [ReservationController::class, 'catalogue'])->name('catalogue.index');
    Route::post('/catalogue/{book}/reserve', [ReservationController::class, 'reserve'])->name('catalogue.reserve');
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::patch('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
});

// Librarian-only pages (must be logged in AND be a librarian)
Route::middleware(['auth', 'role:librarian'])
    ->prefix('librarian')
    ->name('librarian.')
    ->group(function () {
        // Dashboard with today's numbers
        Route::get('/dashboard', [LibrarianDashboardController::class, 'index'])->name('dashboard');

        // Manage zones (list, add, edit, delete)
        Route::resource('zones', ZoneController::class)->except(['show']);

        // Manage seats (list, add, edit, switch on/off). No delete on purpose.
        Route::resource('seats', SeatController::class)->except(['show', 'destroy']);
        Route::patch('seats/{seat}/toggle', [SeatController::class, 'toggle'])->name('seats.toggle');

        // Attendance (today's bookings, mark attended or no-show)
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::patch('attendance/{booking}/attended', [AttendanceController::class, 'attended'])->name('attendance.attended');
        Route::patch('attendance/{booking}/no-show', [AttendanceController::class, 'noShow'])->name('attendance.no-show');

        // Manage books (list, search, add, edit, delete)
        Route::resource('books', BookController::class)->except(['show']);

        // Reservations desk (mark collected and returned)
        Route::get('reservations', [ReservationDeskController::class, 'index'])->name('reservations.index');
        Route::patch('reservations/{reservation}/collect', [ReservationDeskController::class, 'collect'])->name('reservations.collect');
        Route::patch('reservations/{reservation}/return', [ReservationDeskController::class, 'markReturned'])->name('reservations.return');

        // Reports (last 7, 14 or 30 days)
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    });

// Profile pages (from Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';