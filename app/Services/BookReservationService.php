<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All book reservation rules live here, in one place.
 */
class BookReservationService
{
    /**
     * Reserve a copy of a book for a student.
     */
    public function reserve(User $user, Book $book): BookReservation
    {
        return DB::transaction(function () use ($user, $book) {

            // Lock the book and the student, so two requests at the
            // same moment can't both take the last copy.
            $book = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();
            User::whereKey($user->id)->lockForUpdate()->first();

            // Rule 1. Not the same book twice
            $alreadyHas = $user->bookReservations()
                ->holdingCopy()
                ->where('book_id', $book->id)
                ->exists();

            if ($alreadyHas) {
                $this->fail('You already have this book reserved or borrowed.');
            }

            // Rule 2. Max books at once
            $max = (int) config('libspot.max_active_reservations');

            if ($user->bookReservations()->holdingCopy()->count() >= $max) {
                $this->fail("You can hold up to {$max} books at a time. Please collect, return or cancel one first.");
            }

            // Rule 3. A free copy must exist
            if ($book->availableCopies() < 1) {
                $this->fail("Sorry, all copies of \"{$book->title}\" are taken right now. Please try again later.");
            }

            return BookReservation::create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'status' => BookReservation::STATUS_RESERVED,
                'expires_at' => now()->addHours((int) config('libspot.reservation_hold_hours')),
            ]);
        });
    }

    /**
     * Cancel a reservation that hasn't been collected yet (student).
     */
    public function cancel(BookReservation $reservation): void
    {
        if ($reservation->status !== BookReservation::STATUS_RESERVED || $reservation->isExpired()) {
            $this->fail('Only active reservations that have not been collected can be cancelled.');
        }

        $reservation->update(['status' => BookReservation::STATUS_CANCELLED]);
    }

    /**
     * The student picked up the book (librarian).
     */
    public function markCollected(BookReservation $reservation): void
    {
        if ($reservation->status !== BookReservation::STATUS_RESERVED) {
            $this->fail('Only reserved books can be marked as collected.');
        }

        if ($reservation->isExpired()) {
            $this->fail('This reservation has expired. The student needs to reserve the book again.');
        }

        $reservation->update([
            'status' => BookReservation::STATUS_COLLECTED,
            'collected_at' => now(),
        ]);
    }

    /**
     * The student brought the book back (librarian).
     */
    public function markReturned(BookReservation $reservation): void
    {
        if ($reservation->status !== BookReservation::STATUS_COLLECTED) {
            $this->fail('Only collected books can be marked as returned.');
        }

        $reservation->update([
            'status' => BookReservation::STATUS_RETURNED,
            'returned_at' => now(),
        ]);
    }

    /**
     * Stop and show a friendly error message on the page.
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['reservation' => $message]);
    }
}