<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Manage Seats</h2>
            <a href="{{ route('librarian.seats.create') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                + Add Seat
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            {{-- Success and error messages --}}
            @if (session('success'))
                <div class="p-4 rounded-md bg-green-100 text-green-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-4 rounded-md bg-red-100 text-red-800">{{ session('error') }}</div>
            @endif

            {{-- Filter by zone --}}
            <form method="GET" action="{{ route('librarian.seats.index') }}" class="flex items-center gap-3">
                <label for="zone" class="text-sm text-gray-700">Show zone</label>
                <select id="zone" name="zone" onchange="this.form.submit()"
                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                    <option value="">All zones</option>
                    @foreach ($zones as $zone)
                        <option value="{{ $zone->id }}" @selected($selectedZone == $zone->id)>{{ $zone->name }}</option>
                    @endforeach
                </select>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @if ($seats->isEmpty())
                    <p class="p-6 text-gray-600">No seats found. Click "Add Seat" to create one.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Zone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($seats as $seat)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $seat->code }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $seat->zone->name }}</td>
                                    <td class="px-6 py-4">
                                        @if ($seat->is_active)
                                            <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Active</span>
                                        @else
                                            <span class="px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">Disabled</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-3">
                                        <a href="{{ route('librarian.seats.edit', $seat) }}"
                                           class="text-indigo-600 hover:underline">Edit</a>

                                        <form method="POST" action="{{ route('librarian.seats.toggle', $seat) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="{{ $seat->is_active ? 'text-amber-600' : 'text-green-600' }} hover:underline">
                                                {{ $seat->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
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