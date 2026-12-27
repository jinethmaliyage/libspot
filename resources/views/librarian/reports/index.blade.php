@php
    $peak = $hours->firstWhere('peak', true);
    $marked = $totals['attended'] + $totals['noShows'];
@endphp

<x-app-layout>
    <div class="min-h-screen bg-lavender pb-16">
        <div class="max-w-[1312px] mx-auto px-4 sm:px-6 pt-6">

            <div class="flex flex-wrap items-end justify-between gap-5">
                <div>
                    <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-navy">Reports</h1>
                    <p class="mt-3 text-lg text-slate-600">{{ $from->format('j M') }} to {{ $to->format('j M Y') }}</p>
                </div>

                {{-- Choose the period --}}
                <div class="flex flex-wrap gap-2">
                    @foreach ($options as $option)
                        <a href="{{ route('librarian.reports.index', ['days' => $option]) }}" @if ($days === $option) aria-current="page" @endif
                           class="rounded-xl px-5 py-3 font-semibold transition {{ $days === $option ? 'bg-navy text-white' : 'bg-white text-navy hover:bg-orange-100' }}">Last {{ $option }} days</a>
                    @endforeach
                </div>
            </div>

            {{-- Attendance and the busiest hours --}}
            <section class="mt-7 grid gap-10 rounded-[28px] bg-navy p-6 text-white shadow-lg shadow-navy-dark/20 sm:p-9 xl:grid-cols-[300px_1fr] xl:gap-14">
                <div class="flex flex-col">
                    <h2 class="text-xl font-bold">Students who came</h2>
                    <p class="mt-3 text-7xl font-bold tracking-tight xl:text-8xl">{{ $totals['attendanceRate'] }}%</p>

                    {{-- Orange is attended, grey is missed --}}
                    <div class="mt-5 h-3 overflow-hidden rounded bg-white/25">
                        <div class="h-full bg-brand-light" style="width: {{ $totals['attendanceRate'] }}%"></div>
                    </div>
                    <p class="mt-3 text-lg text-lavender">{{ $totals['attended'] }} attended, {{ $totals['noShows'] }} missed</p>
                    <p class="mt-auto pt-6 text-lavender">Counted from {{ $marked }} marked {{ Str::plural('booking', $marked) }}.</p>
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="text-xl font-bold">Busiest hours</h2>
                        <p class="text-lavender">{{ $peak ? "{$peak['label']} is the busiest" : 'No bookings in this period' }}</p>
                    </div>
                    <div class="mt-6 flex h-60 items-end gap-1.5 sm:gap-2.5" role="img" aria-label="Bookings for each hour of the day{{ $peak ? ', highest at '.$peak['label'] : '' }}">
                        @foreach ($hours as $hour)
                            <div class="flex h-full flex-1 flex-col items-center justify-end">
                                <span class="mb-1.5 text-sm {{ $hour['peak'] ? 'font-bold text-white' : 'text-lavender' }}">{{ $hour['count'] }}</span>
                                <div class="w-full rounded-t-md {{ $hour['peak'] ? 'bg-brand-light' : 'bg-indigo-300/70' }}" style="height: {{ max(2, $hour['percent'] * 0.88) }}%"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-2 flex gap-1.5 text-center text-xs text-lavender sm:gap-2.5 sm:text-sm">
                        {{-- On a phone, only every third hour has a label --}}
                        @foreach ($hours as $hour)
                            <span class="min-w-0 flex-1 whitespace-nowrap {{ $loop->index % 3 === 0 ? '' : 'invisible sm:visible' }}">{{ $hour['label'] }}</span>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Totals --}}
            <section class="mt-5 grid gap-x-8 gap-y-6 rounded-[22px] bg-white px-7 py-6 text-slate-500 shadow-lg shadow-navy-dark/10 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <p><strong class="text-4xl text-navy">{{ $totals['bookings'] }}</strong> seat {{ Str::plural('booking', $totals['bookings']) }}</p>
                    <p class="mt-1 text-sm">{{ $totals['cancelled'] }} more were cancelled</p>
                </div>
                <div>
                    <p><strong class="text-4xl text-navy">{{ $totals['hours'] }}</strong> hours booked</p>
                    <p class="mt-1 text-sm">In all zones together</p>
                </div>
                <div>
                    <p><strong class="text-4xl text-navy">{{ $books['total'] }}</strong> book {{ Str::plural('reservation', $books['total']) }}</p>
                    <p class="mt-1 text-sm">{{ $books['expired'] }} not collected in time</p>
                </div>
                <div>
                    <p><strong class="text-4xl text-navy">{{ $books['collectionRate'] }}%</strong> books collected</p>
                    <p class="mt-1 text-sm">{{ $books['collected'] }} picked up</p>
                </div>
            </section>

            <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">

                {{-- Zone use --}}
                <section class="rounded-[22px] bg-white p-7 shadow-lg shadow-navy-dark/10">
                    <h2 class="text-2xl font-bold text-navy">Zone use</h2>
                    <p class="mt-1 text-slate-500">Each zone's share of the booked hours</p>
                    @forelse ($zones as $zone)
                        <div class="mt-6">
                            <div class="flex justify-between gap-4 text-navy">
                                <span class="font-semibold">{{ $zone['name'] }}</span>
                                <span><strong>{{ $zone['percent'] }}%</strong> <span class="text-slate-500">{{ $zone['hours'] }} hours</span></span>
                            </div>
                            <div class="mt-2 h-4 overflow-hidden rounded-md bg-lavender">
                                <div class="h-full rounded-r-md {{ $loop->first ? 'bg-brand' : 'bg-navy' }}" style="width: {{ $zone['percent'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="mt-5 text-slate-500">No bookings in this period.</p>
                    @endforelse
                </section>

                {{-- Most booked seats --}}
                <section class="rounded-[22px] bg-white p-7 shadow-lg shadow-navy-dark/10">
                    <h2 class="text-2xl font-bold text-navy">Most booked seats</h2>
                    <ol class="mt-3 divide-y divide-lavender">
                        @forelse ($topSeats as $seat)
                            <li class="flex items-center justify-between gap-4 py-3">
                                <span class="flex items-baseline gap-4">
                                    <strong class="w-16 text-xl whitespace-nowrap text-navy">{{ $seat['code'] }}</strong>
                                    <span class="text-slate-500">{{ $seat['zone'] }}</span>
                                </span>
                                <span class="whitespace-nowrap font-semibold text-navy">{{ $seat['count'] }} {{ Str::plural('booking', $seat['count']) }}</span>
                            </li>
                        @empty
                            <li class="py-3 text-slate-500">No bookings in this period.</li>
                        @endforelse
                    </ol>
                </section>

                {{-- Most reserved books --}}
                <section class="rounded-[22px] bg-white p-7 shadow-lg shadow-navy-dark/10">
                    <h2 class="text-2xl font-bold text-navy">Most reserved books</h2>
                    <ol class="mt-3 divide-y divide-lavender">
                        @forelse ($books['top'] as $book)
                            <li class="flex items-center justify-between gap-4 py-3">
                                <span class="min-w-0">
                                    <span class="block font-semibold text-navy">{{ $book['title'] }}</span>
                                    <span class="block text-slate-500">{{ $book['author'] }}</span>
                                </span>
                                <span class="whitespace-nowrap font-semibold text-navy">{{ $book['count'] }} {{ Str::plural('time', $book['count']) }}</span>
                            </li>
                        @empty
                            <li class="py-3 text-slate-500">No reservations in this period.</li>
                        @endforelse
                    </ol>
                </section>

                {{-- Students who missed the most --}}
                <section class="rounded-[22px] bg-white p-7 shadow-lg shadow-navy-dark/10">
                    <h2 class="text-2xl font-bold text-navy">Most missed bookings</h2>
                    <p class="mt-1 text-slate-500">Students who may need a reminder</p>
                    <ol class="mt-2 divide-y divide-lavender">
                        @forelse ($noShowStudents as $student)
                            <li class="flex items-center justify-between gap-4 py-3">
                                <span class="min-w-0">
                                    <span class="block font-semibold text-navy">{{ $student['name'] }}</span>
                                    <span class="block break-all text-slate-500">{{ $student['email'] }}</span>
                                </span>
                                <span class="shrink-0 rounded-lg bg-red-100 px-3 py-1.5 text-sm font-semibold text-red-900">{{ $student['count'] }} missed</span>
                            </li>
                        @empty
                            <li class="py-3 text-slate-500">No missed bookings in this period.</li>
                        @endforelse
                    </ol>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>