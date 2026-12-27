@php
    // For example "tomorrow at 8 AM"
    $slotText = ($slot->isToday() ? 'today' : 'tomorrow').' at '.$slot->format('g A');
    $nextVisit = $upcoming->first();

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
        $cards[] = [
            'title' => $zone->name,
            'about' => $zone->description,
            'photo' => $photoFor($zone->name),
            'free' => $freeByZone->get($zone->id, 0),
            'total' => $zone->seats_count,
            'text' => "of {$zone->seats_count} seats free",
            'url' => route('bookings.create', ['date' => $slot->toDateString(), 'start_hour' => $slot->hour, 'hours' => 1]),
        ];
    }

    // The last card is the book catalogue
    $cards[] = [
        'title' => 'Book catalogue',
        'about' => "Reserve now, collect in {$holdHours} hours",
        'photo' => 'books.jpg',
        'free' => $bookCount,
        'total' => 0,
        'text' => 'books to explore',
        'url' => route('catalogue.index'),
    ];
@endphp

<x-app-layout>
    {{-- The minus margin pulls the photo up behind the menu --}}
    <div class="-mt-[100px] sm:-mt-[124px] bg-white">

        {{-- Big photo --}}
        <div class="p-2 sm:p-4">
            <section class="relative overflow-hidden rounded-[34px] bg-navy-dark text-white">
                <img src="{{ asset('images/hall.jpg') }}" alt="Library study hall with long wooden tables" class="absolute inset-0 w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-r from-navy-dark via-navy-dark/80 to-navy-dark/20"></div>

                <div class="relative max-w-[1312px] mx-auto px-6 pt-36 pb-32 sm:pt-48 flex flex-wrap items-end justify-between gap-9">
                    <div class="max-w-[720px]">
                        <p class="text-xl font-semibold text-orange-300">{{ $greeting }}, {{ $user->name }}</p>
                        <h1 class="mt-3 text-5xl sm:text-6xl xl:text-[80px] font-bold leading-[1.02] tracking-tight">Find your seat before you arrive</h1>
                        <p class="mt-6 max-w-xl text-xl leading-relaxed text-lavender">
                            {{ $freeSeats->count() }} of {{ $zones->sum('seats_count') }} seats are free {{ $slotText }}.
                            Pick a time and choose your seat.
                        </p>
                    </div>

                    @if ($nextVisit)
                        <aside class="w-full sm:w-[330px] rounded-[26px] border border-white/20 bg-navy-dark/90 p-6">
                            <p class="text-lavender">Your next visit</p>
                            <div class="mt-1 flex items-baseline justify-between gap-3">
                                <strong class="text-5xl tracking-tight whitespace-nowrap">{{ $nextVisit->seat->code }}</strong>
                                <span class="text-right text-lavender">{{ $nextVisit->seat->zone->name }}</span>
                            </div>
                            <p class="mt-4 pt-4 border-t border-dashed border-white/40 text-lg font-semibold">
                                {{ $nextVisit->booking_date->format('D, j M') }}<br>{{ $nextVisit->timeRange() }}
                            </p>
                        </aside>
                    @endif
                </div>
            </section>

            {{-- Booking bar --}}
            <form method="GET" action="{{ route('bookings.create') }}" class="relative -mt-16 mx-3 sm:mx-auto sm:w-[92%] max-w-[1240px] grid gap-3 rounded-[26px] bg-white p-4 shadow-2xl shadow-navy-dark/30 sm:grid-cols-2 xl:grid-cols-4">
                <label class="rounded-2xl bg-slate-100 px-4 pt-2.5 pb-1">
                    <span class="text-sm text-slate-500">Date</span>
                    <select name="date" class="block w-full border-0 bg-transparent p-0 pb-1.5 text-lg font-semibold text-navy focus:ring-0">
                        @foreach ($dates as $value => $label)
                            <option value="{{ $value }}" @selected(old('date', $slot->toDateString()) == $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="rounded-2xl bg-slate-100 px-4 pt-2.5 pb-1">
                    <span class="text-sm text-slate-500">Start time</span>
                    <select name="start_hour" class="block w-full border-0 bg-transparent p-0 pb-1.5 text-lg font-semibold text-navy focus:ring-0">
                        @foreach ($startHours as $value => $label)
                            <option value="{{ $value }}" @selected(old('start_hour', $slot->hour) == $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="rounded-2xl bg-slate-100 px-4 pt-2.5 pb-1">
                    <span class="text-sm text-slate-500">How long</span>
                    <select name="hours" class="block w-full border-0 bg-transparent p-0 pb-1.5 text-lg font-semibold text-navy focus:ring-0">
                        @for ($h = 1; $h <= $maxHours; $h++)
                            <option value="{{ $h }}" @selected(old('hours', 1) == $h)>{{ $h }} {{ Str::plural('hour', $h) }}</option>
                        @endfor
                    </select>
                </label>
                <button type="submit" class="min-h-[60px] rounded-2xl bg-brand text-xl font-bold text-white transition hover:bg-navy">Find a seat</button>
            </form>
        </div>

        <div class="max-w-[1312px] mx-auto px-6">

            {{-- Messages --}}
            @if (session('success'))
                <p class="mt-4 rounded-2xl bg-green-100 px-5 py-4 font-medium text-green-900">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <p class="mt-4 rounded-2xl bg-red-100 px-5 py-4 font-medium text-red-900">{{ $errors->first() }}</p>
            @endif
            @if ($user->isBlocked())
                <p class="mt-4 rounded-2xl bg-amber-100 px-5 py-4 text-amber-900">
                    <strong>Your seat booking is paused.</strong>
                    You missed {{ $noShowLimit }} bookings, so you can book again from {{ $user->blocked_until->format('l, j F, g:i A') }}.
                    You can still reserve books.
                </p>
            @endif

            {{-- Your numbers --}}
            <section class="grid gap-8 pt-8 sm:grid-cols-2 xl:grid-cols-4 text-slate-500">
                <div>
                    <p><strong class="text-3xl text-navy">{{ $hoursToday }}</strong> of {{ $maxHours }} hours today</p>
                    <div class="mt-2.5 flex gap-1.5">
                        @for ($i = 1; $i <= $maxHours; $i++)
                            <span class="h-2 flex-1 rounded {{ $i <= $hoursToday ? 'bg-brand' : 'bg-lavender' }}"></span>
                        @endfor
                    </div>
                </div>
                <div>
                    <p><strong class="text-3xl text-navy">{{ $user->no_show_strikes }}</strong> of {{ $noShowLimit }} missed bookings</p>
                    <div class="mt-2.5 flex gap-1.5">
                        @for ($i = 1; $i <= $noShowLimit; $i++)
                            <span class="h-2 flex-1 rounded {{ $i <= $user->no_show_strikes ? 'bg-red-600' : 'bg-lavender' }}"></span>
                        @endfor
                    </div>
                    <p class="mt-2 text-sm">Booking pauses for {{ config('libspot.no_show_block_days') }} days at {{ $noShowLimit }}</p>
                </div>
                <div>
                    <p><strong class="text-3xl text-navy">{{ $upcoming->count() }}</strong> {{ Str::plural('booking', $upcoming->count()) }} coming up</p>
                    <p class="mt-1 text-sm">{{ $nextVisit ? 'Next one '.$nextVisit->booking_date->format('D, j M') : 'Book a seat to start' }}</p>
                </div>
                <div>
                    <p><strong class="text-3xl text-navy">{{ $toCollect->count() }}</strong> {{ Str::plural('book', $toCollect->count()) }} to collect</p>
                    <p class="mt-1 text-sm">{{ $toCollect->isEmpty() ? 'Nothing waiting at the desk' : 'By '.$toCollect->first()->expires_at->format('D, j M, g:i A') }}</p>
                </div>
            </section>

            {{-- Zone cards --}}
            <section class="pt-14 pb-16">
                <h2 class="text-3xl sm:text-4xl font-bold tracking-tight text-navy">Where do you want to sit?</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($cards as $card)
                        <a href="{{ $card['url'] }}" class="group relative block h-[340px] text-white">
                            <span class="absolute inset-0 overflow-hidden rounded-3xl bg-navy">
                                <img src="{{ asset('images/'.$card['photo']) }}" alt="" class="w-full h-full object-cover transition duration-500 group-hover:scale-105">
                                <span class="absolute inset-0 bg-gradient-to-t from-navy-dark from-15% to-transparent to-80%"></span>
                            </span>

                            {{-- White corner with the round arrow --}}
                            <span class="card-corner">
                                <span class="flex items-center justify-center w-[54px] h-[54px] rounded-full bg-navy-dark transition group-hover:bg-brand">
                                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9" /></svg>
                                </span>
                            </span>

                            <span class="absolute inset-x-6 bottom-5 flex flex-col">
                                <span class="text-2xl font-bold">{{ $card['title'] }}</span>
                                <span class="mt-1 text-lavender">{{ $card['about'] }}</span>
                                <span class="mt-2 text-lg"><strong class="text-4xl">{{ $card['free'] }}</strong> {{ $card['text'] }}</span>

                                {{-- One small box for each seat. White means free --}}
                                <span class="mt-2.5 flex gap-1.5 h-[17px]" aria-hidden="true">
                                    @for ($i = 1; $i <= min($card['total'], 10); $i++)
                                        <span class="w-[17px] rounded-[5px] border border-white/70 {{ $i <= $card['free'] ? 'bg-white' : '' }}"></span>
                                    @endfor
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Tickets and books --}}
        <section class="bg-lavender py-16">
            <div class="max-w-[1312px] mx-auto px-6 grid gap-12 xl:grid-cols-[1.5fr_1fr]">

                <div>
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="text-3xl sm:text-4xl font-bold tracking-tight text-navy">Coming up</h2>
                        <a href="{{ route('bookings.index') }}" class="py-2 text-lg font-semibold text-navy hover:text-brand">View all &rsaquo;</a>
                    </div>

                    <div class="mt-5 space-y-4">
                        @forelse ($upcoming->take(3) as $booking)
                            <article class="flex overflow-hidden rounded-[22px] bg-white shadow-lg shadow-navy-dark/10">
                                <div class="flex w-24 sm:w-28 shrink-0 flex-col items-center justify-center bg-navy py-5 text-lavender">
                                    <span>{{ $booking->booking_date->format('D') }}</span>
                                    <strong class="text-[42px] leading-none tracking-tight text-white">{{ $booking->booking_date->format('j') }}</strong>
                                    <span class="mt-1">{{ $booking->booking_date->format('M') }}</span>
                                </div>
                                <div class="flex flex-1 flex-wrap items-center justify-between gap-3 px-6 py-4">
                                    <div>
                                        <p class="text-xl font-bold text-navy">{{ $booking->timeRange() }}</p>
                                        <p class="text-slate-500">{{ $booking->seat->zone->name }}</p>
                                    </div>
                                    <div class="flex items-center gap-5">
                                        <strong class="text-4xl tracking-tight whitespace-nowrap text-navy">{{ $booking->seat->code }}</strong>
                                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-xl border-2 border-lavender px-4 py-2 font-semibold text-navy transition hover:border-navy">Cancel</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="rounded-[22px] bg-white p-8 shadow-lg shadow-navy-dark/10">
                                <p class="text-xl font-bold text-navy">No bookings yet</p>
                                <p class="mt-1 text-slate-500">Book a seat and your ticket will show here.</p>
                                <a href="{{ route('bookings.create') }}" class="mt-5 inline-block rounded-xl bg-brand px-6 py-3 text-lg font-bold text-white transition hover:bg-navy">Book a seat</a>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="text-3xl sm:text-4xl font-bold tracking-tight text-navy">My books</h2>
                        <a href="{{ route('reservations.index') }}" class="py-2 text-lg font-semibold text-navy hover:text-brand">View all &rsaquo;</a>
                    </div>

                    <div class="mt-5 space-y-7 rounded-[22px] bg-white p-7 shadow-lg shadow-navy-dark/10">
                        {{-- Books to collect come first, then borrowed books --}}
                        @forelse ($toCollect->concat($borrowed)->take(3) as $reservation)
                            @php
                                $waiting = $reservation->collected_at === null;
                                $hoursLeft = $waiting ? (int) ceil(now()->diffInMinutes($reservation->expires_at) / 60) : 0;
                            @endphp
                            <div class="flex items-center gap-5">
                                <div class="flex h-[118px] w-[84px] shrink-0 -rotate-3 rounded-l rounded-r-lg border-l-[6px] border-white/20 p-2 text-[10px] font-bold leading-tight text-white shadow-xl {{ $loop->odd ? 'bg-navy' : 'bg-orange-800' }}" aria-hidden="true">
                                    <span class="line-clamp-5">{{ $reservation->book->title }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xl font-bold leading-snug text-navy">{{ $reservation->book->title }}</p>
                                    <p class="text-slate-500">{{ $reservation->book->author }}</p>
                                    @if ($waiting)
                                        <p class="mt-2 font-semibold text-navy">Collect by {{ $reservation->expires_at->format('D, g:i A') }}</p>
                                        <div class="mt-2 h-2 overflow-hidden rounded bg-lavender">
                                            <div class="h-full bg-brand" style="width: {{ min(100, round($hoursLeft / $holdHours * 100)) }}%"></div>
                                        </div>
                                        <p class="mt-1.5 text-sm text-slate-500">{{ $hoursLeft }} {{ Str::plural('hour', $hoursLeft) }} left</p>
                                    @else
                                        <p class="mt-2 font-semibold text-navy">Borrowed since {{ $reservation->collected_at->format('j M') }}</p>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div>
                                <p class="text-xl font-bold text-navy">No books yet</p>
                                <p class="mt-1 text-slate-500">Reserve a book and collect it within {{ $holdHours }} hours.</p>
                                <a href="{{ route('catalogue.index') }}" class="mt-5 inline-block rounded-xl bg-navy px-6 py-3 text-lg font-bold text-white transition hover:bg-brand">Browse books</a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-app-layout>