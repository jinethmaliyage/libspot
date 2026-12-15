<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Librarian Dashboard</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Greeting --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Welcome, {{ auth()->user()->name }} 👋</h3>
                    <p class="text-sm text-gray-600 mt-1">{{ now()->format('l, j F Y') }} · here's the library today.</p>
                </div>
                <a href="{{ route('librarian.reports.index') }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                    View Reports
                </a>
            </div>

            {{-- Numbers at a glance --}}
            <div class="grid gap-4 grid-cols-2 lg:grid-cols-5">
                <a href="{{ route('librarian.attendance.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-5 hover:bg-gray-50">
                    <p class="text-xs font-medium text-gray-500 uppercase">Bookings today</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $bookingsToday }}</p>
                    <p class="mt-1 text-sm {{ $toMark > 0 ? 'text-amber-700 font-medium' : 'text-gray-500' }}">
                        {{ $toMark }} to mark
                    </p>
                </a>

                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase">Seats in use now</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">
                        {{ $seatsInUse }}<span class="text-base font-medium text-gray-400"> / {{ $totalSeats }}</span>
                    </p>
                    <div class="mt-2 h-2 rounded-full bg-gray-100">
                        <div class="h-2 rounded-full bg-indigo-500"
                             style="width: {{ $totalSeats > 0 ? round($seatsInUse / $totalSeats * 100) : 0 }}%"></div>
                    </div>
                </div>

                <a href="{{ route('librarian.reservations.index', ['show' => 'waiting']) }}" class="block bg-white shadow-sm sm:rounded-lg p-5 hover:bg-gray-50">
                    <p class="text-xs font-medium text-gray-500 uppercase">Books to collect</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $toCollect }}</p>
                    <p class="mt-1 text-sm {{ $expiringToday > 0 ? 'text-red-700 font-medium' : 'text-gray-500' }}">
                        {{ $expiringToday }} expire today
                    </p>
                </a>

                <a href="{{ route('librarian.reservations.index', ['show' => 'borrowed']) }}" class="block bg-white shadow-sm sm:rounded-lg p-5 hover:bg-gray-50">
                    <p class="text-xs font-medium text-gray-500 uppercase">Books borrowed</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $borrowed }}</p>
                    <p class="mt-1 text-sm text-gray-500">out on loan</p>
                </a>

                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase">Blocked students</p>
                    <p class="mt-2 text-3xl font-bold {{ $blocked > 0 ? 'text-red-600' : 'text-indigo-600' }}">{{ $blocked }}</p>
                    <p class="mt-1 text-sm text-gray-500">for missed bookings</p>
                </div>
            </div>

            {{-- Next up today --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">Next up today</h3>
                    <a href="{{ route('librarian.attendance.index') }}" class="text-sm text-indigo-600 hover:underline">Open Today's Bookings</a>
                </div>

                @if ($nextUp->isEmpty())
                    <p class="mt-4 text-sm text-gray-600">No more students booked for today.</p>
                @else
                    <ul class="mt-4 divide-y divide-gray-100">
                        @foreach ($nextUp as $booking)
                            <li class="py-3 flex items-center justify-between gap-4">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $booking->user->name }}</p>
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

            {{-- Quick links --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <a href="{{ route('librarian.attendance.index') }}" class="block bg-indigo-600 text-white shadow-sm sm:rounded-lg p-5 hover:bg-indigo-700">
                    <p class="font-semibold">Today's Bookings</p>
                    <p class="text-sm text-indigo-100 mt-1">Mark attended or no-show.</p>
                </a>
                <a href="{{ route('librarian.reservations.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-5 hover:bg-gray-50">
                    <p class="font-semibold text-gray-900">Reservations Desk</p>
                    <p class="text-sm text-gray-600 mt-1">Collected and returned.</p>
                </a>
                <a href="{{ route('librarian.reports.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-5 hover:bg-gray-50">
                    <p class="font-semibold text-gray-900">Reports</p>
                    <p class="text-sm text-gray-600 mt-1">Busiest hours, zones and books.</p>
                </a>
                <a href="{{ route('librarian.books.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-5 hover:bg-gray-50">
                    <p class="font-semibold text-gray-900">Manage Books</p>
                    <p class="text-sm text-gray-600 mt-1">Add books and copies.</p>
                </a>
                <a href="{{ route('librarian.zones.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-5 hover:bg-gray-50">
                    <p class="font-semibold text-gray-900">Manage Zones</p>
                    <p class="text-sm text-gray-600 mt-1">Study zones.</p>
                </a>
                <a href="{{ route('librarian.seats.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-5 hover:bg-gray-50">
                    <p class="font-semibold text-gray-900">Manage Seats</p>
                    <p class="text-sm text-gray-600 mt-1">Seats on or off.</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>