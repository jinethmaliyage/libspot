<?php

namespace Tests\Feature;

use App\Models\Seat;
use App\Models\SeatBooking;
use App\Models\User;
use App\Models\Zone;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatBookingTest extends TestCase
{
    use RefreshDatabase;

    private Zone $zone;
    private Seat $seat;
    private User $student;

    // Runs before every test
    protected function setUp(): void
    {
        parent::setUp();

        // Pretend it is always Monday 11 January 2027, 9:40 AM
        $this->travelTo(Carbon::parse('2027-01-11 09:40:00'));

        $this->zone = Zone::create(['name' => 'Quiet Zone']);
        $this->seat = $this->makeSeat('Q-01');
        $this->student = $this->makeStudent();
    }

    private function makeStudent(array $extra = []): User
    {
        return User::factory()->create(['role' => User::ROLE_STUDENT] + $extra);
    }

    private function makeSeat(string $code, bool $active = true): Seat
    {
        return $this->zone->seats()->create(['code' => $code, 'is_active' => $active]);
    }

    // Saves a booking straight into the database
    private function makeBooking(User $user, Seat $seat, string $date, int $start, int $end): SeatBooking
    {
        return SeatBooking::create([
            'user_id' => $user->id,
            'seat_id' => $seat->id,
            'booking_date' => $date,
            'start_hour' => $start,
            'end_hour' => $end,
            'status' => SeatBooking::STATUS_BOOKED,
        ]);
    }

    // Books through the website, like a real student
    private function book(User $user, Seat $seat, string $date, int $start, int $hours)
    {
        return $this->actingAs($user)->post('/bookings', [
            'seat_id' => $seat->id,
            'date' => $date,
            'start_hour' => $start,
            'hours' => $hours,
        ]);
    }

    public function test_student_can_book_a_free_seat(): void
    {
        $this->book($this->student, $this->seat, '2027-01-12', 10, 2)
            ->assertRedirect('/bookings');

        $this->assertDatabaseHas('seat_bookings', [
            'user_id' => $this->student->id,
            'seat_id' => $this->seat->id,
            'start_hour' => 10,
            'end_hour' => 12,
            'status' => 'booked',
        ]);
    }

    public function test_two_students_cannot_book_the_same_seat_at_the_same_time(): void
    {
        $this->makeBooking($this->makeStudent(), $this->seat, '2027-01-12', 9, 11);

        $this->book($this->student, $this->seat, '2027-01-12', 10, 1)
            ->assertSessionHasErrors('booking');

        $this->assertSame(1, SeatBooking::count());
    }

    public function test_back_to_back_bookings_are_allowed(): void
    {
        $this->makeBooking($this->makeStudent(), $this->seat, '2027-01-12', 9, 11);

        $this->book($this->student, $this->seat, '2027-01-12', 11, 1)
            ->assertSessionHasNoErrors();

        $this->assertSame(2, SeatBooking::count());
    }

    public function test_student_cannot_be_in_two_seats_at_once(): void
    {
        $this->makeBooking($this->student, $this->seat, '2027-01-12', 10, 11);

        $this->book($this->student, $this->makeSeat('Q-02'), '2027-01-12', 10, 1)
            ->assertSessionHasErrors('booking');
    }

    public function test_student_cannot_book_more_than_three_hours_a_day(): void
    {
        $this->makeBooking($this->student, $this->seat, '2027-01-12', 9, 11);

        // 2 hours used, so 2 more would make 4
        $this->book($this->student, $this->seat, '2027-01-12', 14, 2)
            ->assertSessionHasErrors('booking');
    }

    public function test_student_cannot_book_a_time_that_has_passed(): void
    {
        $this->book($this->student, $this->seat, '2027-01-11', 8, 1)
            ->assertSessionHasErrors('booking');
    }

    public function test_student_cannot_book_after_closing_time(): void
    {
        // 7 PM for 2 hours would end at 9 PM, but the library closes at 8 PM
        $this->book($this->student, $this->seat, '2027-01-12', 19, 2)
            ->assertSessionHasErrors('booking');
    }

    public function test_disabled_seat_cannot_be_booked(): void
    {
        $this->book($this->student, $this->makeSeat('Q-03', false), '2027-01-12', 10, 1)
            ->assertSessionHasErrors('booking');
    }

    public function test_student_can_cancel_early_enough(): void
    {
        $booking = $this->makeBooking($this->student, $this->seat, '2027-01-12', 10, 11);

        $this->actingAs($this->student)->patch("/bookings/{$booking->id}/cancel");

        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_student_cannot_cancel_less_than_30_minutes_before(): void
    {
        // It is 9:40 and this starts at 10:00, only 20 minutes away
        $booking = $this->makeBooking($this->student, $this->seat, '2027-01-11', 10, 11);

        $this->actingAs($this->student)
            ->patch("/bookings/{$booking->id}/cancel")
            ->assertSessionHasErrors('booking');

        $this->assertSame('booked', $booking->fresh()->status);
    }

    public function test_student_cannot_cancel_another_students_booking(): void
    {
        $booking = $this->makeBooking($this->makeStudent(), $this->seat, '2027-01-12', 10, 11);

        $this->actingAs($this->student)
            ->patch("/bookings/{$booking->id}/cancel")
            ->assertForbidden();
    }

    public function test_third_no_show_blocks_the_student(): void
    {
        $student = $this->makeStudent(['no_show_strikes' => 2]);
        $missed = $this->makeBooking($student, $this->seat, '2027-01-11', 8, 9);
        $future = $this->makeBooking($student, $this->seat, '2027-01-12', 10, 11);
        $librarian = User::factory()->create(['role' => User::ROLE_LIBRARIAN]);

        $this->actingAs($librarian)->patch("/librarian/attendance/{$missed->id}/no-show");

        $this->assertTrue($student->fresh()->isBlocked());
        $this->assertSame('cancelled', $future->fresh()->status);
    }

    public function test_blocked_student_cannot_book(): void
    {
        $blocked = $this->makeStudent(['blocked_until' => now()->addDays(3)]);

        $this->book($blocked, $this->seat, '2027-01-12', 10, 1)
            ->assertSessionHasErrors('booking');

        $this->assertSame(0, SeatBooking::count());
    }
}