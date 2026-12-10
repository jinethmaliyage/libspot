<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Models\BookReservation;
use App\Services\BookReservationService;
use Illuminate\Http\Request;

class ReservationDeskController extends Controller
{
    public function __construct(private BookReservationService $reservations)
    {
    }

    /**
     * All reservations, with a filter and a search.
     */
    public function index(Request $request)
    {
        $show = $request->input('show', 'active');
        $search = trim((string) $request->input('q'));

        $query = BookReservation::with(['user', 'book'])->latest();

        if ($show === 'waiting') {
            // Reserved and still inside the 48 hours
            $query->where('status', BookReservation::STATUS_RESERVED)
                ->where('expires_at', '>', now());
        } elseif ($show === 'borrowed') {
            $query->where('status', BookReservation::STATUS_COLLECTED);
        } elseif ($show !== 'all') {
            // "active" = waiting + borrowed
            $show = 'active';
            $query->holdingCopy();
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('book', fn ($b) => $b->where('title', 'like', "%{$search}%"));
            });
        }

        $reservations = $query->paginate(15)->withQueryString();

        return view('librarian.reservations.index', compact('reservations', 'show', 'search'));
    }

    public function collect(BookReservation $reservation)
    {
        $this->reservations->markCollected($reservation);

        return back()->with('success', "\"{$reservation->book->title}\" marked as collected by {$reservation->user->name}.");
    }

    public function markReturned(BookReservation $reservation)
    {
        $this->reservations->markReturned($reservation);

        return back()->with('success', "\"{$reservation->book->title}\" marked as returned.");
    }
}