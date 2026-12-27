@php
    // The same cover colours as the student Books page
    $covers = ['bg-navy', 'bg-orange-800', 'bg-indigo-700', 'bg-navy-dark', 'bg-teal-800'];
@endphp

<x-app-layout>
    <div class="min-h-screen bg-lavender pb-16">
        <div class="max-w-[1312px] mx-auto px-4 sm:px-6 pt-6">

            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-navy">Books</h1>
                <a href="{{ route('librarian.books.create') }}" class="rounded-2xl bg-brand px-7 py-4 text-lg font-bold text-white transition hover:bg-navy">Add a book</a>
            </div>

            {{-- Messages --}}
            @if (session('success'))
                <p class="mt-5 rounded-2xl bg-green-100 px-5 py-4 font-medium text-green-900">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p class="mt-5 rounded-2xl bg-red-100 px-5 py-4 font-medium text-red-900">{{ session('error') }}</p>
            @endif

            {{-- Search --}}
            <form method="GET" action="{{ route('librarian.books.index') }}" class="mt-6 flex flex-col gap-3 rounded-[26px] bg-white p-4 shadow-lg shadow-navy-dark/10 sm:flex-row">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search by title, author or ISBN" aria-label="Search books"
                    class="min-h-[60px] min-w-0 flex-1 rounded-2xl border-0 bg-slate-100 px-5 text-lg font-medium text-navy placeholder:text-slate-500 focus:ring-2 focus:ring-navy">
                <button type="submit" class="min-h-[60px] rounded-2xl bg-navy px-12 text-xl font-bold text-white transition hover:bg-brand">Search</button>
            </form>

            <p class="mt-5 text-lg text-slate-600">
                {{ $books->total() }} {{ Str::plural('book', $books->total()) }}{{ $search !== '' ? ' found for "'.$search.'".' : ' in the library.' }}
                @if ($search !== '')
                    <a href="{{ route('librarian.books.index') }}" class="font-semibold text-navy underline">Show all books</a>
                @endif
            </p>

            @if ($books->isNotEmpty())
                <ul class="mt-4 divide-y divide-lavender rounded-[22px] bg-white px-6 shadow-lg shadow-navy-dark/10">
                    @foreach ($books as $book)
                        @php($available = max(0, $book->total_copies - $book->held_count))
                        <li class="flex flex-wrap items-center gap-x-6 gap-y-3 py-4">
                            <div class="flex min-w-[240px] flex-[1.6] items-center gap-4">
                                <span class="h-16 w-11 shrink-0 rounded-l-sm rounded-r-md border-l-4 border-white/25 shadow-md {{ $covers[$book->id % count($covers)] }}" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <p class="text-lg font-semibold leading-snug text-navy">{{ $book->title }}</p>
                                    <p class="text-slate-500">{{ $book->author }}</p>
                                </div>
                            </div>
                            <div class="min-w-[180px] flex-1">
                                <p class="font-semibold text-orange-800">{{ $book->category ?? 'No category' }}</p>
                                <p class="text-slate-500">{{ $book->isbn ? 'ISBN '.$book->isbn : 'No ISBN' }}</p>
                            </div>
                            <p class="flex w-full items-center gap-2 font-medium text-slate-600 sm:w-40">
                                <span class="h-3 w-3 rounded-sm {{ $available > 0 ? 'bg-green-600' : 'bg-red-600' }}"></span>
                                {{ $available }} of {{ $book->total_copies }} available
                            </p>
                            <div class="flex gap-2">
                                <a href="{{ route('librarian.books.edit', $book) }}" aria-label="Edit {{ $book->title }}" class="rounded-xl bg-navy px-5 py-2.5 font-semibold text-white transition hover:bg-brand">Edit</a>
                                <form method="POST" action="{{ route('librarian.books.destroy', $book) }}" onsubmit="return confirm('Delete this book?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Delete {{ $book->title }}" class="rounded-xl border-2 border-lavender px-5 py-2 font-semibold text-red-700 transition hover:border-red-700">Delete</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-8">{{ $books->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>