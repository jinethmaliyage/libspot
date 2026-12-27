<x-app-layout>
    <div class="min-h-screen bg-lavender pb-16">
        <div class="max-w-[1312px] mx-auto px-4 sm:px-6 pt-6">

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-navy">Seats</h1>
                    <p class="mt-3 text-lg text-slate-600">Switch a seat off when it is broken, and students can't book it.</p>
                </div>
                <a href="{{ route('librarian.seats.create') }}" class="rounded-2xl bg-brand px-7 py-4 text-lg font-bold text-white transition hover:bg-navy">Add a seat</a>
            </div>

            {{-- Messages --}}
            @if (session('success'))
                <p class="mt-5 rounded-2xl bg-green-100 px-5 py-4 font-medium text-green-900">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p class="mt-5 rounded-2xl bg-red-100 px-5 py-4 font-medium text-red-900">{{ session('error') }}</p>
            @endif

            {{-- Filter by zone --}}
            <div class="mt-6 flex flex-wrap gap-2">
                <a href="{{ route('librarian.seats.index') }}" @if (! $selectedZone) aria-current="page" @endif
                   class="rounded-xl px-5 py-3 font-semibold transition {{ $selectedZone ? 'bg-white text-navy hover:bg-orange-100' : 'bg-navy text-white' }}">All zones</a>
                @foreach ($zones as $zone)
                    <a href="{{ route('librarian.seats.index', ['zone' => $zone->id]) }}" @if ($selectedZone == $zone->id) aria-current="page" @endif
                       class="rounded-xl px-5 py-3 font-semibold transition {{ $selectedZone == $zone->id ? 'bg-navy text-white' : 'bg-white text-navy hover:bg-orange-100' }}">{{ $zone->name }}</a>
                @endforeach
            </div>

            {{-- One group for each zone --}}
            @forelse ($seats->groupBy(fn ($seat) => $seat->zone->name) as $zoneName => $zoneSeats)
                <div class="mt-9 flex items-baseline gap-3">
                    <h2 class="text-2xl font-bold text-navy">{{ $zoneName }}</h2>
                    <p class="text-slate-600">{{ $zoneSeats->where('is_active', true)->count() }} of {{ $zoneSeats->count() }} switched on</p>
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($zoneSeats as $seat)
                        <article class="rounded-[20px] p-5 {{ $seat->is_active ? 'bg-white shadow-lg shadow-navy-dark/10' : 'border-2 border-dashed border-slate-400 bg-white/50' }}">
                            <div class="flex items-center justify-between gap-3">
                                <strong class="text-3xl tracking-tight whitespace-nowrap {{ $seat->is_active ? 'text-navy' : 'text-slate-500' }}">{{ $seat->code }}</strong>
                                <span class="flex items-center gap-2 font-medium text-slate-600">
                                    <span class="h-3 w-3 rounded-sm {{ $seat->is_active ? 'bg-green-600' : 'bg-slate-400' }}"></span>{{ $seat->is_active ? 'On' : 'Off' }}
                                </span>
                            </div>
                            <div class="mt-4 grid grid-cols-2 gap-2">
                                <a href="{{ route('librarian.seats.edit', $seat) }}" aria-label="Edit seat {{ $seat->code }}" class="rounded-xl border-2 border-lavender py-2 text-center font-semibold text-navy transition hover:border-navy">Edit</a>
                                <form method="POST" action="{{ route('librarian.seats.toggle', $seat) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" aria-label="Switch {{ $seat->is_active ? 'off' : 'on' }} seat {{ $seat->code }}"
                                        class="w-full rounded-xl border-2 py-2 font-semibold transition {{ $seat->is_active ? 'border-lavender text-red-700 hover:border-red-700' : 'border-navy bg-navy text-white hover:border-brand hover:bg-brand' }}">{{ $seat->is_active ? 'Switch off' : 'Switch on' }}</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @empty
                <div class="mt-6 rounded-[22px] bg-white p-8 shadow-lg shadow-navy-dark/10">
                    <p class="text-xl font-bold text-navy">No seats here</p>
                    <p class="mt-1 text-slate-500">Add a seat to this zone and it will show here.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>