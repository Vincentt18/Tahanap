@props(['href', 'icon', 'value', 'label', 'isUrgent' => false])
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'flex items-center gap-4 rounded-2xl border p-5 transition hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] '.($isUrgent ? 'border-[#ecd3a6] bg-[#fdf5e6]' : 'border-[#e7e2d7] bg-white')]) }}>
    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl {{ $isUrgent ? 'bg-[#c57d2a] text-white' : 'bg-[#eaf2ef] text-[#123f42]' }}"><x-icon :name="$icon" /></span>
    <span class="min-w-0">
        <span class="block break-words text-xl font-bold leading-tight text-[#123f42]">{{ $value }}</span>
        <span class="mt-0.5 block text-sm text-[#52676a]">{{ $label }}</span>
    </span>
</a>
