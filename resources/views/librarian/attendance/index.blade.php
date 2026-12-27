@php
    // How many bookings have each status on this day
    $left = $bookings->where('status', 'booked')->count();
    $attended = $bookings->where('status', 'attended')->count();
    $missed = $bookings->where('status', 'no_show')->count();

    // The words and colours for bookings that are already marked
    $labels = [
        'attended' => ['Attended', 'bg-green-100 text-green-900'],
        'no_show' => ['Missed', 'bg-red-100 text-red-900'],
    ];

    // The links for the day before and the day after
    $dayLink = fn ($days) => route('librarian.attendance.index', ['date' => $date->copy()->addDays($days)->toDateString()]);
@endphp

<x-app-layout>
    <div class="min-h-screen bg-lavender pb-16">
        <div class="max-w-[1312px] mx-auto px-4 sm:px-6 pt-6">

            <div class="flex flex-wrap items-end justify-between gap-5">
                <div>
                    <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-navy">{{ $date->isToday() ? "Today's bookings" : 'Bookings' }}</h1>
                    <p class="mt-3 text-lg text-slate-600">{{ $date->format('l, j F Y') }}</p>
                </div>

                {{-- Choose a day --}}
                <form method="GET" action="{{ route('librarian.attendance.index') }}" class="flex items-center gap-2 rounded-2xl bg-white p-2 shadow-lg shadow-navy-dark/10">
                    <a href="{{ $dayLink(-1) }}" aria-label="Day before" class="flex h-12 w-12 items-center justify-center rounded-xl text-2xl font-bold text-navy transition hover:bg-lavender">&lsaquo;</a>
                    <input type="date" name="date" value="{{ $date->toDateString() }}" aria-label="Choose a day" onchange="if (this.value) this.form.submit()"
                        class="h-12 rounded-xl border-0 bg-slate-100 font-semibold text-navy focus:ring-2 focus:ring-navy">
                    <a href="{{ $dayLink(1) }}" aria-label="Day after" class="flex h-12 w-12 items-center justify-center rounded-xl text-2xl font-bold text-navy transition hover:bg-lavender">&rsaquo;</a>
                    @unless ($date->isToday())
                        <a href="{{ route('librarian.attendance.index') }}" class="flex h-12 items-center rounded-xl bg-navy px-5 font-bold text-white transition hover:bg-brand">Today</a>
                    @endunless
                </form>
            </div>

            {{-- Messages --}}
            @if (session('success'))
                <p class="mt-5 rounded-2xl bg-green-100 px-5 py-4 font-medium text-green-900">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <p class="mt-5 rounded-2xl bg-red-100 px-5 py-4 font-medium text-red-900">{{ $errors->first() }}</p>
            @endif

            @if ($bookings->isEmpty())
                <div class="mt-7 rounded-[22px] bg-white p-8 shadow-lg shadow-navy-dark/10">
                    <p class="text-xl font-bold text-navy">No bookings on this day</p>
                    <p class="mt-1 text-slate-500">Choose another day to see its bookings.</p>
                </div>
            @else
                {{-- The day in numbers --}}
                <div class="mt-7 grid grid-cols-2 gap-x-8 gap-y-5 rounded-[22px] bg-navy px-7 py-6 text-lavender shadow-lg shadow-navy-dark/20 lg:grid-cols-4">
                    <p><strong class="text-4xl text-white">{{ $bookings->count() }}</strong> {{ Str::plural('booking', $bookings->count()) }}</p>
                    <p><strong class="text-4xl {{ $left > 0 ? 'text-brand-light' : 'text-white' }}">{{ $left }}</strong> left to mark</p>
                    <p><strong class="text-4xl text-white">{{ $attended }}</strong> attended</p>
                    <p><strong class="text-4xl text-white">{{ $missed }}</strong> missed</p>
                </div>

                {{-- The list, in time order --}}
                <ul class="mt-5 divide-y divide-lavender rounded-[22px] bg-white px-6 shadow-lg shadow-navy-dark/10">
                    @foreach ($bookings as $booking)
                        @php($started = $booking->booking_date->copy()->setTime($booking->start_hour, 0)->isPast())
                        <li class="flex flex-wrap items-center gap-x-6 gap-y-3 py-4">
                            <strong class="w-20 text-2xl tracking-tight whitespace-nowrap text-navy">{{ $booking->seat->code }}</strong>
                            <div class="min-w-[180px] flex-1">
                                <p class="text-lg font-semibold text-navy">{{ $booking->user->name }}</p>
                                <p class="break-words text-slate-500">{{ $booking->user->email }}</p>
                            </div>
                            <div class="w-full sm:w-52">
                                <p class="font-semibold text-navy">{{ $booking->timeRange() }}</p>
                                <p class="text-slate-500">{{ $booking->seat->zone->name }}</p>
                            </div>
                            <div class="flex gap-2 lg:w-60 lg:justify-end">
                                @if (isset($labels[$booking->status]))
                                    <span class="rounded-lg px-3 py-1.5 text-sm font-semibold {{ $labels[$booking->status][1] }}">{{ $labels[$booking->status][0] }}</span>
                                @elseif ($booking->booking_date->isFuture())
                                    <span class="rounded-lg bg-lavender px-3 py-1.5 text-sm font-semibold text-navy">Booked</span>
                                @else
                                    <form method="POST" action="{{ route('librarian.attendance.attended', $booking) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-xl bg-navy px-5 py-2.5 font-semibold text-white transition hover:bg-brand">Attended</button>
                                    </form>
                                    {{-- A student can only be a no-show after the start time --}}
                                    @if ($started)
                                        <form method="POST" action="{{ route('librarian.attendance.no-show', $booking) }}" onsubmit="return confirm('Mark as no-show? The student gets a strike.')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-xl border-2 border-lavender px-5 py-2 font-semibold text-navy transition hover:border-navy">No-show</button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-app-layout>