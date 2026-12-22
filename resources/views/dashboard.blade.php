@php
    // For example "today at 3 PM"
    $slotText = ($slot->isToday() ? 'today' : 'tomorrow').' at '.$slot->format('g A');

    // Which photo belongs to which zone
    $photoFor = fn ($name) => match (true) {
        str_contains($name, 'Quiet') => 'quiet.jpg',
        str_contains($name, 'Group') => 'group.jpg',
        str_contains($name, 'Computer') => 'computers.jpg',
        default => 'hall.jpg',
    };

    // One card for each zone
    $cards = [];
    foreach ($zones as $zone) {
        $free = $freeByZone->get($zone->id, 0);
        $cards[] = [
            'title' => $zone->name,
            'text' => "{$free} of {$zone->seats_count} seats free",
            'photo' => $photoFor($zone->name),
            'open' => $free > 0,
            'url' => route('bookings.create', ['date' => $slot->toDateString(), 'start_hour' => $slot->hour, 'hours' => 1]),
        ];
    }

    // The last card is the book catalogue
    $cards[] = [
        'title' => 'Book catalogue',
        'text' => "{$bookCount} books to explore",
        'photo' => 'books.jpg',
        'open' => true,
        'url' => route('catalogue.index'),
    ];
@endphp

<x-app-layout>
    <div class="bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">

            {{-- Blocked, or missed-booking warning --}}
            @if ($user->isBlocked())
                <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-900">
                    <p class="font-semibold">Your seat booking is paused</p>
                    <p class="text-sm mt-1">
                        You missed {{ $noShowLimit }} bookings, so you can book seats again from
                        <strong>{{ $user->blocked_until->format('l, j F, g:i A') }}</strong>.
                        You can still reserve books.
                    </p>
                </div>
            @elseif ($user->no_show_strikes > 0)
                <div class="p-4 rounded-lg bg-yellow-50 border border-yellow-200 text-yellow-900 text-sm">
                    You have missed <strong>{{ $user->no_show_strikes }}</strong> of {{ $noShowLimit }} allowed bookings.
                    If you reach {{ $noShowLimit }}, seat booking is paused for {{ config('libspot.no_show_block_days') }} days.
                    Please cancel bookings you can't attend.
                </div>
            @endif

            {{-- Welcome section --}}
            <section class="grid gap-10 lg:grid-cols-2 lg:gap-14 items-center">
                <div>
                    <p class="text-lg font-semibold text-brand">{{ $greeting }}, {{ $user->name }}</p>
                    <h1 class="mt-3 text-4xl sm:text-5xl xl:text-6xl font-bold tracking-tight leading-tight text-navy">
                        Find your seat before you arrive
                    </h1>
                    <p class="mt-5 max-w-xl text-pretty text-lg sm:text-xl leading-relaxed text-slate-500">
                        See which seats are free, pick the one you like, and book it for up to {{ $maxHours }} hours a day.
                        You can reserve your books here too.
                    </p>
                    <a href="{{ route('bookings.create') }}" class="inline-flex items-center mt-7 px-7 py-4 rounded-lg bg-brand text-white text-lg font-bold transition hover:bg-navy">
                        Book a seat
                    </a>
                </div>

                <div class="relative flex flex-col justify-end overflow-hidden min-h-[400px] rounded-[30px] bg-navy text-white">
                    <img src="{{ asset('images/hall.jpg') }}" alt="Library study hall with long wooden tables" class="absolute inset-0 w-full h-full object-cover object-right-top">
                    <div class="relative px-8 pt-28 pb-8 bg-gradient-to-t from-navy from-60% to-transparent">
                        <p class="text-xl sm:text-2xl font-semibold leading-snug">
                            {{ $freeSeats->count() }} of {{ $zones->sum('seats_count') }} seats are free {{ $slotText }}.
                        </p>
                        <div class="grid sm:grid-cols-2 gap-x-6 gap-y-2 mt-5 text-lg text-lavender">
                            <p><strong class="text-white">{{ $hoursToday }} of {{ $maxHours }}</strong> hours booked today</p>
                            <p><strong class="text-white">{{ $upcoming->count() }}</strong> {{ Str::plural('booking', $upcoming->count()) }} coming up</p>
                            <p><strong class="text-white">{{ $toCollect->count() }}</strong> {{ Str::plural('book', $toCollect->count()) }} to collect</p>
                            <p><strong class="text-white">{{ $borrowed->count() }}</strong> {{ Str::plural('book', $borrowed->count()) }} borrowed</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Photo cards --}}
            <section class="grid gap-7 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($cards as $card)
                    <a href="{{ $card['url'] }}" class="group relative block h-80 text-white">
                        <span class="absolute inset-0 overflow-hidden rounded-3xl bg-navy">
                            <img src="{{ asset('images/'.$card['photo']) }}" alt="" class="w-full h-full object-cover transition duration-500 group-hover:scale-105">
                            <span class="absolute inset-0 bg-gradient-to-t from-navy-dark via-navy-dark/20 to-transparent"></span>
                        </span>

                        {{-- White corner with the round arrow --}}
                        <span class="card-corner">
                            <span class="flex items-center justify-center w-[54px] h-[54px] rounded-full bg-navy-dark transition group-hover:bg-brand">
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M7 17 17 7M8 7h9v9" />
                                </svg>
                            </span>
                        </span>

                        <span class="absolute top-3 left-3 flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-black/75 font-medium">
                            <span class="w-3 h-3 rounded-sm {{ $card['open'] ? 'bg-green-500' : 'bg-red-500' }}"></span>
                            {{ $card['title'] }}
                        </span>
                        <span class="absolute left-5 right-5 bottom-5 text-xl font-semibold">{{ $card['text'] }}</span>
                    </a>
                @endforeach
            </section>

            <div class="grid gap-6 lg:grid-cols-2">

                {{-- Upcoming seat bookings --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-gray-900">Upcoming seat bookings</h3>
                        <a href="{{ route('bookings.index') }}" class="text-sm text-indigo-600 hover:underline">View all</a>
                    </div>

                    @if ($upcoming->isEmpty())
                        <p class="mt-4 text-sm text-gray-600">No upcoming bookings.</p>
                    @else
                        <ul class="mt-4 divide-y divide-gray-100">
                            @foreach ($upcoming->take(5) as $booking)
                                <li class="py-3 flex items-center justify-between">
                                    <div>
                                        <p class="font-medium text-gray-900">
                                            {{ $booking->booking_date->isToday() ? 'Today' : $booking->booking_date->format('D, j M') }}
                                        </p>
                                        <p class="text-sm text-gray-600">{{ $booking->timeRange() }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-semibold text-gray-900">{{ $booking->seat->code }}</p>
                                        <p class="text-xs text-gray-500">{{ $booking->seat->zone->name }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- Books --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-gray-900">My books</h3>
                        <a href="{{ route('reservations.index') }}" class="text-sm text-indigo-600 hover:underline">View all</a>
                    </div>

                    @if ($toCollect->isEmpty() && $borrowed->isEmpty())
                        <p class="mt-4 text-sm text-gray-600">No books reserved or borrowed.</p>
                    @else
                        <ul class="mt-4 divide-y divide-gray-100">
                            @foreach ($toCollect as $reservation)
                                <li class="py-3 flex items-center justify-between gap-4">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $reservation->book->title }}</p>
                                        <p class="text-sm text-gray-600">
                                            Collect by {{ $reservation->expires_at->format('D, j M, g:i A') }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 px-2 py-1 text-xs rounded-full bg-indigo-100 text-indigo-800">To collect</span>
                                </li>
                            @endforeach

                            @foreach ($borrowed as $reservation)
                                <li class="py-3 flex items-center justify-between gap-4">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $reservation->book->title }}</p>
                                        <p class="text-sm text-gray-600">
                                            Collected {{ $reservation->collected_at?->format('D, j M') }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 px-2 py-1 text-xs rounded-full bg-amber-100 text-amber-800">Borrowed</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>