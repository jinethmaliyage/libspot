<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit Seat {{ $seat->code }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('librarian.seats.update', $seat) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    @include('librarian.seats._form')

                    <div class="flex items-center gap-4">
                        <x-primary-button>Update Seat</x-primary-button>
                        <a href="{{ route('librarian.seats.index') }}" class="text-gray-600 hover:underline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>