<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">My Reservations</h2>
            <a href="{{ route('catalogue.index') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                + Reserve a Book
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
                @if ($reservations->isEmpty())
                    <p class="p-6 text-gray-600">You have no reservations yet. Click "Reserve a Book" to browse the catalogue.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Book</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reserved on</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Details</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($reservations as $reservation)
                                @php
                                    $status = $reservation->displayStatus();
                                    $badge = match ($status) {
                                        'reserved' => 'bg-indigo-100 text-indigo-800',
                                        'collected' => 'bg-amber-100 text-amber-800',
                                        'returned' => 'bg-green-100 text-green-800',
                                        'expired' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-200 text-gray-700',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-gray-900">{{ $reservation->book->title }}</div>
                                        <div class="text-xs text-gray-500">{{ $reservation->book->author }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">{{ $reservation->created_at->format('D, j M, g:i A') }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        @if ($status === 'reserved')
                                            Collect by <strong>{{ $reservation->expires_at->format('D, j M, g:i A') }}</strong>
                                        @elseif ($status === 'collected')
                                            Collected {{ $reservation->collected_at?->format('j M') }}
                                        @elseif ($status === 'returned')
                                            Returned {{ $reservation->returned_at?->format('j M') }}
                                        @elseif ($status === 'expired')
                                            Not collected in time
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-1 text-xs rounded-full {{ $badge }}">{{ ucfirst($status) }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @if ($status === 'reserved')
                                            <form method="POST" action="{{ route('reservations.cancel', $reservation) }}"
                                                  onsubmit="return confirm('Cancel this reservation?');">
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