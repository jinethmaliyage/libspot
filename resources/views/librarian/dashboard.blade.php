@php
    $places = config('seatmap');
    $inUseCount = $inUse->count();
    $peak = $busyHours->firstWhere('peak', true);

    // The big title changes with the work that is left
    $title = match (true) {
        $toMark > 0 => $toMark.' '.Str::plural('booking', $toMark).' left to mark today',
        $bookingsToday > 0 => 'All bookings are marked',
        default => 'No bookings today',
    };

    // New seats that are not in the picture are listed under the map
    $onMap = $seats->filter(fn ($seat) => isset($places[$seat->code]));
    $others = $seats->reject(fn ($seat) => isset($places[$seat->code]));
@endphp

<x-app-layout>
    {{-- The minus margin pulls the photo up behind the menu --}}
    <div class="-mt-[100px] sm:-mt-[124px] bg-white">

        {{-- Big photo --}}
        <div class="p-2 sm:p-4">
            <section class="relative overflow-hidden rounded-[34px] bg-navy-dark text-white">
                <img src="{{ asset('images/hall.jpg') }}" alt="Library study hall with long wooden tables" class="absolute inset-0 w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-r from-navy-dark via-navy-dark/80 to-navy-dark/20"></div>

                <div class="relative max-w-[1312px] mx-auto px-6 pt-36 pb-12 sm:pt-44 flex flex-wrap items-end justify-between gap-9">
                    <div class="max-w-[720px]">
                        <p class="text-xl font-semibold text-orange-300">{{ $greeting }}, {{ auth()->user()->name }}</p>
                        <h1 class="mt-3 text-4xl sm:text-5xl xl:text-6xl font-bold leading-[1.05] tracking-tight text-balance">{{ $title }}</h1>
                        <p class="mt-5 text-xl text-lavender">{{ now()->format('l, j F Y') }}</p>
                        <div class="mt-7 flex flex-wrap gap-3">
                            <a href="{{ route('librarian.attendance.index') }}" class="rounded-2xl bg-brand px-7 py-4 text-lg font-bold transition hover:bg-white hover:text-navy">Mark attendance</a>
                            <a href="{{ route('librarian.reservations.index') }}" class="rounded-2xl border-2 border-white/50 bg-navy-dark/60 px-7 py-3.5 text-lg font-bold transition hover:bg-white hover:text-navy">Reservations desk</a>
                        </div>
                    </div>

                    <aside class="w-full sm:w-[330px] rounded-[26px] border border-white/20 bg-navy-dark/90 p-6">
                        <p class="text-lavender">Seats in use now</p>
                        <p class="mt-1"><strong class="text-5xl tracking-tight">{{ $inUseCount }}</strong> <span class="text-xl text-lavender">of {{ $seats->count() }}</span></p>
                        <div class="mt-4 h-2 overflow-hidden rounded bg-white/20">
                            <div class="h-full bg-brand-light" style="width: {{ $seats->isEmpty() ? 0 : round($inUseCount / $seats->count() * 100) }}%"></div>
                        </div>
                    </aside>
                </div>
            </section>
        </div>

        {{-- Messages --}}
        <div class="max-w-[1312px] mx-auto px-6">
            @if (session('success'))
                <p class="mt-2 rounded-2xl bg-green-100 px-5 py-4 font-medium text-green-900">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <p class="mt-2 rounded-2xl bg-red-100 px-5 py-4 font-medium text-red-900">{{ $errors->first() }}</p>
            @endif
        </div>

        {{-- Today's numbers --}}
        <section class="max-w-[1312px] mx-auto px-6 pt-6 pb-14 grid gap-8 sm:grid-cols-2 xl:grid-cols-4 text-slate-500">
            <a href="{{ route('librarian.attendance.index') }}" class="group">
                <p><strong class="text-4xl text-navy group-hover:text-brand">{{ $bookingsToday }}</strong> {{ Str::plural('booking', $bookingsToday) }} today</p>
                <p class="mt-1 text-sm">{{ $toMark }} left to mark</p>
            </a>
            <a href="{{ route('librarian.reservations.index', ['show' => 'waiting']) }}" class="group">
                <p><strong class="text-4xl text-navy group-hover:text-brand">{{ $toCollect }}</strong> {{ Str::plural('book', $toCollect) }} to collect</p>
                <p class="mt-1 text-sm">{{ $expiringToday }} {{ $expiringToday === 1 ? 'expires' : 'expire' }} today</p>
            </a>
            <a href="{{ route('librarian.reservations.index', ['show' => 'borrowed']) }}" class="group">
                <p><strong class="text-4xl text-navy group-hover:text-brand">{{ $borrowed }}</strong> {{ Str::plural('book', $borrowed) }} borrowed</p>
                <p class="mt-1 text-sm">Out with students</p>
            </a>
            <div>
                <p><strong class="text-4xl {{ $blocked > 0 ? 'text-red-700' : 'text-navy' }}">{{ $blocked }}</strong> blocked {{ Str::plural('student', $blocked) }}</p>
                <p class="mt-1 text-sm">For {{ config('libspot.no_show_limit') }} missed bookings</p>
            </div>
        </section>

        <section class="bg-lavender py-14">
            <div class="max-w-[1312px] mx-auto px-4 sm:px-6">

                <div class="grid gap-6 xl:grid-cols-[1fr_380px]">

                    {{-- Live 3D map --}}
                    <div class="min-w-0 rounded-[28px] bg-white p-5 sm:p-6 shadow-lg shadow-navy-dark/10">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="text-2xl font-bold text-navy">The library right now</h2>
                            <div class="flex gap-5 font-medium text-navy">
                                <span class="flex items-center gap-2"><span class="h-4 w-4 rounded border-2 border-navy bg-white"></span>Free</span>
                                <span class="flex items-center gap-2"><span class="h-4 w-4 rounded bg-brand-light"></span>In use</span>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <div class="relative min-w-[640px]">
                                <img src="{{ asset('images/floor.png') }}" alt="3D view of the library floor" width="1535" height="850" class="block w-full h-auto">
                                @foreach ($onMap as $seat)
                                    @php($current = $inUse->get($seat->id))
                                    <span class="absolute -translate-x-1/2 -translate-y-1/2 rounded-lg px-2 py-1 text-center text-[13px] font-bold leading-tight whitespace-nowrap shadow-md shadow-navy-dark/50 {{ $current ? 'z-10 bg-brand-light text-navy-dark' : 'bg-white text-navy' }}"
                                        style="left: {{ $places[$seat->code][0] }}%; top: {{ $places[$seat->code][1] }}%">
                                        {{ $seat->code }}
                                        @if ($current)
                                            <span class="block text-[11px] font-semibold">{{ Str::before($current->user->name, ' ') }}</span>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        @if ($others->isNotEmpty())
                            <div class="mt-4 flex flex-wrap items-center gap-3 rounded-2xl bg-slate-100 p-4">
                                <span class="font-semibold text-navy">More seats</span>
                                @foreach ($others as $seat)
                                    @php($current = $inUse->get($seat->id))
                                    <span class="rounded-lg px-3 py-1.5 font-bold shadow {{ $current ? 'bg-brand-light text-navy-dark' : 'bg-white text-navy' }}">{{ $seat->code }}{{ $current ? ', '.Str::before($current->user->name, ' ') : '' }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Busiest hours chart --}}
                    <div class="flex flex-col rounded-[28px] bg-navy p-7 text-white shadow-lg shadow-navy-dark/20">
                        <h2 class="text-2xl font-bold">Busiest hours</h2>
                        <p class="mt-2 text-lavender">
                            {{ $peak ? "Last 7 days. {$peak['label']} is the busiest." : 'No bookings in the last 7 days.' }}
                        </p>
                        <div class="mt-6 flex min-h-[220px] flex-1 items-end gap-1.5">
                            @foreach ($busyHours as $bar)
                                <div class="flex h-full flex-1 flex-col justify-end text-center" title="{{ $bar['label'] }}, {{ $bar['count'] }} bookings">
                                    <span class="text-xs {{ $bar['peak'] ? 'font-bold text-white' : 'text-lavender' }}">{{ $bar['count'] }}</span>
                                    <div class="mt-1 rounded-t {{ $bar['peak'] ? 'bg-brand-light' : 'bg-indigo-300/70' }}" style="height: {{ max(2, $bar['percent'] * 0.85) }}%"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-2 flex justify-between text-sm text-lavender">
                            <span>{{ $busyHours->first()['label'] }}</span>
                            <span>{{ $busyHours->last()['label'] }}</span>
                        </div>
                        <a href="{{ route('librarian.reports.index') }}" class="mt-7 rounded-2xl bg-white py-4 text-center text-lg font-bold text-navy transition hover:bg-brand-light">View full reports</a>
                    </div>
                </div>

                {{-- Next students today --}}
                <div class="mt-14 flex items-center justify-between gap-4">
                    <h2 class="text-3xl sm:text-4xl font-bold tracking-tight text-navy">Next up today</h2>
                    <a href="{{ route('librarian.attendance.index') }}" class="py-2 text-lg font-semibold text-navy hover:text-brand">View all &rsaquo;</a>
                </div>

                @if ($nextUp->isEmpty())
                    <div class="mt-5 rounded-[22px] bg-white p-8 shadow-lg shadow-navy-dark/10">
                        <p class="text-xl font-bold text-navy">Nobody else today</p>
                        <p class="mt-1 text-slate-500">New bookings for today will show here.</p>
                    </div>
                @else
                    <ul class="mt-5 divide-y divide-lavender rounded-[22px] bg-white px-6 shadow-lg shadow-navy-dark/10">
                        @foreach ($nextUp as $booking)
                            <li class="flex flex-wrap items-center gap-x-6 gap-y-3 py-4">
                                <strong class="w-20 text-2xl tracking-tight whitespace-nowrap text-navy">{{ $booking->seat->code }}</strong>
                                <div class="min-w-[180px] flex-1">
                                    <p class="text-lg font-semibold text-navy">{{ $booking->user->name }}</p>
                                    <p class="text-slate-500">{{ $booking->timeRange() }}, {{ $booking->seat->zone->name }}</p>
                                </div>
                                <div class="flex gap-2">
                                    <form method="POST" action="{{ route('librarian.attendance.attended', $booking) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-xl bg-navy px-5 py-2.5 font-semibold text-white transition hover:bg-brand">Attended</button>
                                    </form>
                                    {{-- A student can only be a no-show after the start time --}}
                                    @if ($booking->start_hour <= now()->hour)
                                        <form method="POST" action="{{ route('librarian.attendance.no-show', $booking) }}" onsubmit="return confirm('Mark as no-show? The student gets a strike.')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-xl border-2 border-lavender px-5 py-2 font-semibold text-navy transition hover:border-navy">No-show</button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>
</x-app-layout>