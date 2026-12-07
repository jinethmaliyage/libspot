<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">My Bookings</h2>
            <a href="{{ route('bookings.create') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                + Book a Seat
            </a>
        </div>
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

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @if ($bookings->isEmpty())
                    <p class="p-6 text-gray-600">You have no bookings yet. Click "Book a Seat" to make your first one.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Seat</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Zone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($bookings as $booking)
                                @php
                                    // A different colour for each status
                                    $badge = match ($booking->status) {
                                        'booked' => 'bg-indigo-100 text-indigo-800',
                                        'attended' => 'bg-green-100 text-green-800',
                                        'no_show' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-200 text-gray-700',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-6 py-4 text-gray-900">{{ $booking->booking_date->format('D, j M Y') }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $booking->timeRange() }}</td>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $booking->seat->code }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $booking->seat->zone->name }}</td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-1 text-xs rounded-full {{ $badge }}">
                                            {{ str_replace('_', ' ', ucfirst($booking->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @if ($booking->status === 'booked')
                                            <form method="POST" action="{{ route('bookings.cancel', $booking) }}"
                                                  onsubmit="return confirm('Cancel this booking?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-red-600 hover:underline">Cancel</button>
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