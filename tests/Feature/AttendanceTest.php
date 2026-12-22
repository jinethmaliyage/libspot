<?php

namespace Tests\Feature;

use App\Models\SeatBooking;
use App\Models\User;
use App\Models\Zone;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $librarian;

    protected function setUp(): void
    {
        parent::setUp();

        // Pretend it is always Monday 11 January 2027, 9:40 AM
        $this->travelTo(Carbon::parse('2027-01-11 09:40:00'));

        $this->student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $this->librarian = User::factory()->create(['role' => User::ROLE_LIBRARIAN]);
    }

    // Makes a one hour booking for today
    private function bookingToday(int $startHour): SeatBooking
    {
        $zone = Zone::create(['name' => 'Quiet Zone']);
        $seat = $zone->seats()->create(['code' => 'Q-01']);

        return SeatBooking::create([
            'user_id' => $this->student->id,
            'seat_id' => $seat->id,
            'booking_date' => '2027-01-11',
            'start_hour' => $startHour,
            'end_hour' => $startHour + 1,
            'status' => SeatBooking::STATUS_BOOKED,
        ]);
    }

    public function test_no_show_after_the_start_time_adds_a_strike(): void
    {
        $booking = $this->bookingToday(8);

        $this->actingAs($this->librarian)
            ->patch("/librarian/attendance/{$booking->id}/no-show");

        $this->assertSame('no_show', $booking->fresh()->status);
        $this->assertSame(1, $this->student->fresh()->no_show_strikes);
    }

    public function test_no_show_is_refused_before_the_booking_starts(): void
    {
        $booking = $this->bookingToday(10);

        $this->actingAs($this->librarian)
            ->patch("/librarian/attendance/{$booking->id}/no-show")
            ->assertSessionHasErrors('booking');

        $this->assertSame('booked', $booking->fresh()->status);
        $this->assertSame(0, $this->student->fresh()->no_show_strikes);
    }

    public function test_student_who_arrives_early_can_be_marked_attended(): void
    {
        $booking = $this->bookingToday(10);

        $this->actingAs($this->librarian)
            ->patch("/librarian/attendance/{$booking->id}/attended");

        $this->assertSame('attended', $booking->fresh()->status);
    }

    public function test_a_booking_cannot_be_marked_twice(): void
    {
        $booking = $this->bookingToday(8);
        $this->actingAs($this->librarian);

        $this->patch("/librarian/attendance/{$booking->id}/attended");
        $this->patch("/librarian/attendance/{$booking->id}/no-show")
            ->assertSessionHasErrors('booking');

        $this->assertSame('attended', $booking->fresh()->status);
    }

    public function test_student_cannot_mark_attendance(): void
    {
        $booking = $this->bookingToday(8);

        $this->actingAs($this->student)
            ->patch("/librarian/attendance/{$booking->id}/attended")
            ->assertForbidden();
    }
}