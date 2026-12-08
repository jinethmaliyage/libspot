<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Models\SeatBooking;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendance)
    {
    }

    /**
     * All bookings for one day (today by default), in time order.
     */
    public function index(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date']]);

        $date = $request->filled('date') ? Carbon::parse($request->date) : today();

        $bookings = SeatBooking::with(['user', 'seat.zone'])
            ->whereDate('booking_date', $date->toDateString())
            ->where('status', '!=', SeatBooking::STATUS_CANCELLED)
            ->orderBy('start_hour')
            ->get();

        return view('librarian.attendance.index', compact('bookings', 'date'));
    }

    /**
     * Mark one booking as attended.
     */
    public function attended(SeatBooking $booking)
    {
        $this->attendance->markAttended($booking);

        return back()->with('success', "{$booking->user->name} marked as attended.");
    }

    /**
     * Mark one booking as a no-show.
     */
    public function noShow(SeatBooking $booking)
    {
        $justBlocked = $this->attendance->markNoShow($booking);

        $name = $booking->user->name;
        $days = config('libspot.no_show_block_days');

        $message = $justBlocked
            ? "{$name} marked as no-show. They have reached the no-show limit and are blocked from booking for {$days} days."
            : "{$name} marked as no-show.";

        return back()->with('success', $message);
    }
}