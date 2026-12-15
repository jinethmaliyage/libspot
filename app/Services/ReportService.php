<?php

namespace App\Services;

use App\Models\BookReservation;
use App\Models\SeatBooking;
use Illuminate\Support\Collection;

/**
 * Turns bookings and reservations into report numbers.
 */
class ReportService
{
    /**
     * Build every report for the last X days (including today).
     */
    public function build(int $days): array
    {
        $from = today()->subDays($days - 1);
        $to = today();

        $bookings = SeatBooking::with(['seat.zone', 'user'])
            ->whereDate('booking_date', '>=', $from->toDateString())
            ->whereDate('booking_date', '<=', $to->toDateString())
            ->get();

        // Bookings that really used a seat (not cancelled)
        $used = $bookings->where('status', '!=', SeatBooking::STATUS_CANCELLED);

        $attended = $bookings->where('status', SeatBooking::STATUS_ATTENDED)->count();
        $noShows = $bookings->where('status', SeatBooking::STATUS_NO_SHOW)->count();
        $marked = $attended + $noShows;

        return [
            'from' => $from,
            'to' => $to,
            'days' => $days,
            'totals' => [
                'bookings' => $used->count(),
                'hours' => $used->sum(fn ($b) => $b->hours()),
                'attended' => $attended,
                'noShows' => $noShows,
                'cancelled' => $bookings->where('status', SeatBooking::STATUS_CANCELLED)->count(),
                'attendanceRate' => $marked ? round($attended / $marked * 100) : 0,
                'noShowRate' => $marked ? round($noShows / $marked * 100) : 0,
            ],
            'hours' => $this->busiestHours($used),
            'zones' => $this->zoneUse($used),
            'topSeats' => $this->topSeats($used),
            'books' => $this->bookStats($from),
            'noShowStudents' => $this->noShowStudents($bookings),
        ];
    }

    /**
     * How many bookings cover each opening hour.
     */
    private function busiestHours(Collection $used): Collection
    {
        $counts = [];
        for ($h = (int) config('libspot.open_hour'); $h < (int) config('libspot.close_hour'); $h++) {
            $counts[$h] = 0;
        }

        foreach ($used as $booking) {
            for ($h = $booking->start_hour; $h < $booking->end_hour; $h++) {
                if (isset($counts[$h])) {
                    $counts[$h]++;
                }
            }
        }

        $max = max(1, max($counts));

        return collect($counts)->map(fn ($count, $hour) => [
            'label' => today()->setTime($hour, 0)->format('g A'),
            'count' => $count,
            'percent' => round($count / $max * 100),
            'peak' => $count === $max && $count > 0,
        ])->values();
    }

    /**
     * Hours booked in each zone, and its share of all hours.
     */
    private function zoneUse(Collection $used): Collection
    {
        $totalHours = max(1, $used->sum(fn ($b) => $b->hours()));

        return $used->groupBy(fn ($b) => $b->seat->zone->name)
            ->map(function ($group, $name) use ($totalHours) {
                $hours = $group->sum(fn ($b) => $b->hours());

                return ['name' => $name, 'hours' => $hours, 'percent' => round($hours / $totalHours * 100)];
            })
            ->sortByDesc('hours')
            ->values();
    }

    /**
     * The 5 most booked seats.
     */
    private function topSeats(Collection $used): Collection
    {
        return $used->groupBy(fn ($b) => $b->seat->code)
            ->map(fn ($group, $code) => [
                'code' => $code,
                'zone' => $group->first()->seat->zone->name,
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->take(5)
            ->values();
    }

    /**
     * Book reservation numbers and the 5 most reserved books.
     */
    private function bookStats($from): array
    {
        $reservations = BookReservation::with('book')
            ->where('created_at', '>=', $from->copy()->startOfDay())
            ->get();

        $real = $reservations->where('status', '!=', BookReservation::STATUS_CANCELLED);

        $picked = $reservations->whereIn('status', [
            BookReservation::STATUS_COLLECTED,
            BookReservation::STATUS_RETURNED,
        ])->count();

        $expired = $reservations->filter(fn ($r) => $r->isExpired())->count();
        $ended = $picked + $expired;

        return [
            'total' => $real->count(),
            'collected' => $picked,
            'expired' => $expired,
            'collectionRate' => $ended ? round($picked / $ended * 100) : 0,
            'top' => $real->groupBy('book_id')
                ->map(fn ($group) => [
                    'title' => $group->first()->book->title,
                    'author' => $group->first()->book->author,
                    'count' => $group->count(),
                ])
                ->sortByDesc('count')
                ->take(5)
                ->values(),
        ];
    }

    /**
     * The 5 students who missed the most bookings.
     */
    private function noShowStudents(Collection $bookings): Collection
    {
        return $bookings->where('status', SeatBooking::STATUS_NO_SHOW)
            ->groupBy('user_id')
            ->map(fn ($group) => [
                'name' => $group->first()->user->name,
                'email' => $group->first()->user->email,
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->take(5)
            ->values();
    }
}