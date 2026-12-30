@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-[#d6d2c8] bg-white text-[#17383a] shadow-sm focus:border-[#123f42] focus:ring-[#123f42]']) }}>
