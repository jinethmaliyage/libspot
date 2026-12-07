<?php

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
    });

// Profile pages (from Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';