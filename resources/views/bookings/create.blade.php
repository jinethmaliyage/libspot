@php
    // Where each seat sits on the 3D picture (percent from the left, percent from the top)
    $places = [
        'Q-01' => [13.2, 49.2], 'Q-02' => [21.6, 46.0], 'Q-03' => [29.9, 43.0], 'Q-04' => [37.9, 40.0],
        'Q-05' => [16.4, 68.2], 'Q-06' => [25.5, 64.5], 'Q-07' => [34.3, 60.9], 'Q-08' => [42.9, 57.4],
        'G-01' => [49.0, 34.4], 'G-02' => [56.5, 37.8], 'G-03' => [59.8, 30.3], 'G-04' => [54.6, 50.9],
        'G-05' => [62.8, 54.9], 'G-06' => [66.2, 46.3],
        'C-01' => [70.7, 27.7], 'C-02' => [78.6, 24.8], 'C-03' => [77.8, 43.3], 'C-04' => [86.1, 39.9],
    ];

    // New seats that are not in the picture are listed under the map
    $onMap = $seats->filter(fn ($seat) => isset($places[$seat->code]));
    $others = $seats->reject(fn ($seat) => isset($places[$seat->code]));

    // The colours of a seat label
    $colours = fn ($free) => $free ? 'bg-white text-navy hover:bg-orange-100' : 'bg-slate-300 text-slate-600 cursor-not-allowed';
@endphp

