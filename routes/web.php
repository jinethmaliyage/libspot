<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\Librarian\AttendanceController;
use App\Http\Controllers\Librarian\SeatController;
use App\Http\Controllers\Librarian\ZoneController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Landing page for visitors
Route::get('/', function () {
    return view('welcome');
});

// Main dashboard. Librarians are sent to their own dashboard.
Route::get('/dashboard', function () {
    if (auth()->user()->isLibrarian()) {
        return redirect()->route('librarian.dashboard');
    }

    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Student-only pages (must be logged in AND be a student)
Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
});

// Librarian-only pages (must be logged in AND be a librarian)
Route::middleware(['auth', 'role:librarian'])
    ->prefix('librarian')
    ->name('librarian.')
    ->group(function () {
        Route::get('/dashboard', function () {
            return view('librarian.dashboard');
        })->name('dashboard');

        // Manage zones (list, add, edit, delete)
        Route::resource('zones', ZoneController::class)->except(['show']);

        // Manage seats (list, add, edit, switch on/off). No delete on purpose.
        Route::resource('seats', SeatController::class)->except(['show', 'destroy']);
        Route::patch('seats/{seat}/toggle', [SeatController::class, 'toggle'])->name('seats.toggle');

        // Attendance (today's bookings, mark attended or no-show)
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::patch('attendance/{booking}/attended', [AttendanceController::class, 'attended'])->name('attendance.attended');
        Route::patch('attendance/{booking}/no-show', [AttendanceController::class, 'noShow'])->name('attendance.no-show');
    });

// Profile pages (from Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';