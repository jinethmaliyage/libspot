<?php

namespace App\Http\Controllers;

use App\Models\Seat;
use App\Models\SeatBooking;
use App\Services\SeatBookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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
     * "Book a Seat". Pick a date and time, then choose a seat on the 3D map.
     */
    public function create(Request $request)
    {
        // Start with the next open hour, so the map always has something to show
        $slot = $this->nextSlot();
        $search = [
            'date' => $slot->toDateString(),
            'start_hour' => $slot->hour,
            'hours' => 1,
        ];

        // Use the student's own choice when all three options are picked
        if ($request->filled(['date', 'start_hour', 'hours'])) {
            try {
                $search = $request->validate([
                    'date' => ['required', 'date_format:Y-m-d'],
                    'start_hour' => ['required', 'integer'],
                    'hours' => ['required', 'integer'],
                ]);

                $this->bookings->checkSlot(
                    Carbon::parse($search['date']),
                    (int) $search['start_hour'],
                    (int) $search['hours'],
                );
            } catch (ValidationException $e) {
                // Show the message on a fresh page with the next open hour
                return redirect()->route('bookings.create')->withErrors($e->errors());
            }
        }

        $from = Carbon::parse($search['date'])->setTime((int) $search['start_hour'], 0);
        $to = $from->copy()->addHours((int) $search['hours']);

        // Every working seat goes on the map. The free ones can be clicked
        $seats = Seat::with('zone')->where('is_active', true)->orderBy('code')->get();
        $freeIds = $this->bookings
            ->availableSeats($from->copy()->startOfDay(), $from->hour, $from->hour + (int) $search['hours'])
            ->pluck('id')
            ->all();

        return view('bookings.create', [
            'dates' => $this->bookings->bookableDates(),
            'startHours' => $this->bookings->startHours(),
            'maxHours' => (int) config('libspot.max_hours_per_day'),
            'search' => $search,
            'from' => $from,
            'to' => $to,
            'seats' => $seats,
            'freeIds' => $freeIds,
        ]);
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