<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Librarian Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-gray-900">
                Welcome, {{ auth()->user()->name }}.
                You are logged in as a <strong>librarian</strong>.
            </div>

            {{-- Quick links --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <a href="{{ route('librarian.attendance.index') }}"
                   class="block bg-white shadow-sm sm:rounded-lg p-6 hover:bg-gray-50">
                    <h3 class="font-semibold text-gray-900">Today's Bookings</h3>
                    <p class="text-sm text-gray-600 mt-1">Mark students as attended or no-show.</p>
                </a>

                <a href="{{ route('librarian.reservations.index') }}"
                   class="block bg-white shadow-sm sm:rounded-lg p-6 hover:bg-gray-50">
                    <h3 class="font-semibold text-gray-900">Reservations Desk</h3>
                    <p class="text-sm text-gray-600 mt-1">Mark books as collected or returned.</p>
                </a>

                <a href="{{ route('librarian.books.index') }}"
                   class="block bg-white shadow-sm sm:rounded-lg p-6 hover:bg-gray-50">
                    <h3 class="font-semibold text-gray-900">Manage Books</h3>
                    <p class="text-sm text-gray-600 mt-1">Add books and set how many copies you have.</p>
                </a>

                <a href="{{ route('librarian.zones.index') }}"
                   class="block bg-white shadow-sm sm:rounded-lg p-6 hover:bg-gray-50">
                    <h3 class="font-semibold text-gray-900">Manage Zones</h3>
                    <p class="text-sm text-gray-600 mt-1">Add and edit library study zones.</p>
                </a>

                <a href="{{ route('librarian.seats.index') }}"
                   class="block bg-white shadow-sm sm:rounded-lg p-6 hover:bg-gray-50">
                    <h3 class="font-semibold text-gray-900">Manage Seats</h3>
                    <p class="text-sm text-gray-600 mt-1">Add seats to zones and switch them on or off.</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>