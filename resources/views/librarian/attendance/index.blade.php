<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Today's Bookings</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            {{-- Messages --}}
            @if (session('success'))
                <div class="p-4 rounded-md bg-green-100 text-green-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="p-4 rounded-md bg-red-100 text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{-- Choose a day --}}
            <form method="GET" action="{{ route('librarian.attendance.index') }}" class="flex flex-wrap items-center gap-3">
                <label for="date" class="text-sm text-gray-700">Show day</label>
                <input type="date" id="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()"
                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <a href="{{ route('librarian.attendance.index') }}" class="text-sm text-indigo-600 hover:underline">Today</a>
                <span class="text-sm text-gray-500">{{ $date->format('l, j F Y') }}</span>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @if ($bookings->isEmpty())
                    <p class="p-6 text-gray-600">No bookings for this day.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Seat</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Zone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Mark</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($bookings as $booking)
                                @php
                                    $badge = match ($booking->status) {
                                        'booked' => 'bg-indigo-100 text-indigo-800',
                                        'attended' => 'bg-green-100 text-green-800',
                                        'no_show' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-200 text-gray-700',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-6 py-4 text-gray-900">{{ $booking->timeRange() }}</td>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $booking->seat->code }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $booking->seat->zone->name }}</td>
                                    <td class="px-6 py-4">
                                        <div class="text-gray-900">{{ $booking->user->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $booking->user->email }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-1 text-xs rounded-full {{ $badge }}">
                                            {{ str_replace('_', ' ', ucfirst($booking->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-3">
                                        @if ($booking->status === 'booked')
                                            <form method="POST" action="{{ route('librarian.attendance.attended', $booking) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-green-700 hover:underline">Attended</button>
                                            </form>

                                            <form method="POST" action="{{ route('librarian.attendance.no-show', $booking) }}" class="inline"
                                                  onsubmit="return confirm('Mark {{ $booking->user->name }} as a no-show?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-red-600 hover:underline">No-show</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>