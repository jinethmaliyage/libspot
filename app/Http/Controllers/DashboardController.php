<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\SeatBooking;
use App\Models\Zone;
use App\Services\SeatBookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private SeatBookingService $bookings)
    {
    }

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

        // The next hour a student can book, and the seats free at that time
        $slot = $this->nextSlot();
        $freeSeats = $this->bookings->availableSeats($slot, $slot->hour, $slot->hour + 1);

        // Each zone with its number of working seats (zones without seats are left out)
        $zones = Zone::withCount(['seats' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('id')
            ->get()
            ->filter(fn (Zone $zone) => $zone->seats_count > 0);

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
            'slot' => $slot,
            'dates' => $this->bookings->bookableDates(),
            'startHours' => $this->bookings->startHours(),
            'holdHours' => (int) config('libspot.reservation_hold_hours'),
            'zones' => $zones,
            'freeSeats' => $freeSeats,
            'freeByZone' => $freeSeats->countBy('zone_id'),
            'bookCount' => Book::count(),
        ]);
    }

    /**
     * The next full hour when the library is open.
     * After closing time, this is tomorrow's opening hour.
     */
    private function nextSlot(): Carbon
    {
        $open = (int) config('libspot.open_hour');
        $close = (int) config('libspot.close_hour');
        $next = now()->hour + 1;

        if ($next >= $close) {
            return Carbon::tomorrow()->setTime($open, 0);
        }

        return Carbon::today()->setTime(max($next, $open), 0);
    }
}