@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-field bg-white text-ink shadow-sm focus:border-brand focus:ring-brand']) }}>
