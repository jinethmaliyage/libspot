<?php

namespace App\Services;

use App\Models\SeatBooking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Attendance rules. Marking bookings as attended or no-show.
 */
class AttendanceService
{
    /**
     * The student came. Just update the booking.
     */
    public function markAttended(SeatBooking $booking): void
    {
        $this->ensureCanMark($booking);

        $booking->update(['status' => SeatBooking::STATUS_ATTENDED]);
    }

    /**
     * The student did not come. Add a strike, and block them if they reach the limit.
     * Returns true if the student has just been blocked.
     */
    public function markNoShow(SeatBooking $booking): bool
    {
        $this->ensureCanMark($booking);
        $this->ensureHasStarted($booking);

        return DB::transaction(function () use ($booking) {
            $booking->update(['status' => SeatBooking::STATUS_NO_SHOW]);

            // Lock the student's row so two clicks at once can't miscount strikes
            $student = User::whereKey($booking->user_id)->lockForUpdate()->firstOrFail();
            $student->no_show_strikes++;

            $justBlocked = false;

            if ($student->no_show_strikes >= (int) config('libspot.no_show_limit')) {
                $student->blocked_until = now()->addDays((int) config('libspot.no_show_block_days'));
                $student->no_show_strikes = 0;
                $justBlocked = true;

                // Free up the seats they had booked for future days
                $student->seatBookings()
                    ->where('status', SeatBooking::STATUS_BOOKED)
                    ->whereDate('booking_date', '>', today()->toDateString())
                    ->update(['status' => SeatBooking::STATUS_CANCELLED]);
            }

            $student->save();

            return $justBlocked;
        });
    }

    /**
     * Only "booked" bookings, for today or earlier, can be marked.
     */
    private function ensureCanMark(SeatBooking $booking): void
    {
        if ($booking->status !== SeatBooking::STATUS_BOOKED) {
            $this->fail('This booking has already been marked or was cancelled.');
        }

        if ($booking->booking_date->isFuture()) {
            $this->fail('You can only mark bookings for today or earlier.');
        }
    }

    /**
     * A student can't be a no-show before their booking starts.
     */
    private function ensureHasStarted(SeatBooking $booking): void
    {
        $startsAt = $booking->booking_date->copy()->setTime($booking->start_hour, 0);

        if ($startsAt->isFuture()) {
            $this->fail('This booking has not started yet, so it cannot be a no-show.');
        }
    }

    /**
     * Stop and show a friendly error message on the page.
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['booking' => $message]);
    }
}