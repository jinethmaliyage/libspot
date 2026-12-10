<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Manage Books</h2>
            <a href="{{ route('librarian.books.create') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                + Add Book
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            {{-- Messages --}}
            @if (session('success'))
                <div class="p-4 rounded-md bg-green-100 text-green-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-4 rounded-md bg-red-100 text-red-800">{{ session('error') }}</div>
            @endif

            {{-- Search --}}
            <form method="GET" action="{{ route('librarian.books.index') }}" class="flex flex-wrap items-center gap-3">
                <input type="text" name="q" value="{{ $search }}" placeholder="Search by title, author or ISBN"
                    class="w-full sm:w-80 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <x-primary-button>Search</x-primary-button>
                @if ($search !== '')
                    <a href="{{ route('librarian.books.index') }}" class="text-sm text-gray-600 hover:underline">Clear</a>
                @endif
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @if ($books->isEmpty())
                    <p class="p-6 text-gray-600">
                        {{ $search !== '' ? 'No books match your search.' : 'No books yet. Click "Add Book" to add the first one.' }}
                    </p>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Author</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Available</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($books as $book)
                                @php $available = max(0, $book->total_copies - $book->held_count); @endphp
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-gray-900">{{ $book->title }}</div>
                                        @if ($book->isbn)
                                            <div class="text-xs text-gray-500">ISBN {{ $book->isbn }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">{{ $book->author }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $book->category ?? '—' }}</td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-1 text-xs rounded-full {{ $available > 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                            {{ $available }} of {{ $book->total_copies }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-3">
                                        <a href="{{ route('librarian.books.edit', $book) }}" class="text-indigo-600 hover:underline">Edit</a>

                                        <form method="POST" action="{{ route('librarian.books.destroy', $book) }}"
                                              class="inline" onsubmit="return confirm('Delete this book?');">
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

            {{-- Page links (only shows when there are more than 10 books) --}}
            {{ $books->links() }}
        </div>
    </div>
</x-app-layout>