<x-app-layout>
    <div class="min-h-screen bg-lavender pb-16">
        <div class="max-w-[1312px] mx-auto px-4 sm:px-6 pt-6">

            <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-navy">Pick your seat</h1>

            {{-- Error messages from the booking rules --}}
            @if ($errors->any())
                <p class="mt-5 rounded-2xl bg-red-100 px-5 py-4 font-medium text-red-900">{{ $errors->first() }}</p>
            @endif

            @if (auth()->user()->isBlocked())

                {{-- Blocked student. Explain why, and hide the map --}}
                <div class="mt-6 rounded-[26px] bg-white p-8 shadow-lg shadow-navy-dark/10">
                    <h2 class="text-2xl font-bold text-navy">Your seat booking is paused</h2>
                    <p class="mt-2 text-lg text-slate-600">
                        You missed {{ config('libspot.no_show_limit') }} bookings, so you can't book seats until
                        <strong>{{ auth()->user()->blocked_until->format('l, j F, g:i A') }}</strong>.
                    </p>
                    <p class="mt-2 text-slate-500">If you think this is a mistake, please speak to a librarian.</p>
                </div>

            @else

                <p class="mt-3 text-lg text-slate-600">{{ count($freeIds) }} of {{ $seats->count() }} seats are free on {{ $from->format('l, j F') }}, {{ $from->format('g A') }} to {{ $to->format('g A') }}.</p>

                {{-- "picked" is the seat the student clicked. "changed" becomes true when the time was changed but not searched yet --}}
                <div x-data="{ picked: null, changed: false }">

                    {{-- Part 1. Choose when --}}
                    <form method="GET" action="{{ route('bookings.create') }}" @change="changed = true"
                          class="mt-6 grid gap-3 rounded-[26px] bg-white p-4 shadow-lg shadow-navy-dark/10 sm:grid-cols-2 xl:grid-cols-4">
                        <label class="rounded-2xl bg-slate-100 px-4 pt-2.5 pb-1">
                            <span class="text-sm text-slate-500">Date</span>
                            <select name="date" autocomplete="off" class="block w-full border-0 bg-transparent p-0 pb-1.5 text-lg font-semibold text-navy focus:ring-0">
                                @foreach ($dates as $value => $label)
                                    <option value="{{ $value }}" @selected($search['date'] == $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="rounded-2xl bg-slate-100 px-4 pt-2.5 pb-1">
                            <span class="text-sm text-slate-500">Start time</span>
                            <select name="start_hour" autocomplete="off" class="block w-full border-0 bg-transparent p-0 pb-1.5 text-lg font-semibold text-navy focus:ring-0">
                                @foreach ($startHours as $value => $label)
                                    <option value="{{ $value }}" @selected($search['start_hour'] == $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="rounded-2xl bg-slate-100 px-4 pt-2.5 pb-1">
                            <span class="text-sm text-slate-500">How long</span>
                            <select name="hours" autocomplete="off" class="block w-full border-0 bg-transparent p-0 pb-1.5 text-lg font-semibold text-navy focus:ring-0">
                                @for ($h = 1; $h <= $maxHours; $h++)
                                    <option value="{{ $h }}" @selected($search['hours'] == $h)>{{ $h }} {{ Str::plural('hour', $h) }}</option>
                                @endfor
                            </select>
                        </label>
                        <button type="submit" class="min-h-[60px] rounded-2xl bg-navy text-xl font-bold text-white transition hover:bg-brand">Show free seats</button>
                    </form>

                    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_350px]">

                        {{-- Part 2. The 3D map --}}
                        <div class="min-w-0 rounded-[28px] bg-white p-5 sm:p-6 shadow-lg shadow-navy-dark/10 transition" :class="changed && 'opacity-40'">
                            <div class="flex flex-wrap justify-end gap-5 font-medium text-navy">
                                <span class="flex items-center gap-2"><span class="h-4 w-4 rounded border-2 border-navy bg-white"></span>Free</span>
                                <span class="flex items-center gap-2"><span class="h-4 w-4 rounded bg-slate-300"></span>Taken</span>
                                <span class="flex items-center gap-2"><span class="h-4 w-4 rounded bg-brand-light"></span>Your choice</span>
                            </div>

                            <div class="overflow-x-auto">
                                <div class="relative min-w-[640px]">
                                    <img src="{{ asset('images/floor.png') }}" alt="3D view of the library floor with the Quiet, Group Study and Computer zones" width="1535" height="850" class="block w-full h-auto">

                                    @foreach ($onMap as $seat)
                                        @php($free = in_array($seat->id, $freeIds))
                                        <button type="button" @disabled(! $free)
                                            @click="picked = { id: {{ $seat->id }}, code: @js($seat->code), zone: @js($seat->zone->name) }"
                                            aria-label="{{ $seat->code }}, {{ $free ? 'free' : 'taken' }}"
                                            :class="picked?.id === {{ $seat->id }} && '!bg-brand-light !text-navy-dark scale-[1.35] z-10'"
                                            class="absolute -translate-x-1/2 -translate-y-1/2 rounded-lg px-2 py-1 text-[13px] font-bold whitespace-nowrap shadow-md shadow-navy-dark/50 transition {{ $colours($free) }}"
                                            style="left: {{ $places[$seat->code][0] }}%; top: {{ $places[$seat->code][1] }}%">{{ $seat->code }}</button>
                                    @endforeach

                                    <span class="absolute left-[30%] top-[87%] -translate-x-1/2 rounded-lg bg-navy px-3 py-1.5 text-sm font-semibold text-white whitespace-nowrap">Quiet Zone</span>
                                    <span class="absolute left-[63%] top-[71%] -translate-x-1/2 rounded-lg bg-navy px-3 py-1.5 text-sm font-semibold text-white whitespace-nowrap">Group Study</span>
                                    <span class="absolute left-[88%] top-[58%] -translate-x-1/2 rounded-lg bg-navy px-3 py-1.5 text-sm font-semibold text-white whitespace-nowrap">Computers</span>
                                </div>
                            </div>

                            @if ($others->isNotEmpty())
                                <div class="mt-4 flex flex-wrap items-center gap-3 rounded-2xl bg-slate-100 p-4">
                                    <span class="font-semibold text-navy">More seats</span>
                                    @foreach ($others as $seat)
                                        @php($free = in_array($seat->id, $freeIds))
                                        <button type="button" @disabled(! $free)
                                            @click="picked = { id: {{ $seat->id }}, code: @js($seat->code), zone: @js($seat->zone->name) }"
                                            aria-label="{{ $seat->code }}, {{ $free ? 'free' : 'taken' }}"
                                            :class="picked?.id === {{ $seat->id }} && '!bg-brand-light !text-navy-dark'"
                                            class="rounded-lg px-3 py-1.5 font-bold shadow transition {{ $colours($free) }}">{{ $seat->code }}</button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Part 3. Confirm --}}
                        <form method="POST" action="{{ route('bookings.store') }}" class="flex flex-col rounded-[28px] bg-navy p-7 text-white shadow-lg shadow-navy-dark/20">
                            @csrf
                            <input type="hidden" name="seat_id" :value="picked?.id">
                            <input type="hidden" name="date" value="{{ $search['date'] }}">
                            <input type="hidden" name="start_hour" value="{{ $search['start_hour'] }}">
                            <input type="hidden" name="hours" value="{{ $search['hours'] }}">

                            <h2 class="text-2xl font-bold">Your booking</h2>
                            <p class="mt-5 text-6xl font-bold tracking-tight" aria-live="polite" x-text="picked ? picked.code : '?'">?</p>
                            <p class="mt-2 text-lg text-lavender" x-text="picked ? picked.zone : 'Click a white seat on the map'">Click a white seat on the map</p>

                            <dl class="mt-6 space-y-3 border-t border-dashed border-white/40 pt-6 text-lg">
                                <div class="flex justify-between gap-4"><dt class="text-lavender">Date</dt><dd class="font-semibold">{{ $from->format('D, j M') }}</dd></div>
                                <div class="flex justify-between gap-4"><dt class="text-lavender">Time</dt><dd class="font-semibold">{{ $from->format('g A') }} to {{ $to->format('g A') }}</dd></div>
                                <div class="flex justify-between gap-4"><dt class="text-lavender">Length</dt><dd class="font-semibold">{{ $search['hours'] }} {{ Str::plural('hour', (int) $search['hours']) }}</dd></div>
                            </dl>

                            <div class="mt-auto pt-8">
                                <button type="submit" disabled :disabled="! picked || changed"
                                    class="w-full min-h-[60px] rounded-2xl bg-brand px-4 text-xl font-bold transition enabled:hover:bg-brand-light enabled:hover:text-navy-dark disabled:bg-white/15 disabled:text-white/80 disabled:cursor-not-allowed"
                                    x-text="changed ? 'Show free seats first' : (picked ? 'Book ' + picked.code : 'Choose a seat')">Choose a seat</button>
                                <p class="mt-4 text-lavender">You can cancel until {{ config('libspot.cancel_before_minutes') }} minutes before.</p>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>