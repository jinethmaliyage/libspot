@php
    // Cover colours. Each book always gets the same colour
    $covers = ['bg-navy', 'bg-orange-800', 'bg-indigo-700', 'bg-navy-dark', 'bg-teal-800'];
@endphp

<x-app-layout>
    <div class="min-h-screen bg-lavender pb-16">
        <div class="max-w-[1312px] mx-auto px-4 sm:px-6 pt-6">

            <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-navy">Find a book</h1>
            <p class="mt-3 text-lg text-slate-600">Reserve it here, then collect it within {{ config('libspot.reservation_hold_hours') }} hours.</p>

            {{-- Error messages from the reservation rules --}}
            @if ($errors->any())
                <p class="mt-5 rounded-2xl bg-red-100 px-5 py-4 font-medium text-red-900">{{ $errors->first() }}</p>
            @endif

            {{-- Search --}}
            <form method="GET" action="{{ route('catalogue.index') }}" class="mt-6 flex flex-col gap-3 rounded-[26px] bg-white p-4 shadow-lg shadow-navy-dark/10 sm:flex-row">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search by title, author or ISBN" aria-label="Search books"
                    class="min-h-[60px] min-w-0 flex-1 rounded-2xl border-0 bg-slate-100 px-5 text-lg font-medium text-navy placeholder:text-slate-500 focus:ring-2 focus:ring-navy">
                <button type="submit" class="min-h-[60px] rounded-2xl bg-navy px-12 text-xl font-bold text-white transition hover:bg-brand">Search</button>
            </form>

            @if ($search !== '')
                <p class="mt-5 text-lg text-slate-600">
                    {{ $books->total() }} {{ Str::plural('book', $books->total()) }} found for "{{ $search }}".
                    <a href="{{ route('catalogue.index') }}" class="font-semibold text-navy underline">Show all books</a>
                </p>
            @endif

            @if ($books->isEmpty())
                <div class="mt-6 rounded-[22px] bg-white p-8 shadow-lg shadow-navy-dark/10">
                    <p class="text-xl font-bold text-navy">No books here</p>
                    <p class="mt-1 text-slate-500">{{ $search !== '' ? 'Try a shorter word, or search by the author.' : 'The librarian has not added any books yet.' }}</p>
                </div>
            @else
                {{-- One card for each book --}}
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($books as $book)
                        @php($available = max(0, $book->total_copies - $book->held_count))

                        <article class="group flex flex-col rounded-[24px] bg-white p-4 shadow-lg shadow-navy-dark/10">

                            {{-- Book cover --}}
                            <div class="flex justify-center rounded-2xl bg-slate-100 py-6" aria-hidden="true">
                                <div class="flex h-44 w-[124px] flex-col justify-between rounded-l rounded-r-xl border-l-8 border-white/20 p-3 text-white shadow-xl shadow-navy-dark/40 transition duration-300 group-hover:-translate-y-1.5 group-hover:-rotate-3 {{ $covers[$book->id % count($covers)] }}">
                                    <span class="line-clamp-5 text-sm font-bold leading-tight">{{ $book->title }}</span>
                                    <span class="line-clamp-2 text-[11px] leading-tight">{{ $book->author }}</span>
                                </div>
                            </div>

                            <div class="flex flex-1 flex-col px-2 pt-4 pb-2">
                                <h2 class="text-lg font-bold leading-snug text-navy">{{ $book->title }}</h2>
                                <p class="mt-1 text-slate-500">{{ $book->author }}</p>
                                @if ($book->category)
                                    <p class="mt-1 text-sm font-semibold text-orange-800">{{ $book->category }}</p>
                                @endif

                                <p class="mt-auto flex items-center gap-2 pt-4 font-medium text-slate-600">
                                    <span class="h-3 w-3 rounded-sm {{ $available > 0 ? 'bg-green-600' : 'bg-red-600' }}"></span>
                                    {{ $available }} of {{ $book->total_copies }} available
                                </p>

                                @if (in_array($book->id, $myBookIds))
                                    <span class="mt-3 flex min-h-[48px] items-center justify-center rounded-xl bg-lavender font-bold text-navy">Already on your list</span>
                                @elseif ($available > 0)
                                    <form method="POST" action="{{ route('catalogue.reserve', $book) }}" class="mt-3" onsubmit="return confirm('Reserve this book?')">
                                        @csrf
                                        <button type="submit" aria-label="Reserve {{ $book->title }}" class="min-h-[48px] w-full rounded-xl bg-navy font-bold text-white transition hover:bg-brand">Reserve</button>
                                    </form>
                                @else
                                    <span class="mt-3 flex min-h-[48px] items-center justify-center rounded-xl bg-slate-100 font-semibold text-slate-500">All copies taken</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-8">{{ $books->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>