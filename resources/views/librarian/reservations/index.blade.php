<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Reservations Desk</h2>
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

            {{-- Filter tabs --}}
            @php
                $tabs = [
                    'active' => 'Active',
                    'waiting' => 'Waiting to collect',
                    'borrowed' => 'Borrowed',
                    'all' => 'All',
                ];
            @endphp
            <div class="flex flex-wrap gap-2">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('librarian.reservations.index', ['show' => $key, 'q' => $search ?: null]) }}"
                       class="px-4 py-2 rounded-full text-sm font-medium
                              {{ $show === $key ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            {{-- Search --}}
            <form method="GET" action="{{ route('librarian.reservations.index') }}" class="flex flex-wrap items-center gap-3">
                <input type="hidden" name="show" value="{{ $show }}">
                <input type="text" name="q" value="{{ $search }}" placeholder="Search student name, email or book title"
                    class="w-full sm:w-96 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <x-primary-button>Search</x-primary-button>
                @if ($search !== '')
                    <a href="{{ route('librarian.reservations.index', ['show' => $show]) }}" class="text-sm text-gray-600 hover:underline">Clear</a>
                @endif
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @if ($reservations->isEmpty())
                    <p class="p-6 text-gray-600">No reservations found.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Book</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reserved</th>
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
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $reservation->book->title }}</td>
                                    <td class="px-6 py-4">
                                        <div class="text-gray-900">{{ $reservation->user->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $reservation->user->email }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $reservation->created_at->format('j M, g:i A') }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        @if ($status === 'reserved')
                                            Collect by {{ $reservation->expires_at->format('j M, g:i A') }}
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
                                            <form method="POST" action="{{ route('librarian.reservations.collect', $reservation) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-amber-700 hover:underline">Collected</button>
                                            </form>
                                        @elseif ($status === 'collected')
                                            <form method="POST" action="{{ route('librarian.reservations.return', $reservation) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-green-700 hover:underline">Returned</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            {{ $reservations->links() }}
        </div>
    </div>
</x-app-layout>