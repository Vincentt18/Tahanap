@inject('listingFacts', 'App\Services\ListingFacts')
@php($facts = $listingFacts->forPage($listing))
@if ($facts !== [])
    <ul class="mt-5 flex flex-wrap gap-x-6 gap-y-3 rounded-2xl border border-line bg-white px-5 py-4" aria-label="{{ __('Quick facts') }}">
        @foreach ($facts as [$icon, $fact])
            <li class="flex items-center gap-2 text-sm font-semibold text-brand"><x-icon :name="$icon" class="text-gold-dark" />{{ $fact }}</li>
        @endforeach
    </ul>
@endif
