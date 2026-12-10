<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    /**
     * List books with search and pages.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q'));

        $books = Book::query()
            // Count copies being held or borrowed right now
            ->withCount(['reservations as held_count' => fn ($q) => $q->holdingCopy()])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%");
                });
            })
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString(); // keep the search when changing pages

        return view('librarian.books.index', compact('books', 'search'));
    }

    public function create()
    {
        return view('librarian.books.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        Book::create($validated);

        return redirect()
            ->route('librarian.books.index')
            ->with('success', 'Book added successfully.');
    }

    public function edit(Book $book)
    {
        return view('librarian.books.edit', compact('book'));
    }

    public function update(Request $request, Book $book)
    {
        // Copies can't go below the number currently held or borrowed
        $held = $book->reservations()->holdingCopy()->count();

        $validated = $request->validate($this->rules($book, max(1, $held)), [
            'total_copies.min' => "At least :min copies are needed, because {$held} are reserved or borrowed right now.",
        ]);

        $book->update($validated);

        return redirect()
            ->route('librarian.books.index')
            ->with('success', 'Book updated successfully.');
    }

    public function destroy(Book $book)
    {
        if ($book->reservations()->exists()) {
            return redirect()
                ->route('librarian.books.index')
                ->with('error', 'This book has reservation history, so it cannot be deleted.');
        }

        $book->delete();

        return redirect()
            ->route('librarian.books.index')
            ->with('success', 'Book deleted successfully.');
    }

    /**
     * Validation rules, shared by add and edit.
     */
    private function rules(?Book $book = null, int $minCopies = 1): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:20', Rule::unique('books', 'isbn')->ignore($book?->id)],
            'category' => ['nullable', 'string', 'max:100'],
            'total_copies' => ['required', 'integer', "min:{$minCopies}", 'max:999'],
        ];
    }
}