@php
    // The filter buttons
    $tabs = [
        'active' => 'Active',
        'waiting' => 'Waiting to collect',
        'borrowed' => 'Borrowed',
        'all' => 'All',
    ];

    // The words and colours for reservations that are finished
    $labels = [
        'returned' => ['Returned', 'bg-green-100 text-green-900'],
        'expired' => ['Not collected', 'bg-red-100 text-red-900'],
        'cancelled' => ['Cancelled', 'bg-slate-200 text-slate-700'],
    ];

    // The same cover colours as the student Books page
    $covers = ['bg-navy', 'bg-orange-800', 'bg-indigo-700', 'bg-navy-dark', 'bg-teal-800'];
@endphp

<x-app-layout>
    <div class="min-h-screen bg-lavender pb-16">
        <div class="max-w-[1312px] mx-auto px-4 sm:px-6 pt-6">

            <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-navy">Reservations desk</h1>
            <p class="mt-3 text-lg text-slate-600">Hand out reserved books and take them back.</p>

            {{-- Messages --}}
            @if (session('success'))
                <p class="mt-5 rounded-2xl bg-green-100 px-5 py-4 font-medium text-green-900">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <p class="mt-5 rounded-2xl bg-red-100 px-5 py-4 font-medium text-red-900">{{ $errors->first() }}</p>
            @endif

            {{-- Search --}}
            <form method="GET" action="{{ route('librarian.reservations.index') }}" class="mt-6 flex flex-col gap-3 rounded-[26px] bg-white p-4 shadow-lg shadow-navy-dark/10 sm:flex-row">
                <input type="hidden" name="show" value="{{ $show }}">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search by student or book" aria-label="Search reservations"
                    class="min-h-[60px] min-w-0 flex-1 rounded-2xl border-0 bg-slate-100 px-5 text-lg font-medium text-navy placeholder:text-slate-500 focus:ring-2 focus:ring-navy">
                <button type="submit" class="min-h-[60px] rounded-2xl bg-navy px-12 text-xl font-bold text-white transition hover:bg-brand">Search</button>
            </form>

            {{-- Filters --}}
            <div class="mt-5 flex flex-wrap items-center gap-2">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('librarian.reservations.index', ['show' => $key, 'q' => $search ?: null]) }}" @if ($show === $key) aria-current="page" @endif
                       class="rounded-xl px-5 py-3 font-semibold transition {{ $show === $key ? 'bg-navy text-white' : 'bg-white text-navy hover:bg-orange-100' }}">{{ $label }}</a>
                @endforeach
                @if ($search !== '')
                    <a href="{{ route('librarian.reservations.index', ['show' => $show]) }}" class="px-3 py-3 font-semibold text-navy underline">Clear search</a>
                @endif
            </div>

            @if ($reservations->isEmpty())
                <div class="mt-5 rounded-[22px] bg-white p-8 shadow-lg shadow-navy-dark/10">
                    <p class="text-xl font-bold text-navy">No reservations here</p>
                    <p class="mt-1 text-slate-500">Try another filter or a different search.</p>
                </div>
            @else
                <ul class="mt-5 divide-y divide-lavender rounded-[22px] bg-white px-6 shadow-lg shadow-navy-dark/10">
                    @foreach ($reservations as $reservation)
                        @php($status = $reservation->displayStatus())
                        <li class="flex flex-wrap items-center gap-x-6 gap-y-3 py-4">
                            <div class="flex min-w-[240px] flex-[1.3] items-center gap-4">
                                <span class="h-16 w-11 shrink-0 rounded-l-sm rounded-r-md border-l-4 border-white/25 shadow-md {{ $covers[$reservation->book_id % count($covers)] }}" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <p class="text-lg font-semibold leading-snug text-navy">{{ $reservation->book->title }}</p>
                                    <p class="text-slate-500">{{ $reservation->book->author }}</p>
                                </div>
                            </div>
                            <div class="min-w-[200px] flex-1">
                                <p class="font-semibold text-navy">{{ $reservation->user->name }}</p>
                                <p class="break-words text-slate-500">{{ $reservation->user->email }}</p>
                            </div>
                            <p class="w-full text-slate-600 sm:w-44">
                                @if ($status === 'reserved')
                                    Collect by<br><strong class="text-navy">{{ $reservation->expires_at->format('D j M, g:i A') }}</strong>
                                @elseif ($status === 'collected')
                                    Borrowed since<br><strong class="text-navy">{{ $reservation->collected_at?->format('D j M') }}</strong>
                                @elseif ($status === 'returned')
                                    Returned on<br><strong class="text-navy">{{ $reservation->returned_at?->format('D j M') }}</strong>
                                @else
                                    Reserved on<br><strong class="text-navy">{{ $reservation->created_at->format('D j M') }}</strong>
                                @endif
                            </p>
                            <div class="lg:w-44 lg:text-right">
                                @if ($status === 'reserved')
                                    <form method="POST" action="{{ route('librarian.reservations.collect', $reservation) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-xl bg-navy px-5 py-2.5 font-semibold text-white transition hover:bg-brand">Mark collected</button>
                                    </form>
                                @elseif ($status === 'collected')
                                    <form method="POST" action="{{ route('librarian.reservations.return', $reservation) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-xl border-2 border-lavender px-5 py-2 font-semibold text-navy transition hover:border-navy">Mark returned</button>
                                    </form>
                                @else
                                    <span class="inline-block rounded-lg px-3 py-1.5 text-sm font-semibold {{ $labels[$status][1] }}">{{ $labels[$status][0] }}</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-8">{{ $reservations->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>