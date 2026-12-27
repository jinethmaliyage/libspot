<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-[54px] items-center justify-center rounded-xl bg-brand px-7 text-lg font-bold text-white transition hover:bg-navy focus:outline-none focus:ring-2 focus:ring-navy focus:ring-offset-2']) }}>
    {{ $slot }}
</button>
