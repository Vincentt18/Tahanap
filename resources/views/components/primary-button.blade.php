<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-xl border border-transparent bg-[#123f42] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2 active:bg-[#0b292b]']) }}>
    {{ $slot }}
</button>
