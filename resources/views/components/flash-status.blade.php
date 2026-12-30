@if (session('status'))
    <div role="status" {{ $attributes->merge(['class' => 'rounded-2xl border border-[#bfd8cc] bg-[#edf7f0] px-4 py-3 text-sm text-[#24543e]']) }}>{{ __(session('status')) }}</div>
@endif
