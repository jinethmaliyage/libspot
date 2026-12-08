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
            throw ValidationException::withMessages([
                'booking' => 'This booking has already been marked or was cancelled.',
            ]);
        }

        if ($booking->booking_date->isFuture()) {
            throw ValidationException::withMessages([
                'booking' => 'You can only mark bookings for today or earlier.',
            ]);
        }
    }
}