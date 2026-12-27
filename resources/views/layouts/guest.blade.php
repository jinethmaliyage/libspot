<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'LibSpot') }}</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-navy antialiased">
        <div class="grid min-h-screen bg-lavender p-3 sm:p-4 lg:grid-cols-[1.1fr_1fr]">

            {{-- Photo side --}}
            <div class="relative flex flex-col justify-between overflow-hidden rounded-[34px] bg-navy-dark p-7 text-white sm:p-12">
                <img src="{{ asset('images/hall.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover object-right">
                <div class="absolute inset-0 bg-gradient-to-t from-navy-dark via-navy-dark/70 to-navy-dark/40"></div>
                <a href="/" class="relative" aria-label="LibSpot home page"><x-application-logo /></a>
                <p class="relative mt-10 hidden max-w-lg text-5xl font-bold leading-[1.08] tracking-tight lg:block">Find your seat before you arrive</p>
            </div>

            {{-- Form side --}}
            <main class="flex items-center justify-center px-2 py-10 sm:px-10">
                <div class="w-full max-w-md">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
