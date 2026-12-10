<?php

namespace App\Http\Controllers;

use App\Models\BookReservation;
use App\Models\SeatBooking;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * The student's home page. Librarians are sent to their own dashboard.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isLibrarian()) {
            return redirect()->route('librarian.dashboard');
        }

        // Seat bookings that haven't finished yet (later today, or a future day)
        $upcoming = $user->seatBookings()
            ->with('seat.zone')
            ->where('status', SeatBooking::STATUS_BOOKED)
            ->where(function ($q) {
                $q->whereDate('booking_date', '>', today()->toDateString())
                    ->orWhere(function ($q) {
                        $q->whereDate('booking_date', today()->toDateString())
                            ->where('end_hour', '>', now()->hour);
                    });
            })
            ->orderBy('booking_date')
            ->orderBy('start_hour')
            ->get();

        // Hours already booked today (for the "3 hours a day" rule)
        $hoursToday = $user->seatBookings()
            ->active()
            ->whereDate('booking_date', today()->toDateString())
            ->get()
            ->sum(fn (SeatBooking $booking) => $booking->hours());

        // Books waiting to be picked up (still inside the 48 hours)
        $toCollect = $user->bookReservations()
            ->with('book')
            ->where('status', BookReservation::STATUS_RESERVED)
            ->where('expires_at', '>', now())
            ->orderBy('expires_at')
            ->get();

        // Books the student has right now
        $borrowed = $user->bookReservations()
            ->with('book')
            ->where('status', BookReservation::STATUS_COLLECTED)
            ->orderBy('collected_at')
            ->get();

        // A friendly greeting based on the time of day
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        return view('dashboard', [
            'user' => $user,
            'greeting' => $greeting,
            'upcoming' => $upcoming,
            'hoursToday' => $hoursToday,
            'maxHours' => (int) config('libspot.max_hours_per_day'),
            'toCollect' => $toCollect,
            'borrowed' => $borrowed,
            'noShowLimit' => (int) config('libspot.no_show_limit'),
        ]);
    }
}