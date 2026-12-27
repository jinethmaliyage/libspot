<x-guest-layout>
    <h1 class="text-4xl font-bold tracking-tight">Create your account</h1>
    <p class="mt-2 text-lg text-slate-600">For students. It takes one minute.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-7 space-y-5 rounded-[26px] bg-white p-7 shadow-lg shadow-navy-dark/10">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" value="Name" />
            <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" value="Type the password again" />
            <x-text-input id="password_confirmation" class="mt-1 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Create account</x-primary-button>
    </form>

    <p class="mt-6 text-center text-slate-600">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-navy underline hover:text-brand">Log in</a>
    </p>
</x-guest-layout>
