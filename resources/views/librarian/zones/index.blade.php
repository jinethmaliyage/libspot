@php
    // Which photo belongs to which zone
    $photoFor = fn ($name) => match (true) {
        str_contains($name, 'Quiet') => 'quiet.jpg',
        str_contains($name, 'Group') => 'group.jpg',
        str_contains($name, 'Computer') => 'computers.jpg',
        default => 'hall.jpg',
    };
@endphp

<x-app-layout>
    <div class="min-h-screen bg-lavender pb-16">
        <div class="max-w-[1312px] mx-auto px-4 sm:px-6 pt-6">

            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-navy">Zones</h1>
                <a href="{{ route('librarian.zones.create') }}" class="rounded-2xl bg-brand px-7 py-4 text-lg font-bold text-white transition hover:bg-navy">Add a zone</a>
            </div>

            {{-- Messages --}}
            @if (session('success'))
                <p class="mt-5 rounded-2xl bg-green-100 px-5 py-4 font-medium text-green-900">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p class="mt-5 rounded-2xl bg-red-100 px-5 py-4 font-medium text-red-900">{{ session('error') }}</p>
            @endif

            @if ($zones->isEmpty())
                <div class="mt-7 rounded-[22px] bg-white p-8 shadow-lg shadow-navy-dark/10">
                    <p class="text-xl font-bold text-navy">No zones yet</p>
                    <p class="mt-1 text-slate-500">Add your first zone, then add seats to it.</p>
                </div>
            @else
                <div class="mt-7 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($zones as $zone)
                        <article class="flex flex-col overflow-hidden rounded-[24px] bg-white shadow-lg shadow-navy-dark/10">
                            <img src="{{ asset('images/'.$photoFor($zone->name)) }}" alt="" class="h-52 w-full object-cover">
                            <div class="flex flex-1 flex-col p-6">
                                <h2 class="text-2xl font-bold text-navy">{{ $zone->name }}</h2>
                                <p class="mt-1 text-slate-500">{{ $zone->description ?? 'No description' }}</p>
                                <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-6">
                                    <a href="{{ route('librarian.seats.index', ['zone' => $zone->id]) }}" class="text-navy hover:text-brand">
                                        <strong class="text-3xl">{{ $zone->seats_count }}</strong> {{ Str::plural('seat', $zone->seats_count) }}
                                    </a>
                                    <div class="flex gap-2">
                                        <a href="{{ route('librarian.zones.edit', $zone) }}" aria-label="Edit {{ $zone->name }}" class="rounded-xl bg-navy px-5 py-2.5 font-semibold text-white transition hover:bg-brand">Edit</a>
                                        {{-- Only an empty zone can be deleted --}}
                                        @if ($zone->seats_count === 0)
                                            <form method="POST" action="{{ route('librarian.zones.destroy', $zone) }}" onsubmit="return confirm('Delete this zone?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Delete {{ $zone->name }}" class="rounded-xl border-2 border-lavender px-5 py-2 font-semibold text-red-700 transition hover:border-red-700">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>