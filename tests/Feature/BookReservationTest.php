<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookReservationTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $librarian;

    protected function setUp(): void
    {
        parent::setUp();

        // Pretend it is Monday 11 January 2027, 9:40 AM
        $this->travelTo(Carbon::parse('2027-01-11 09:40:00'));

        $this->student = $this->makeStudent();
        $this->librarian = User::factory()->create(['role' => User::ROLE_LIBRARIAN]);
    }

    private function makeStudent(): User
    {
        return User::factory()->create(['role' => User::ROLE_STUDENT]);
    }

    private function makeBook(string $title = 'Clean Code', int $copies = 1): Book
    {
        return Book::create([
            'title' => $title,
            'author' => 'Test Author',
            'total_copies' => $copies,
        ]);
    }

    // Saves a reservation straight into the database
    private function makeReservation(User $user, Book $book): BookReservation
    {
        return BookReservation::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => BookReservation::STATUS_RESERVED,
            'expires_at' => now()->addHours(48),
        ]);
    }

    // Reserves through the website, like a real student
    private function reserve(User $user, Book $book)
    {
        return $this->actingAs($user)->post("/catalogue/{$book->id}/reserve");
    }

    public function test_student_can_reserve_a_book_for_48_hours(): void
    {
        $this->reserve($this->student, $this->makeBook())
            ->assertRedirect('/reservations');

        $reservation = BookReservation::first();

        $this->assertSame('reserved', $reservation->status);
        $this->assertSame('2027-01-13 09:40', $reservation->expires_at->format('Y-m-d H:i'));
    }

    public function test_last_copy_can_only_go_to_one_student(): void
    {
        $book = $this->makeBook();
        $this->makeReservation($this->makeStudent(), $book);

        $this->reserve($this->student, $book)
            ->assertSessionHasErrors('reservation');

        $this->assertSame(1, BookReservation::count());
    }

    public function test_copy_is_free_again_after_48_hours(): void
    {
        $book = $this->makeBook();
        $old = $this->makeReservation($this->makeStudent(), $book);

        // Jump 49 hours into the future
        $this->travelTo(now()->addHours(49));

        $this->assertTrue($old->fresh()->isExpired());

        $this->reserve($this->student, $book)
            ->assertSessionHasNoErrors();
    }

    public function test_student_cannot_reserve_the_same_book_twice(): void
    {
        $book = $this->makeBook('Clean Code', 5);
        $this->makeReservation($this->student, $book);

        $this->reserve($this->student, $book)
            ->assertSessionHasErrors('reservation');
    }

    public function test_student_cannot_hold_more_than_three_books(): void
    {
        foreach (['Book A', 'Book B', 'Book C'] as $title) {
            $this->makeReservation($this->student, $this->makeBook($title));
        }

        $this->reserve($this->student, $this->makeBook('Book D'))
            ->assertSessionHasErrors('reservation');

        $this->assertSame(3, BookReservation::count());
    }

    public function test_cancelling_frees_the_copy(): void
    {
        $book = $this->makeBook();
        $reservation = $this->makeReservation($this->student, $book);

        $this->actingAs($this->student)
            ->patch("/reservations/{$reservation->id}/cancel");

        $this->assertSame('cancelled', $reservation->fresh()->status);
        $this->assertSame(1, $book->availableCopies());
    }

    public function test_student_cannot_cancel_another_students_reservation(): void
    {
        $reservation = $this->makeReservation($this->makeStudent(), $this->makeBook());

        $this->actingAs($this->student)
            ->patch("/reservations/{$reservation->id}/cancel")
            ->assertForbidden();
    }

    public function test_librarian_can_mark_a_book_collected_then_returned(): void
    {
        $book = $this->makeBook();
        $reservation = $this->makeReservation($this->student, $book);
        $this->actingAs($this->librarian);

        $this->patch("/librarian/reservations/{$reservation->id}/collect");
        $this->assertSame('collected', $reservation->fresh()->status);
        $this->assertSame(0, $book->availableCopies());

        $this->patch("/librarian/reservations/{$reservation->id}/return");
        $this->assertSame('returned', $reservation->fresh()->status);
        $this->assertSame(1, $book->availableCopies());
    }

    public function test_expired_reservation_cannot_be_collected(): void
    {
        $reservation = $this->makeReservation($this->student, $this->makeBook());

        $this->travelTo(now()->addHours(49));

        $this->actingAs($this->librarian)
            ->patch("/librarian/reservations/{$reservation->id}/collect")
            ->assertSessionHasErrors('reservation');
    }

    public function test_copies_cannot_go_below_the_number_being_held(): void
    {
        $book = $this->makeBook('Clean Code', 2);
        $this->makeReservation($this->student, $book);
        $this->makeReservation($this->makeStudent(), $book);

        $this->actingAs($this->librarian)
            ->put("/librarian/books/{$book->id}", [
                'title' => 'Clean Code',
                'author' => 'Test Author',
                'total_copies' => 1,
            ])
            ->assertSessionHasErrors('total_copies');
    }

    public function test_book_with_history_cannot_be_deleted(): void
    {
        $book = $this->makeBook();
        $this->makeReservation($this->student, $book);

        $this->actingAs($this->librarian)
            ->delete("/librarian/books/{$book->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }
}