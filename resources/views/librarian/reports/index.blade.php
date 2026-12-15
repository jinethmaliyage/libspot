<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Reports</h2>
                <p class="text-sm text-gray-500">{{ $from->format('j M') }} to {{ $to->format('j M Y') }}</p>
            </div>

            {{-- Period filter --}}
            <div class="flex gap-2">
                @foreach ($options as $option)
                    <a href="{{ route('librarian.reports.index', ['days' => $option]) }}"
                       class="px-4 py-2 rounded-full text-sm font-medium
                              {{ $days === $option ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                        Last {{ $option }} days
                    </a>
                @endforeach
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Key numbers --}}
            <div class="grid gap-4 grid-cols-2 lg:grid-cols-5">
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase">Seat bookings</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $totals['bookings'] }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $totals['hours'] }} hours booked</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase">Attendance rate</p>
                    <p class="mt-2 text-3xl font-bold text-green-600">{{ $totals['attendanceRate'] }}%</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $totals['attended'] }} attended</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase">No-show rate</p>
                    <p class="mt-2 text-3xl font-bold text-red-600">{{ $totals['noShowRate'] }}%</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $totals['noShows'] }} missed</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase">Book reservations</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $books['total'] }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $books['expired'] }} expired</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase">Collection rate</p>
                    <p class="mt-2 text-3xl font-bold text-amber-600">{{ $books['collectionRate'] }}%</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $books['collected'] }} picked up</p>
                </div>
            </div>

            {{-- Busiest hours chart --}}
            @php $peak = $hours->firstWhere('peak', true); @endphp
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h3 class="font-semibold text-gray-900">Busiest hours</h3>
                    @if ($peak)
                        <p class="text-sm text-gray-600">Peak time is <strong class="text-indigo-700">{{ $peak['label'] }}</strong></p>
                    @endif
                </div>

                <div class="mt-6 flex items-end gap-2 h-56" role="img" aria-label="Bookings for each hour of the day">
                    @foreach ($hours as $hour)
                        <div class="flex-1 h-full flex flex-col justify-end items-center">
                            <span class="text-xs text-gray-500 mb-1">{{ $hour['count'] }}</span>
                            <div class="w-full rounded-t {{ $hour['peak'] ? 'bg-indigo-600' : 'bg-indigo-200' }}"
                                 style="height: {{ max($hour['percent'], 2) }}%"></div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 flex gap-2">
                    @foreach ($hours as $hour)
                        <span class="flex-1 text-center text-xs text-gray-500">{{ $hour['label'] }}</span>
                    @endforeach
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">

                {{-- Zone use --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900">Zone use</h3>
                    <p class="text-sm text-gray-500">Share of all hours booked</p>

                    @forelse ($zones as $zone)
                        <div class="mt-5">
                            <div class="flex justify-between text-sm">
                                <span class="font-medium text-gray-900">{{ $zone['name'] }}</span>
                                <span class="text-gray-600">{{ $zone['hours'] }} h · {{ $zone['percent'] }}%</span>
                            </div>
                            <div class="mt-2 h-3 rounded-full bg-gray-100">
                                <div class="h-3 rounded-full bg-indigo-500" style="width: {{ $zone['percent'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="mt-4 text-sm text-gray-600">No bookings in this period.</p>
                    @endforelse
                </div>

                {{-- Most booked seats --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900">Most booked seats</h3>
                    <p class="text-sm text-gray-500">Top 5</p>

                    <ol class="mt-4 divide-y divide-gray-100">
                        @forelse ($topSeats as $index => $seat)
                            <li class="py-3 flex items-center justify-between">
                                <span class="flex items-center gap-3">
                                    <span class="w-7 h-7 rounded-full bg-gray-100 text-gray-700 text-sm font-semibold flex items-center justify-center">{{ $index + 1 }}</span>
                                    <span>
                                        <span class="font-semibold text-gray-900">{{ $seat['code'] }}</span>
                                        <span class="text-sm text-gray-500">· {{ $seat['zone'] }}</span>
                                    </span>
                                </span>
                                <span class="text-sm text-gray-700">{{ $seat['count'] }} bookings</span>
                            </li>
                        @empty
                            <li class="py-3 text-sm text-gray-600">No bookings in this period.</li>
                        @endforelse
                    </ol>
                </div>

                {{-- Most reserved books --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900">Most reserved books</h3>
                    <p class="text-sm text-gray-500">Top 5</p>

                    <ol class="mt-4 divide-y divide-gray-100">
                        @forelse ($books['top'] as $index => $book)
                            <li class="py-3 flex items-center justify-between gap-4">
                                <span class="flex items-center gap-3 min-w-0">
                                    <span class="shrink-0 w-7 h-7 rounded-full bg-amber-100 text-amber-800 text-sm font-semibold flex items-center justify-center">{{ $index + 1 }}</span>
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-gray-900 truncate">{{ $book['title'] }}</span>
                                        <span class="block text-sm text-gray-500 truncate">{{ $book['author'] }}</span>
                                    </span>
                                </span>
                                <span class="shrink-0 text-sm text-gray-700">{{ $book['count'] }} times</span>
                            </li>
                        @empty
                            <li class="py-3 text-sm text-gray-600">No reservations in this period.</li>
                        @endforelse
                    </ol>
                </div>

                {{-- Most no-shows --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900">Most missed bookings</h3>
                    <p class="text-sm text-gray-500">Students who may need a reminder</p>

                    <ol class="mt-4 divide-y divide-gray-100">
                        @forelse ($noShowStudents as $student)
                            <li class="py-3 flex items-center justify-between gap-4">
                                <span class="min-w-0">
                                    <span class="block font-medium text-gray-900">{{ $student['name'] }}</span>
                                    <span class="block text-sm text-gray-500 truncate">{{ $student['email'] }}</span>
                                </span>
                                <span class="shrink-0 px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">{{ $student['count'] }} missed</span>
                            </li>
                        @empty
                            <li class="py-3 text-sm text-gray-600">No missed bookings in this period. 🎉</li>
                        @endforelse
                    </ol>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>