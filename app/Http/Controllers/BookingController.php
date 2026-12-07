<?php

namespace App\Http\Controllers;

use App\Models\Seat;
use App\Models\SeatBooking;
use App\Services\SeatBookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private SeatBookingService $bookings)
    {
    }

    /**
     * "My Bookings". The student's own bookings, newest first.
     */
    public function index(Request $request)
    {
        $bookings = $request->user()
            ->seatBookings()
            ->with('seat.zone')
            ->orderByDesc('booking_date')
            ->orderByDesc('start_hour')
            ->get();

        return view('bookings.index', compact('bookings'));
    }

    /**
     * "Book a Seat". Pick a date and time, then see the free seats.
     */
    public function create(Request $request)
    {
        $dates = $this->bookings->bookableDates();
        $startHours = $this->bookings->startHours();
        $maxHours = (int) config('libspot.max_hours_per_day');

        $search = null;
        $seatsByZone = collect();

        // Only search when the student has picked all three options
        if ($request->filled(['date', 'start_hour', 'hours'])) {
            $search = $request->validate([
                'date' => ['required', 'date_format:Y-m-d'],
                'start_hour' => ['required', 'integer'],
                'hours' => ['required', 'integer'],
            ]);

            $date = Carbon::parse($search['date']);
            $start = (int) $search['start_hour'];
            $hours = (int) $search['hours'];

            $this->bookings->checkSlot($date, $start, $hours);

            $seatsByZone = $this->bookings
                ->availableSeats($date, $start, $start + $hours)
                ->groupBy(fn (Seat $seat) => $seat->zone->name);
        }

        return view('bookings.create', compact('dates', 'startHours', 'maxHours', 'search', 'seatsByZone'));
    }

    /**
     * Save a booking.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'seat_id' => ['required', 'exists:seats,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_hour' => ['required', 'integer'],
            'hours' => ['required', 'integer'],
        ]);

        $booking = $this->bookings->book(
            $request->user(),
            Seat::findOrFail($data['seat_id']),
            Carbon::parse($data['date']),
            (int) $data['start_hour'],
            (int) $data['hours'],
        );

        return redirect()
            ->route('bookings.index')
            ->with('success', "Seat {$booking->seat->code} booked for {$booking->booking_date->format('D, j M')}, {$booking->timeRange()}.");
    }

    /**
     * Cancel one of the student's own bookings.
     */
    public function cancel(Request $request, SeatBooking $booking)
    {
        // A student can only cancel their OWN booking
        abort_unless($booking->user_id === $request->user()->id, 403);

        $this->bookings->cancel($booking);

        return back()->with('success', 'Booking cancelled.');
    }
}