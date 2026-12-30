@if (session('status'))
    <div role="status" {{ $attributes->merge(['class' => 'rounded-2xl border border-good-line bg-good-soft px-4 py-3 text-sm text-good']) }}>{{ __(session('status')) }}</div>
@endif
