@php
    $user = auth()->user();

    // Icon shapes
    $icons = [
        'home' => '<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'seat' => '<path d="M7 4v9h10V4M5 13h14v4H5zM7 17v4M17 17v4"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'book' => '<path d="M12 7c-2-2-5-3-9-3v15c4 0 7 1 9 3 2-2 5-3 9-3V4c-4 0-7 1-9 3zM12 7v15"/>',
        'bookmark' => '<path d="M6 3h12v18l-6-4-6 4z"/>',
        'map' => '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2zM9 4v14M15 6v14"/>',
        'chart' => '<path d="M4 20V11M10 20V4M16 20v-7M22 20H2"/>',
    ];

    if ($user->isLibrarian()) {
        $home = 'librarian.dashboard';

        // Small orange numbers. Bookings to mark today, and books waiting at the desk
        $bookingCount = App\Models\SeatBooking::where('status', 'booked')->whereDate('booking_date', today())->count();
        $bookCount = App\Models\BookReservation::where('status', 'reserved')->where('expires_at', '>', now())->count();

        // Each link has a name, a route, the pages where it is active, an icon and a number
        $links = [
            ['Dashboard', 'librarian.dashboard', 'librarian.dashboard', 'home', 0],
            ['Bookings', 'librarian.attendance.index', 'librarian.attendance.*', 'calendar', $bookingCount],
            ['Reservations', 'librarian.reservations.index', 'librarian.reservations.*', 'bookmark', $bookCount],
            ['Books', 'librarian.books.index', 'librarian.books.*', 'book', 0],
            ['Zones', 'librarian.zones.index', 'librarian.zones.*', 'map', 0],
            ['Seats', 'librarian.seats.index', 'librarian.seats.*', 'seat', 0],
            ['Reports', 'librarian.reports.index', 'librarian.reports.*', 'chart', 0],
        ];
    } else {
        $home = 'dashboard';

        // Small orange numbers. Bookings coming up, and books to collect
        $bookingCount = $user->seatBookings()
            ->where('status', 'booked')
            ->where(fn ($query) => $query
                ->whereDate('booking_date', '>', today())
                ->orWhere(fn ($query) => $query->whereDate('booking_date', today())->where('end_hour', '>', now()->hour)))
            ->count();
        $bookCount = $user->bookReservations()->where('status', 'reserved')->where('expires_at', '>', now())->count();

        $links = [
            ['Dashboard', 'dashboard', 'dashboard', 'home', 0],
            ['Book a seat', 'bookings.create', 'bookings.create', 'seat', 0],
            ['My bookings', 'bookings.index', 'bookings.index', 'calendar', $bookingCount],
            ['Books', 'catalogue.index', 'catalogue.*', 'book', 0],
            ['Reservations', 'reservations.index', 'reservations.*', 'bookmark', $bookCount],
        ];
    }
@endphp

<nav x-data="{ open: false }" class="bg-lavender p-4 sm:px-9 sm:py-6">
    <div class="relative z-30 mx-auto max-w-[1400px] rounded-[22px] bg-white py-3 pl-5 pr-3.5 text-navy shadow-xl shadow-navy-dark/15">
        <div class="flex items-center justify-between gap-4">

            <!-- Logo -->
            <a href="{{ route($home) }}" class="flex items-center gap-3 shrink-0">
                <svg class="w-10 h-10" viewBox="0 0 76 70" fill="none" aria-hidden="true">
                    <path d="M38 34C30 27 18 25 5 26v32c13-1 25 1 33 8 8-7 20-9 33-8V26c-13-1-25 1-33 8z" fill="#232B60" />
                    <path d="M38 36v28" stroke="#FFFFFF" stroke-width="3" />
                    <path d="M38 2a13 13 0 0 0-13 13c0 9 13 20 13 20s13-11 13-20A13 13 0 0 0 38 2z" fill="#F08A2C" stroke="#FFFFFF" stroke-width="3" />
                    <circle cx="38" cy="15" r="5" fill="#FFFFFF" />
                </svg>
                <span class="text-[27px] font-bold tracking-tight">LibSpot</span>
            </a>

            <!-- Links on a big screen -->
            <div class="hidden xl:flex items-center gap-1">
                @foreach ($links as [$label, $route, $active, $icon, $count])
                    <a href="{{ route($route) }}"
                       class="flex items-center gap-2 h-12 px-3.5 rounded-[14px] font-semibold whitespace-nowrap transition {{ request()->routeIs($active) ? 'bg-navy text-white' : 'hover:bg-lavender' }}">
                        <svg class="hidden min-[1440px]:block w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>
                        {{ $label }}
                        @if ($count > 0)
                            <span class="flex items-center justify-center min-w-[22px] h-[22px] px-1.5 rounded-full bg-brand-light text-navy-dark text-xs font-bold">{{ $count }}</span>
                        @endif
                    </a>
                @endforeach
            </div>

            <!-- User menu on a big screen -->
            <div class="hidden xl:block shrink-0">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button type="button" class="flex items-center gap-2.5 h-[52px] pl-1.5 pr-3.5 rounded-full bg-lavender font-semibold">
                            <span class="flex items-center justify-center w-10 h-10 rounded-full bg-brand-light text-navy-dark font-bold">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                            <span class="max-w-[150px] truncate">{{ $user->name }}</span>
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">Profile</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-100">Log out</button>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Menu button on a small screen -->
            <button type="button" @click="open = ! open" :aria-expanded="open" aria-label="Open menu" class="xl:hidden p-2.5 rounded-xl bg-lavender">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
            </button>
        </div>

        <!-- Links on a small screen -->
        <div x-show="open" style="display: none" class="xl:hidden mt-3 space-y-1">
            @foreach ($links as [$label, $route, $active, $icon, $count])
                <a href="{{ route($route) }}" class="flex items-center gap-3 px-4 py-3 rounded-xl font-semibold {{ request()->routeIs($active) ? 'bg-navy text-white' : '' }}">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>
                    {{ $label }}
                    @if ($count > 0)
                        <span class="flex items-center justify-center min-w-[22px] h-[22px] px-1.5 rounded-full bg-brand-light text-navy-dark text-xs font-bold">{{ $count }}</span>
                    @endif
                </a>
            @endforeach
            <a href="{{ route('profile.edit') }}" class="block px-4 py-3 font-semibold">Profile</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-4 py-3 font-semibold">Log out</button>
            </form>
        </div>
    </div>
</nav>