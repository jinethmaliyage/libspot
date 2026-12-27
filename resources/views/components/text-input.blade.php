@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-[54px] rounded-xl border-0 bg-slate-100 px-4 text-lg text-navy focus:ring-2 focus:ring-navy']) }}>
