<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Greeting --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900">{{ $greeting }}, {{ $user->name }} 👋</h3>
                <p class="text-sm text-gray-600 mt-1">Here's a quick look at your library bookings and books.</p>
            </div>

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

            {{-- Numbers at a glance --}}
            <div class="grid gap-4 grid-cols-2 lg:grid-cols-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase">Upcoming bookings</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $upcoming->count() }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase">Hours booked today</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">
                        {{ $hoursToday }}<span class="text-base font-medium text-gray-400"> / {{ $maxHours }}</span>
                    </p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase">Books to collect</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $toCollect->count() }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase">Books borrowed</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $borrowed->count() }}</p>
                </div>
            </div>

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

            {{-- Quick links --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('bookings.create') }}" class="block bg-indigo-600 text-white shadow-sm sm:rounded-lg p-5 hover:bg-indigo-700">
                    <p class="font-semibold">Book a Seat</p>
                    <p class="text-sm text-indigo-100 mt-1">Find a free seat and book it.</p>
                </a>
                <a href="{{ route('bookings.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-5 hover:bg-gray-50">
                    <p class="font-semibold text-gray-900">My Bookings</p>
                    <p class="text-sm text-gray-600 mt-1">See and cancel seat bookings.</p>
                </a>
                <a href="{{ route('catalogue.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-5 hover:bg-gray-50">
                    <p class="font-semibold text-gray-900">Browse Books</p>
                    <p class="text-sm text-gray-600 mt-1">Search the catalogue and reserve.</p>
                </a>
                <a href="{{ route('reservations.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-5 hover:bg-gray-50">
                    <p class="font-semibold text-gray-900">My Reservations</p>
                    <p class="text-sm text-gray-600 mt-1">Track books to collect and return.</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>