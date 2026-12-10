<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Book Catalogue</h2>
            <a href="{{ route('reservations.index') }}" class="text-sm text-indigo-600 hover:underline">My Reservations →</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Error messages from the reservation rules --}}
            @if ($errors->any())
                <div class="p-4 rounded-md bg-red-100 text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{-- Search --}}
            <form method="GET" action="{{ route('catalogue.index') }}" class="flex flex-wrap items-center gap-3">
                <input type="text" name="q" value="{{ $search }}" placeholder="Search by title, author or ISBN"
                    class="w-full sm:w-96 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <x-primary-button>Search</x-primary-button>
                @if ($search !== '')
                    <a href="{{ route('catalogue.index') }}" class="text-sm text-gray-600 hover:underline">Clear</a>
                @endif
            </form>

            @if ($books->isEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6 text-gray-600">
                    {{ $search !== '' ? 'No books match your search.' : 'No books in the catalogue yet.' }}
                </div>
            @else
                {{-- One card per book --}}
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($books as $book)
                        @php $available = max(0, $book->total_copies - $book->held_count); @endphp

                        <div class="bg-white shadow-sm sm:rounded-lg p-6 flex flex-col">
                            <div class="flex-1">
                                @if ($book->category)
                                    <p class="text-xs font-medium text-indigo-600 uppercase">{{ $book->category }}</p>
                                @endif
                                <h3 class="mt-1 font-semibold text-gray-900">{{ $book->title }}</h3>
                                <p class="text-sm text-gray-600">{{ $book->author }}</p>

                                <p class="mt-3">
                                    <span class="px-2 py-1 text-xs rounded-full {{ $available > 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $available }} of {{ $book->total_copies }} available
                                    </span>
                                </p>
                            </div>

                            <div class="mt-4">
                                @if (in_array($book->id, $myBookIds))
                                    <span class="block text-center px-4 py-2 rounded-md bg-indigo-50 text-indigo-700 text-sm font-medium">
                                        Reserved by you
                                    </span>
                                @elseif ($available > 0)
                                    <form method="POST" action="{{ route('catalogue.reserve', $book) }}"
                                          onsubmit="return confirm('Reserve this book?');">
                                        @csrf
                                        <x-primary-button class="w-full justify-center">Reserve</x-primary-button>
                                    </form>
                                @else
                                    <span class="block text-center px-4 py-2 rounded-md bg-gray-100 text-gray-500 text-sm">
                                        All copies taken
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                {{ $books->links() }}
            @endif
        </div>
    </div>
</x-app-layout>