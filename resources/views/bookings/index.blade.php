@php
    // Split the bookings. A booking is "coming up" until its end time has passed
    [$upcoming, $past] = $bookings->partition(fn ($booking) => $booking->status === 'booked'
        && $booking->booking_date->copy()->setTime($booking->end_hour, 0)->isFuture());

    // The nearest booking comes first
    $upcoming = $upcoming->reverse();

    // The Cancel button only shows while cancelling is still allowed
    $canCancel = fn ($booking) => now()->lte(
        $booking->booking_date->copy()->setTime($booking->start_hour, 0)->subMinutes((int) config('libspot.cancel_before_minutes'))
    );

    // The words and colours for each status in the history
    $labels = [
        'attended' => ['Attended', 'bg-green-100 text-green-900'],
        'no_show' => ['Missed', 'bg-red-100 text-red-900'],
        'cancelled' => ['Cancelled', 'bg-slate-200 text-slate-700'],
        'booked' => ['Not marked', 'bg-amber-100 text-amber-900'],
    ];
@endphp

<x-app-layout>
    <div class="min-h-screen bg-lavender pb-16">
        <div class="max-w-[1312px] mx-auto px-4 sm:px-6 pt-6">

            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-navy">My bookings</h1>
                <a href="{{ route('bookings.create') }}" class="rounded-2xl bg-brand px-7 py-4 text-lg font-bold text-white transition hover:bg-navy">Book a seat</a>
            </div>

            {{-- Messages --}}
            @if (session('success'))
                <p class="mt-5 rounded-2xl bg-green-100 px-5 py-4 font-medium text-green-900">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <p class="mt-5 rounded-2xl bg-red-100 px-5 py-4 font-medium text-red-900">{{ $errors->first() }}</p>
            @endif

            {{-- Tickets --}}
            <h2 class="mt-9 text-2xl font-bold text-navy">Coming up</h2>
            <div class="mt-4 grid gap-5 xl:grid-cols-2">
                @forelse ($upcoming as $booking)
                    <article class="flex overflow-hidden rounded-[22px] bg-white shadow-lg shadow-navy-dark/10">
                        <div class="flex w-24 sm:w-28 shrink-0 flex-col items-center justify-center bg-navy py-6 text-lavender">
                            <span>{{ $booking->booking_date->format('D') }}</span>
                            <strong class="text-[42px] leading-none tracking-tight text-white">{{ $booking->booking_date->format('j') }}</strong>
                            <span class="mt-1">{{ $booking->booking_date->format('M') }}</span>
                        </div>
                        <div class="flex flex-1 flex-wrap items-center justify-between gap-3 px-6 py-5">
                            <div>
                                <p class="text-xl font-bold text-navy">{{ $booking->timeRange() }}</p>
                                <p class="text-slate-500">{{ $booking->seat->zone->name }}</p>
                            </div>
                            <div class="flex items-center gap-5">
                                <strong class="text-4xl tracking-tight whitespace-nowrap text-navy">{{ $booking->seat->code }}</strong>
                                @if ($canCancel($booking))
                                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-xl border-2 border-lavender px-4 py-2 font-semibold text-navy transition hover:border-navy">Cancel</button>
                                    </form>
                                @else
                                    <span class="text-sm text-slate-500">Too late to cancel</span>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-[22px] bg-white p-8 shadow-lg shadow-navy-dark/10 xl:col-span-2">
                        <p class="text-xl font-bold text-navy">No bookings coming up</p>
                        <p class="mt-1 text-slate-500">Book a seat and your ticket will show here.</p>
                    </div>
                @endforelse
            </div>

            {{-- History --}}
            @if ($past->isNotEmpty())
                <h2 class="mt-12 text-2xl font-bold text-navy">History</h2>
                <ul class="mt-4 divide-y divide-lavender rounded-[22px] bg-white px-6 shadow-lg shadow-navy-dark/10">
                    @foreach ($past as $booking)
                        @php([$text, $colour] = $labels[$booking->status])
                        <li class="flex items-center gap-4 sm:gap-6 py-4">
                            <strong class="w-16 shrink-0 text-xl whitespace-nowrap text-navy">{{ $booking->seat->code }}</strong>
                            <div class="min-w-0 flex-1 sm:flex sm:items-center sm:gap-6">
                                <p class="font-semibold text-navy sm:w-44">{{ $booking->booking_date->format('D, j M Y') }}</p>
                                <p class="text-slate-500 sm:w-52">{{ $booking->timeRange() }}</p>
                                <p class="hidden text-slate-500 md:block">{{ $booking->seat->zone->name }}</p>
                            </div>
                            <span class="shrink-0 rounded-lg px-3 py-1.5 text-sm font-semibold {{ $colour }}">{{ $text }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-app-layout>