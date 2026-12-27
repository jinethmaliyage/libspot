<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Models\BookReservation;
use App\Models\Seat;
use App\Models\SeatBooking;
use App\Models\User;
use App\Services\ReportService;

class DashboardController extends Controller
{
    /**
     * The librarian's home page, with today's numbers.
     */
    public function index(ReportService $reports)
    {
        $today = today()->toDateString();
        $hour = now()->hour;

        // Seat bookings today (cancelled ones don't count)
        $bookingsToday = SeatBooking::whereDate('booking_date', $today)
            ->where('status', '!=', SeatBooking::STATUS_CANCELLED)
            ->count();

        // Bookings today that still need Attended or No-show
        $toMark = SeatBooking::whereDate('booking_date', $today)
            ->where('status', SeatBooking::STATUS_BOOKED)
            ->count();

        // Bookings happening this hour, listed by seat, so the live map can show them
        $inUse = SeatBooking::with('user')
            ->active()
            ->whereDate('booking_date', $today)
            ->where('start_hour', '<=', $hour)
            ->where('end_hour', '>', $hour)
            ->get()
            ->keyBy('seat_id');

        // Every working seat, for the live map
        $seats = Seat::with('zone')->where('is_active', true)->orderBy('code')->get();

        // Books waiting at the desk, and how many of those expire today
        $toCollect = BookReservation::where('status', BookReservation::STATUS_RESERVED)
            ->where('expires_at', '>', now())
            ->count();

        $expiringToday = BookReservation::where('status', BookReservation::STATUS_RESERVED)
            ->whereBetween('expires_at', [now(), today()->endOfDay()])
            ->count();

        // Books out on loan
        $borrowed = BookReservation::where('status', BookReservation::STATUS_COLLECTED)->count();

        // Students blocked for no-shows
        $blocked = User::where('blocked_until', '>', now())->count();

        // The next few students coming in today
        $nextUp = SeatBooking::with(['user', 'seat.zone'])
            ->whereDate('booking_date', $today)
            ->where('status', SeatBooking::STATUS_BOOKED)
            ->where('end_hour', '>', $hour)
            ->orderBy('start_hour')
            ->take(5)
            ->get();

        // Bookings for each opening hour in the last 7 days, for the chart
        $busyHours = $reports->build(7)['hours'];

        // A friendly greeting based on the time of day
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        return view('librarian.dashboard', compact(
            'greeting', 'bookingsToday', 'toMark', 'inUse', 'seats',
            'toCollect', 'expiringToday', 'borrowed', 'blocked', 'nextUp', 'busyHours'
        ));
    }
}