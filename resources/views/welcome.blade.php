<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Book a library seat and reserve books before you arrive.">

        <title>LibSpot, library seats and books</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-navy antialiased">

        {{-- Big photo --}}
        <div class="p-2 sm:p-4">
            <section class="relative overflow-hidden rounded-[34px] bg-navy-dark text-white">
                <img src="{{ asset('images/hall.jpg') }}" alt="Library study hall with long wooden tables" class="absolute inset-0 h-full w-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-r from-navy-dark via-navy-dark/80 to-navy-dark/20"></div>

                <div class="relative mx-auto max-w-[1312px] px-6">
                    <header class="flex flex-wrap items-center justify-between gap-4 py-7">
                        <a href="/" aria-label="LibSpot home page"><x-application-logo /></a>
                        <nav class="flex items-center gap-2 text-lg font-semibold">
                            @auth
                                <a href="{{ route('dashboard') }}" class="rounded-xl bg-white px-6 py-3 text-navy transition hover:bg-brand-light">My dashboard</a>
                            @else
                                <a href="{{ route('login') }}" class="rounded-xl px-5 py-3 transition hover:bg-white/15">Log in</a>
                                <a href="{{ route('register') }}" class="rounded-xl bg-white px-6 py-3 text-navy transition hover:bg-brand-light">Sign up</a>
                            @endauth
                        </nav>
                    </header>

                    <div class="max-w-[760px] pb-24 pt-16 sm:pb-32 sm:pt-28">
                        <h1 class="text-5xl font-bold leading-[1.02] tracking-tight sm:text-7xl xl:text-[84px]">Find your seat before you arrive</h1>
                        <p class="mt-6 max-w-xl text-xl leading-relaxed text-lavender">See which library seats are free, pick one on the 3D floor, and reserve the books you need.</p>
                        <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="mt-9 inline-block rounded-2xl bg-brand px-9 py-5 text-xl font-bold transition hover:bg-white hover:text-navy">{{ auth()->check() ? 'Go to my dashboard' : 'Book your first seat' }}</a>
                    </div>
                </div>
            </section>
        </div>

        {{-- The 3D floor --}}
        <section class="mx-auto grid max-w-[1312px] items-center gap-10 px-6 py-16 lg:grid-cols-[1.5fr_1fr] lg:py-24">
            <img src="{{ asset('images/floor.png') }}" alt="3D view of the library with a quiet zone, a group study zone and a computer zone" width="1535" height="850" class="h-auto w-full">
            <div>
                <h2 class="text-4xl font-bold leading-tight tracking-tight sm:text-5xl">Choose the exact seat</h2>
                <p class="mt-5 text-xl leading-relaxed text-slate-600">Quiet zone, group tables or a computer. Click a white seat on the map and it is yours for up to {{ config('libspot.max_hours_per_day') }} hours a day.</p>
            </div>
        </section>

        {{-- The rules, in plain words --}}
        <section class="bg-lavender py-16 lg:py-20">
            <div class="mx-auto max-w-[1312px] px-6">
                <h2 class="text-4xl font-bold tracking-tight sm:text-5xl">Good to know</h2>
                <dl class="mt-9 grid gap-x-14 gap-y-9 md:grid-cols-3">
                    <div class="border-t-4 border-navy pt-5">
                        <dt class="text-2xl font-bold">Book {{ config('libspot.book_days_ahead') }} days ahead</dt>
                        <dd class="mt-2 text-lg leading-relaxed text-slate-600">Plans changed? Cancel until {{ config('libspot.cancel_before_minutes') }} minutes before you start.</dd>
                    </div>
                    <div class="border-t-4 border-navy pt-5">
                        <dt class="text-2xl font-bold">Books wait {{ config('libspot.reservation_hold_hours') }} hours</dt>
                        <dd class="mt-2 text-lg leading-relaxed text-slate-600">Reserve a book online, then collect it from the library desk.</dd>
                    </div>
                    <div class="border-t-4 border-brand pt-5">
                        <dt class="text-2xl font-bold">Please come, or cancel</dt>
                        <dd class="mt-2 text-lg leading-relaxed text-slate-600">After {{ config('libspot.no_show_limit') }} missed bookings, seat booking pauses for {{ config('libspot.no_show_block_days') }} days. This keeps seats free for everyone.</dd>
                    </div>
                </dl>
            </div>
        </section>
    </body>
</html>
