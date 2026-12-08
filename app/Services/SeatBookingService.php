<?php

namespace App\Services;

use App\Models\Seat;
use App\Models\SeatBooking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All seat booking rules live here, in one place.
 */
class SeatBookingService
{
    /**
     * Dates a student can choose. Today and the next few days.
     * Example: ['2026-12-08' => 'Tue, 8 Dec', ...]
     */
    public function bookableDates(): array
    {
        $dates = [];

        for ($i = 0; $i <= (int) config('libspot.book_days_ahead'); $i++) {
            $day = today()->addDays($i);
            $dates[$day->toDateString()] = $day->format('D, j M');
        }

        return $dates;
    }

    /**
     * Start times a student can choose. Example: [8 => '8:00 AM', 9 => '9:00 AM', ...]
     */
    public function startHours(): array
    {
        $hours = [];

        for ($h = (int) config('libspot.open_hour'); $h < (int) config('libspot.close_hour'); $h++) {
            $hours[$h] = today()->setTime($h, 0)->format('g:i A');
        }

        return $hours;
    }

    /**
     * Check the date and time are allowed (rules 1, 2 and 3).
     */
    public function checkSlot(Carbon $date, int $startHour, int $hours): void
    {
        $open = (int) config('libspot.open_hour');
        $close = (int) config('libspot.close_hour');
        $max = (int) config('libspot.max_hours_per_day');
        $lastDay = today()->addDays((int) config('libspot.book_days_ahead'));

        if ($date->lt(today()) || $date->gt($lastDay)) {
            $this->fail("You can book from today up to {$lastDay->format('j M')}.");
        }

        if ($hours < 1 || $hours > $max) {
            $this->fail("You can book between 1 and {$max} hours.");
        }

        if ($startHour < $open || $startHour + $hours > $close) {
            $openText = today()->setTime($open, 0)->format('g A');
            $closeText = today()->setTime($close, 0)->format('g A');
            $this->fail("The library is open from {$openText} to {$closeText}. Please choose a time inside opening hours.");
        }

        if ($date->copy()->setTime($startHour, 0)->lte(now())) {
            $this->fail('That time has already started or passed. Please choose a later time.');
        }
    }

    /**
     * Seats that are switched on and free for the whole time (rules 4 and 5).
     */
    public function availableSeats(Carbon $date, int $startHour, int $endHour): Collection
    {
        return Seat::with('zone')
            ->where('is_active', true)
            ->whereDoesntHave('bookings', function (Builder $query) use ($date, $startHour, $endHour) {
                $query->active();
                $this->whereOverlaps($query, $date, $startHour, $endHour);
            })
            ->orderBy('code')
            ->get();
    }

    /**
     * Book a seat for a student. Checks every rule first.
     */
    public function book(User $user, Seat $seat, Carbon $date, int $startHour, int $hours): SeatBooking
    {
        // Rule 8. Blocked students (too many no-shows) cannot book
        if ($user->isBlocked()) {
            $this->fail('Your booking access is paused until '
                . $user->blocked_until->format('D, j M, g:i A')
                . ' because of too many missed bookings.');
        }

        $this->checkSlot($date, $startHour, $hours);

        $endHour = $startHour + $hours;
        $max = (int) config('libspot.max_hours_per_day');

        // Everything inside the transaction happens "all or nothing".
        return DB::transaction(function () use ($user, $seat, $date, $startHour, $endHour, $hours, $max) {

            // Lock the seat and the student, so two requests at the same
            // moment must wait in line instead of both booking.
            $seat = Seat::whereKey($seat->id)->lockForUpdate()->firstOrFail();
            User::whereKey($user->id)->lockForUpdate()->first();

            // Rule 4. The seat must be switched on
            if (! $seat->is_active) {
                $this->fail("Seat {$seat->code} is not available right now.");
            }

            // Rule 5. No double booking of the same seat
            $seatTaken = $this->whereOverlaps($seat->bookings()->active(), $date, $startHour, $endHour)->exists();
            if ($seatTaken) {
                $this->fail("Sorry, seat {$seat->code} is already booked at that time. Please pick another seat.");
            }

            // Rule 6. The student can't be in two seats at once
            $clash = $this->whereOverlaps($user->seatBookings()->active(), $date, $startHour, $endHour)->exists();
            if ($clash) {
                $this->fail('You already have a booking at this time.');
            }

            // Rule 7. Max hours per day
            $hoursUsed = $user->seatBookings()
                ->active()
                ->whereDate('booking_date', $date->toDateString())
                ->get()
                ->sum(fn (SeatBooking $booking) => $booking->hours());

            if ($hoursUsed + $hours > $max) {
                $left = max(0, $max - $hoursUsed);
                $this->fail("You can book up to {$max} hours a day. You have {$left} hour(s) left on this day.");
            }

            return SeatBooking::create([
                'user_id' => $user->id,
                'seat_id' => $seat->id,
                'booking_date' => $date->toDateString(),
                'start_hour' => $startHour,
                'end_hour' => $endHour,
                'status' => SeatBooking::STATUS_BOOKED,
            ]);
        });
    }

    /**
     * Cancel a booking, but only up to X minutes before it starts.
     */
    public function cancel(SeatBooking $booking): void
    {
        if ($booking->status !== SeatBooking::STATUS_BOOKED) {
            $this->fail('Only upcoming bookings can be cancelled.');
        }

        $minutes = (int) config('libspot.cancel_before_minutes');
        $startsAt = $booking->booking_date->copy()->setTime($booking->start_hour, 0);

        if (now()->gt($startsAt->copy()->subMinutes($minutes))) {
            $this->fail("Bookings can only be cancelled up to {$minutes} minutes before they start.");
        }

        $booking->update(['status' => SeatBooking::STATUS_CANCELLED]);
    }

    /**
     * Add "same day and the times overlap" to a query.
     * Two bookings overlap when one starts before the other ends,
     * AND ends after the other starts.
     */
    private function whereOverlaps(Builder|HasMany $query, Carbon $date, int $startHour, int $endHour): Builder|HasMany
    {
        return $query
            ->whereDate('booking_date', $date->toDateString())
            ->where('start_hour', '<', $endHour)
            ->where('end_hour', '>', $startHour);
    }

    /**
     * Stop and show a friendly error message on the page.
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['booking' => $message]);
    }
}