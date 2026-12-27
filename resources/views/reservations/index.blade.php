@php
    // Books the student is waiting for or has at home, then everything older
    [$current, $past] = $reservations->partition(fn ($reservation) => in_array($reservation->displayStatus(), ['reserved', 'collected']));

    $holdHours = (int) config('libspot.reservation_hold_hours');

    // The same cover colours as the Books page
    $covers = ['bg-navy', 'bg-orange-800', 'bg-indigo-700', 'bg-navy-dark', 'bg-teal-800'];

    // The words and colours for each status in the history
    $labels = [
        'returned' => ['Returned', 'bg-green-100 text-green-900'],
        'expired' => ['Not collected', 'bg-red-100 text-red-900'],
        'cancelled' => ['Cancelled', 'bg-slate-200 text-slate-700'],
    ];
@endphp

<x-app-layout>
    <div class="min-h-screen bg-lavender pb-16">
        <div class="max-w-[1312px] mx-auto px-4 sm:px-6 pt-6">

            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-navy">My reservations</h1>
                <a href="{{ route('catalogue.index') }}" class="rounded-2xl bg-brand px-7 py-4 text-lg font-bold text-white transition hover:bg-navy">Find a book</a>
            </div>

            {{-- Messages --}}
            @if (session('success'))
                <p class="mt-5 rounded-2xl bg-green-100 px-5 py-4 font-medium text-green-900">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <p class="mt-5 rounded-2xl bg-red-100 px-5 py-4 font-medium text-red-900">{{ $errors->first() }}</p>
            @endif

            {{-- Current books --}}
            <h2 class="mt-9 text-2xl font-bold text-navy">Your books now</h2>
            <div class="mt-4 grid gap-5 xl:grid-cols-2">
                @forelse ($current as $reservation)
                    @php
                        $waiting = $reservation->status === 'reserved';
                        $hoursLeft = $waiting ? (int) ceil(now()->diffInMinutes($reservation->expires_at) / 60) : 0;
                    @endphp
                    <article class="flex items-center gap-6 rounded-[22px] bg-white p-6 shadow-lg shadow-navy-dark/10">
                        <div class="flex h-[132px] w-[94px] shrink-0 -rotate-3 rounded-l rounded-r-lg border-l-[6px] border-white/20 p-2 text-[11px] font-bold leading-tight text-white shadow-xl {{ $covers[$reservation->book_id % count($covers)] }}" aria-hidden="true">
                            <span class="line-clamp-6">{{ $reservation->book->title }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xl font-bold leading-snug text-navy">{{ $reservation->book->title }}</p>
                            <p class="text-slate-500">{{ $reservation->book->author }}</p>

                            @if ($waiting)
                                <p class="mt-3 font-semibold text-navy">Collect by {{ $reservation->expires_at->format('D, j M, g:i A') }}</p>
                                <div class="mt-2 h-2 overflow-hidden rounded bg-lavender">
                                    <div class="h-full bg-brand" style="width: {{ min(100, round($hoursLeft / $holdHours * 100)) }}%"></div>
                                </div>
                                <div class="mt-3 flex items-center justify-between gap-3">
                                    <span class="text-slate-500">{{ $hoursLeft }} {{ Str::plural('hour', $hoursLeft) }} left</span>
                                    <form method="POST" action="{{ route('reservations.cancel', $reservation) }}" onsubmit="return confirm('Cancel this reservation?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-xl border-2 border-lavender px-4 py-2 font-semibold text-navy transition hover:border-navy">Cancel</button>
                                    </form>
                                </div>
                            @else
                                <p class="mt-3 font-semibold text-navy">Borrowed since {{ $reservation->collected_at?->format('D, j M') }}</p>
                                <p class="mt-1 text-slate-500">Give it back at the library desk when you finish.</p>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-[22px] bg-white p-8 shadow-lg shadow-navy-dark/10 xl:col-span-2">
                        <p class="text-xl font-bold text-navy">No books right now</p>
                        <p class="mt-1 text-slate-500">Reserve a book and it will show here.</p>
                    </div>
                @endforelse
            </div>

            {{-- History --}}
            @if ($past->isNotEmpty())
                <h2 class="mt-12 text-2xl font-bold text-navy">History</h2>
                <ul class="mt-4 divide-y divide-lavender rounded-[22px] bg-white px-6 shadow-lg shadow-navy-dark/10">
                    @foreach ($past as $reservation)
                        @php([$text, $colour] = $labels[$reservation->displayStatus()])
                        <li class="flex items-center justify-between gap-4 py-4">
                            <div class="min-w-0 flex-1 sm:grid sm:grid-cols-[1.4fr_1fr] sm:items-center sm:gap-6">
                                <div>
                                    <p class="font-semibold text-navy">{{ $reservation->book->title }}</p>
                                    <p class="text-slate-500">{{ $reservation->book->author }}</p>
                                </div>
                                <p class="text-slate-500">Reserved {{ $reservation->created_at->format('D, j M Y') }}</p>
                            </div>
                            <span class="shrink-0 rounded-lg text-center sm:w-32 px-3 py-1.5 text-sm font-semibold {{ $colour }}">{{ $text }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-app-layout>