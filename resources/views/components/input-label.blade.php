@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-semibold text-navy']) }}>
    {{ $value ?? $slot }}
</label>
