<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Add Seat</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @if ($zones->isEmpty())
                    <p class="text-gray-600">
                        You need at least one zone before adding seats.
                        <a href="{{ route('librarian.zones.create') }}" class="text-indigo-600 hover:underline">Add a zone</a>
                    </p>
                @else
                    <form method="POST" action="{{ route('librarian.seats.store') }}" class="space-y-6">
                        @csrf

                        @include('librarian.seats._form')

                        <div class="flex items-center gap-4">
                            <x-primary-button>Save Seat</x-primary-button>
                            <a href="{{ route('librarian.seats.index') }}" class="text-gray-600 hover:underline">Cancel</a>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>