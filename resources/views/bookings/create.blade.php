<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Book a Seat</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Error messages from the booking rules --}}
            @if ($errors->any())
                <div class="p-4 rounded-md bg-red-100 text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if (auth()->user()->isBlocked())

                {{-- Blocked student. Explain why, and hide the booking form --}}
                <div class="p-6 rounded-lg bg-amber-50 border border-amber-200">
                    <h3 class="font-semibold text-amber-900">Your booking access is paused</h3>
                    <p class="mt-2 text-amber-800">
                        You missed {{ config('libspot.no_show_limit') }} bookings, so you can't book seats until
                        <strong>{{ auth()->user()->blocked_until->format('l, j F, g:i A') }}</strong>.
                    </p>
                    <p class="mt-2 text-sm text-amber-700">
                        If you think this is a mistake, please speak to a librarian.
                    </p>
                </div>

            @else

                {{-- Part 1. Choose when --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 mb-4">1. Choose when</h3>

                    <form method="GET" action="{{ route('bookings.create') }}" class="grid gap-4 sm:grid-cols-4 items-end">
                        <div>
                            <x-input-label for="date" value="Date" />
                            <select id="date" name="date"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($dates as $value => $label)
                                    <option value="{{ $value }}" @selected(request('date') == $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="start_hour" value="Start time" />
                            <select id="start_hour" name="start_hour"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($startHours as $value => $label)
                                    <option value="{{ $value }}" @selected(request('start_hour') == $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="hours" value="How long" />
                            <select id="hours" name="hours"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @for ($h = 1; $h <= $maxHours; $h++)
                                    <option value="{{ $h }}" @selected(request('hours') == $h)>{{ $h }} {{ $h === 1 ? 'hour' : 'hours' }}</option>
                                @endfor
                            </select>
                        </div>

                        <div>
                            <x-primary-button class="w-full justify-center">Find free seats</x-primary-button>
                        </div>
                    </form>
                </div>

                {{-- Part 2. Pick a seat (only after searching) --}}
                @if ($search)
                    @php
                        $chosenDate = \Carbon\Carbon::parse($search['date']);
                        $from = $chosenDate->copy()->setTime((int) $search['start_hour'], 0)->format('g:i A');
                        $to = $chosenDate->copy()->setTime((int) $search['start_hour'] + (int) $search['hours'], 0)->format('g:i A');
                    @endphp

                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <h3 class="font-semibold text-gray-900">2. Pick a free seat</h3>
                        <p class="text-sm text-gray-600 mb-6">
                            {{ $chosenDate->format('l, j F') }}, {{ $from }} to {{ $to }}
                        </p>

                        @if ($seatsByZone->isEmpty())
                            <p class="text-gray-600">Sorry, no seats are free at this time. Please try another time.</p>
                        @else
                            @foreach ($seatsByZone as $zoneName => $seats)
                                <div class="mb-6">
                                    <h4 class="text-xs font-medium text-gray-500 uppercase mb-2">{{ $zoneName }}</h4>

                                    <div class="flex flex-wrap gap-3">
                                        @foreach ($seats as $seat)
                                            <form method="POST" action="{{ route('bookings.store') }}">
                                                @csrf
                                                <input type="hidden" name="seat_id" value="{{ $seat->id }}">
                                                <input type="hidden" name="date" value="{{ $search['date'] }}">
                                                <input type="hidden" name="start_hour" value="{{ $search['start_hour'] }}">
                                                <input type="hidden" name="hours" value="{{ $search['hours'] }}">

                                                <button type="submit"
                                                    onclick="return confirm('Book seat {{ $seat->code }}?')"
                                                    class="px-4 py-2 rounded-md border border-indigo-200 bg-indigo-50 text-indigo-700 font-medium hover:bg-indigo-100">
                                                    {{ $seat->code }}
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                @endif

            @endif
        </div>
    </div>
</x-app-layout>