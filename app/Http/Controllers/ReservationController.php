<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookReservation;
use App\Services\BookReservationService;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(private BookReservationService $reservations)
    {
    }

    /**
     * "Book Catalogue". Search books and see free copies.
     */
    public function catalogue(Request $request)
    {
        $search = trim((string) $request->input('q'));

        $books = Book::query()
            ->withCount(['reservations as held_count' => fn ($q) => $q->holdingCopy()])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%");
                });
            })
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        // Books this student is already holding, so we can show "Reserved by you"
        $myBookIds = $request->user()
            ->bookReservations()
            ->holdingCopy()
            ->pluck('book_id')
            ->all();

        return view('catalogue.index', compact('books', 'search', 'myBookIds'));
    }

    /**
     * Reserve a book.
     */
    public function reserve(Request $request, Book $book)
    {
        $reservation = $this->reservations->reserve($request->user(), $book);

        return redirect()
            ->route('reservations.index')
            ->with('success', "\"{$book->title}\" is reserved for you. Please collect it before {$reservation->expires_at->format('D, j M, g:i A')}.");
    }

    /**
     * "My Reservations". The student's own reservations, newest first.
     */
    public function index(Request $request)
    {
        $reservations = $request->user()
            ->bookReservations()
            ->with('book')
            ->latest()
            ->get();

        return view('reservations.index', compact('reservations'));
    }

    /**
     * Cancel one of the student's own reservations.
     */
    public function cancel(Request $request, BookReservation $reservation)
    {
        // A student can only cancel their OWN reservation
        abort_unless($reservation->user_id === $request->user()->id, 403);

        $this->reservations->cancel($reservation);

        return back()->with('success', 'Reservation cancelled.');
    }
}