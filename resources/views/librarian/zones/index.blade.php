<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Manage Zones</h2>
            <a href="{{ route('librarian.zones.create') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                + Add Zone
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

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @if ($zones->isEmpty())
                    <p class="p-6 text-gray-600">No zones yet. Click "Add Zone" to create the first one.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Seats</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($zones as $zone)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $zone->name }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $zone->description ?? '—' }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $zone->seats_count }}</td>
                                    <td class="px-6 py-4 text-right space-x-3">
                                        <a href="{{ route('librarian.zones.edit', $zone) }}"
                                           class="text-indigo-600 hover:underline">Edit</a>

                                        <form method="POST" action="{{ route('librarian.zones.destroy', $zone) }}"
                                              class="inline" onsubmit="return confirm('Delete this zone?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:underline">Delete</button>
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