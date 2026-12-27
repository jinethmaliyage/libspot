<x-guest-layout>
    <h1 class="text-4xl font-bold tracking-tight">Welcome back</h1>
    <p class="mt-2 text-lg text-slate-600">Log in to book a seat or reserve a book.</p>

    <!-- Session Status -->
    <x-auth-session-status class="mt-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5 rounded-[26px] bg-white p-7 shadow-lg shadow-navy-dark/10">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex items-center gap-2.5">
                <input id="remember_me" type="checkbox" name="remember" class="h-5 w-5 rounded border-2 border-slate-400 text-navy focus:ring-navy">
                <span class="text-slate-600">Remember me</span>
            </label>
            @if (Route::has('password.request'))
                <a class="font-semibold underline hover:text-brand" href="{{ route('password.request') }}">Forgot password?</a>
            @endif
        </div>

        <x-primary-button class="w-full">Log in</x-primary-button>
    </form>

    <p class="mt-6 text-center text-slate-600">
        New to LibSpot?
        <a href="{{ route('register') }}" class="font-semibold text-navy underline hover:text-brand">Create an account</a>
    </p>
</x-guest-layout>
