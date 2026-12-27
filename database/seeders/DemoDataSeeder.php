<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Seat;
use App\Models\SeatBooking;
use App\Models\User;
use App\Models\Zone;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Fills LibSpot with realistic demo data, so it looks like a
 * library that has been running for a few weeks.
 *
 * Run it with: php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Same "random" data every time you run it
        mt_srand(2026);

        DB::transaction(function () {
            $seats = $this->seedZonesAndSeats();
            $books = $this->seedBooks();
            $students = $this->seedStudents();

            // Start fresh for the demo students only
            $ids = $students->pluck('id');
            SeatBooking::whereIn('user_id', $ids)->delete();
            BookReservation::whereIn('user_id', $ids)->delete();

            $this->seedSeatBookings($students, $seats);
            $this->seedReservations($students, $books);
            $this->seedStrikesAndBlock($students);
        });

        $this->command->info('Demo data is ready.');
    }

    /**
     * 3 zones with 18 seats.
     */
    private function seedZonesAndSeats(): Collection
    {
        $layout = [
            'Quiet Zone' => ['Silent individual study', 'Q', 8],
            'Group Study Zone' => ['Discussion allowed', 'G', 6],
            'Computer Zone' => ['Seats with PCs', 'C', 4],
        ];

        foreach ($layout as $name => [$description, $prefix, $count]) {
            $zone = Zone::firstOrCreate(['name' => $name], ['description' => $description]);

            for ($i = 1; $i <= $count; $i++) {
                Seat::firstOrCreate(
                    ['code' => sprintf('%s-%02d', $prefix, $i)],
                    ['zone_id' => $zone->id, 'is_active' => true]
                );
            }
        }

        return Seat::where('is_active', true)->get()->values();
    }

    /**
     * 16 books. Books with an ISBN are matched by ISBN, others by title,
     * so running this again updates them instead of making copies.
     */
    private function seedBooks(): Collection
    {
        $books = [
            ['Clean Code', 'Robert C. Martin', '9780132350884', 'Programming', 3],
            ['Introduction to Algorithms', 'Thomas H. Cormen', '9780262046305', 'Computer Science', 2],
            ['Database System Concepts', 'Abraham Silberschatz', null, 'Databases', 2],
            ['The Pragmatic Programmer', 'Andrew Hunt and David Thomas', null, 'Programming', 2],
            ['Design Patterns', 'Erich Gamma and others', null, 'Software Engineering', 1],
            ['Refactoring', 'Martin Fowler', null, 'Software Engineering', 1],
            ['Head First Java', 'Kathy Sierra and Bert Bates', null, 'Programming', 3],
            ['Computer Networking: A Top-Down Approach', 'James Kurose and Keith Ross', null, 'Networking', 2],
            ['Operating System Concepts', 'Abraham Silberschatz', null, 'Computer Science', 2],
            ['Artificial Intelligence: A Modern Approach', 'Stuart Russell and Peter Norvig', null, 'Artificial Intelligence', 1],
            ["Don't Make Me Think", 'Steve Krug', null, 'UX Design', 2],
            ['The Design of Everyday Things', 'Don Norman', null, 'UX Design', 1],
            ['Business Analysis', 'Debra Paul and others', null, 'Business Analysis', 2],
            ['User Stories Applied', 'Mike Cohn', null, 'Agile', 1],
            ['Scrum: The Art of Doing Twice the Work in Half the Time', 'Jeff Sutherland', null, 'Agile', 1],
            ['Laravel: Up & Running', 'Matt Stauffer', null, 'Web Development', 2],
        ];

        foreach ($books as [$title, $author, $isbn, $category, $copies]) {
            $data = ['title' => $title, 'author' => $author, 'category' => $category, 'total_copies' => $copies];

            $isbn
                ? Book::updateOrCreate(['isbn' => $isbn], $data)
                : Book::updateOrCreate(['title' => $title], $data);
        }

        return Book::all()->values();
    }

    /**
     * 12 demo students. On your computer their password is "password".
     * Online it is random, so nobody can log in as them.
     */
    private function seedStudents(): Collection
    {
        $names = [
            'Nimali Perera', 'Kasun Silva', 'Tharushi Fernando', 'Dilan Jayasinghe',
            'Sachini Wickramasinghe', 'Ravindu Bandara', 'Ishara Gunawardena', 'Hasini Rathnayake',
            'Chamod Herath', 'Nethmi Dissanayake', 'Pasindu Karunaratne', 'Ayesha Rizvi',
        ];

        return collect($names)->map(function (string $name) {
            $email = strtolower(str_replace(' ', '.', $name)) . '@demo.libspot.test';

            $user = User::firstOrNew(['email' => $email]);
            $user->name = $name;
            $user->password = app()->isProduction() ? Str::random(40) : 'password';
            $user->role = User::ROLE_STUDENT;
            $user->email_verified_at = now();
            $user->no_show_strikes = 0;
            $user->blocked_until = null;
            $user->save();

            return $user;
        })->values();
    }

    /**
     * About 3 weeks of past bookings, plus 5 days ahead.
     * Follows the rules. No double booking, max 3 hours a day per student.
     */
    private function seedSeatBookings(Collection $students, Collection $seats): void
    {
        $close = (int) config('libspot.close_hour');
        $seatBusy = [];  // "seatId|date" => hours used
        $userBusy = [];  // "userId|date" => hours used

        // Seats that real students already booked are not free
        SeatBooking::whereNot('status', SeatBooking::STATUS_CANCELLED)->get()->each(function ($booking) use (&$seatBusy) {
            $key = $booking->seat_id . '|' . $booking->booking_date->toDateString();
            $seatBusy[$key] = array_merge($seatBusy[$key] ?? [], range($booking->start_hour, $booking->end_hour - 1));
        });

        for ($day = -21; $day <= 5; $day++) {
            $date = today()->addDays($day);
            $attempts = $date->isWeekend() ? mt_rand(5, 9) : mt_rand(14, 22);

            for ($n = 0; $n < $attempts; $n++) {
                $student = $students[mt_rand(0, $students->count() - 1)];
                $seat = $seats[mt_rand(0, $seats->count() - 1)];
                $start = $this->busyHour();
                $end = min($start + (mt_rand(1, 100) <= 70 ? 1 : 2), $close);
                $hours = range($start, $end - 1);

                $seatKey = $seat->id . '|' . $date->toDateString();
                $userKey = $student->id . '|' . $date->toDateString();

                $seatTaken = array_intersect($hours, $seatBusy[$seatKey] ?? []);
                $studentBusy = array_intersect($hours, $userBusy[$userKey] ?? []);
                $tooManyHours = count($userBusy[$userKey] ?? []) + count($hours) > 3;

                if ($seatTaken || $studentBusy || $tooManyHours) {
                    continue; // this booking would break a rule, so skip it
                }

                $seatBusy[$seatKey] = array_merge($seatBusy[$seatKey] ?? [], $hours);
                $userBusy[$userKey] = array_merge($userBusy[$userKey] ?? [], $hours);

                $startsAt = $date->copy()->setTime($start, 0);
                $createdAt = $startsAt->copy()->subDays(mt_rand(0, 3))->subHours(mt_rand(1, 12));
                if ($createdAt->isFuture()) {
                    $createdAt = now()->subHours(mt_rand(1, 24));
                }

                $booking = new SeatBooking();
                $booking->forceFill([
                    'user_id' => $student->id,
                    'seat_id' => $seat->id,
                    'booking_date' => $date->toDateString(),
                    'start_hour' => $start,
                    'end_hour' => $end,
                    'status' => $this->bookingStatus($startsAt),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                $booking->save();
            }
        }
    }

    /**
     * Pick a start hour. Afternoons are busier, just like a real library.
     */
    private function busyHour(): int
    {
        // Weight for each start hour from 8 AM to 7 PM
        $weights = [8 => 1, 9 => 2, 10 => 4, 11 => 4, 12 => 3, 13 => 5, 14 => 7, 15 => 7, 16 => 5, 17 => 4, 18 => 3, 19 => 1];
        $roll = mt_rand(1, array_sum($weights));

        foreach ($weights as $hour => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return $hour;
            }
        }

        return 14;
    }

    /**
     * A realistic status for a booking, based on when it starts.
     */
    private function bookingStatus(Carbon $startsAt): string
    {
        $roll = mt_rand(1, 100);

        // Not started yet
        if ($startsAt->isFuture()) {
            return $roll <= 90 ? SeatBooking::STATUS_BOOKED : SeatBooking::STATUS_CANCELLED;
        }

        // Earlier today. Some are not marked by the librarian yet.
        if ($startsAt->isToday()) {
            return match (true) {
                $roll <= 55 => SeatBooking::STATUS_ATTENDED,
                $roll <= 65 => SeatBooking::STATUS_NO_SHOW,
                default => SeatBooking::STATUS_BOOKED,
            };
        }

        // A past day
        return match (true) {
            $roll <= 82 => SeatBooking::STATUS_ATTENDED,
            $roll <= 92 => SeatBooking::STATUS_NO_SHOW,
            default => SeatBooking::STATUS_CANCELLED,
        };
    }

    /**
     * Book reservation history plus what's happening right now.
     * Never holds more copies than a book has, and max 3 per student.
     */
    private function seedReservations(Collection $students, Collection $books): void
    {
        $holdHours = (int) config('libspot.reservation_hold_hours');
        $max = (int) config('libspot.max_active_reservations');
        $holding = []; // studentId => number of books held now

        foreach ($books as $book) {

            // History (finished reservations)
            for ($i = 0, $events = mt_rand(2, 6); $i < $events; $i++) {
                $student = $students[mt_rand(0, $students->count() - 1)];
                $reservedAt = now()->subDays(mt_rand(4, 30))->setTime(mt_rand(8, 19), mt_rand(0, 59));
                $roll = mt_rand(1, 100);

                $data = [
                    'user_id' => $student->id,
                    'book_id' => $book->id,
                    'expires_at' => $reservedAt->copy()->addHours($holdHours),
                    'created_at' => $reservedAt,
                    'updated_at' => $reservedAt,
                ];

                if ($roll <= 60) {
                    // Collected and returned
                    $collectedAt = $reservedAt->copy()->addHours(mt_rand(2, 40));
                    $returnedAt = $collectedAt->copy()->addDays(mt_rand(1, 10));
                    if ($returnedAt->isFuture()) {
                        $returnedAt = now()->subHours(2);
                    }
                    $data += [
                        'status' => BookReservation::STATUS_RETURNED,
                        'collected_at' => $collectedAt,
                        'returned_at' => $returnedAt,
                    ];
                } elseif ($roll <= 75) {
                    $data['status'] = BookReservation::STATUS_CANCELLED;
                } else {
                    // Never collected, so it expired after 48 hours
                    $data['status'] = BookReservation::STATUS_RESERVED;
                }

                $reservation = new BookReservation();
                $reservation->forceFill($data);
                $reservation->save();
            }

            // Happening now (within the number of copies)
            $copiesHeld = $book->reservations()
                ->whereNotIn('user_id', $students->pluck('id'))
                ->holdingCopy()
                ->count();
            $usedStudents = [];

            foreach (['collected' => 45, 'reserved' => 50] as $kind => $chance) {
                if ($copiesHeld >= $book->total_copies || mt_rand(1, 100) > $chance) {
                    continue;
                }

                $student = $students->first(fn ($s) => ($holding[$s->id] ?? 0) < $max
                    && ! in_array($s->id, $usedStudents)
                    && mt_rand(1, 100) <= 40);

                if (! $student) {
                    continue;
                }

                if ($kind === 'collected') {
                    $reservedAt = now()->subDays(mt_rand(3, 8));
                    $extra = [
                        'status' => BookReservation::STATUS_COLLECTED,
                        'collected_at' => $reservedAt->copy()->addHours(mt_rand(2, 30)),
                    ];
                } else {
                    $reservedAt = now()->subHours(mt_rand(2, 40));
                    $extra = ['status' => BookReservation::STATUS_RESERVED];
                }

                $reservation = new BookReservation();
                $reservation->forceFill([
                    'user_id' => $student->id,
                    'book_id' => $book->id,
                    'expires_at' => $reservedAt->copy()->addHours($holdHours),
                    'created_at' => $reservedAt,
                    'updated_at' => $reservedAt,
                ] + $extra);
                $reservation->save();

                $copiesHeld++;
                $usedStudents[] = $student->id;
                $holding[$student->id] = ($holding[$student->id] ?? 0) + 1;
            }
        }
    }

    /**
     * Give strikes for recent no-shows, and block one student.
     */
    private function seedStrikesAndBlock(Collection $students): void
    {
        $limit = (int) config('libspot.no_show_limit');

        foreach ($students as $student) {
            $missed = $student->seatBookings()
                ->where('status', SeatBooking::STATUS_NO_SHOW)
                ->whereDate('booking_date', '>=', today()->subDays(30)->toDateString())
                ->count();

            $student->no_show_strikes = min($missed, $limit - 1);
            $student->save();
        }

        // One student reached the limit and is blocked
        $blocked = $students->firstWhere('name', 'Ravindu Bandara');
        $blocked->no_show_strikes = 0;
        $blocked->blocked_until = now()->addDays(3);
        $blocked->save();

        // Their future bookings are freed, just like in the real app
        $blocked->seatBookings()
            ->where('status', SeatBooking::STATUS_BOOKED)
            ->whereDate('booking_date', '>', today()->toDateString())
            ->update(['status' => SeatBooking::STATUS_CANCELLED]);
    }
}