<x-public-layout :title="__('Find a room near campus or work')">
    <section class="relative overflow-hidden bg-brand">
        <img src="{{ asset('images/room.webp') }}" alt="" width="960" height="636" fetchpriority="high" class="absolute inset-0 h-full w-full object-cover lg:left-auto lg:w-3/5">
        <div class="absolute inset-0 bg-gradient-to-r from-brand via-brand/90 to-brand/70 lg:via-brand/95 lg:to-brand/20" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8 lg:py-28">
            <div class="max-w-2xl">
                <p data-hero-reveal class="text-sm font-semibold uppercase tracking-[0.15em] text-gold-light">{{ __('A good place, closer to your day') }}</p>
                <h1 data-hero-reveal class="mt-4 text-4xl font-bold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">{{ __('Find a room that feels right, near where life happens.') }}</h1>
                <p data-hero-reveal class="mt-5 max-w-2xl text-lg leading-8 text-brand-line">{{ __('Browse welcoming boarding houses near your school or workplace. Compare rent, house rules, and approximate walking time.') }}</p>
            </div>

            <form data-hero-reveal method="GET" action="{{ route('listings.search') }}" class="mt-9 grid gap-3 rounded-2xl bg-white p-4 shadow-xl sm:grid-cols-[1.3fr_1fr_auto] sm:items-end sm:p-5">
                <div>
                    <label for="q" class="block text-xs font-semibold uppercase tracking-wide text-muted">{{ auth()->user()?->hasVerifiedEmail() ? __('Street, neighborhood, or name') : __('Neighborhood or listing') }}</label>
                    <input id="q" name="q" type="search" maxlength="100" placeholder="{{ __('Try Katipunan or Diliman') }}" class="mt-2 block w-full rounded-xl border-field px-4 py-3 text-ink placeholder:text-faint focus:border-brand focus:ring-brand">
                </div>
                <div>
                    <label for="reference_point_id" class="block text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Near a school or work') }}</label>
                    <select id="reference_point_id" name="reference_point_id" class="mt-2 block w-full rounded-xl border-field px-4 py-3 text-ink focus:border-brand focus:ring-brand">
                        <option value="">{{ __('Choose a place (optional)') }}</option>
                        @foreach ($referencePoints as $point)
                            <option value="{{ $point->id }}">{{ $point->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn bg-gold-dark px-6 text-base text-white hover:bg-gold-darker">{{ __('Search rooms') }}</button>
            </form>

            <div data-hero-reveal class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm text-brand-line">
                <span>✓ {{ __('No booking fees') }}</span>
                <span>✓ {{ __('Listings checked by our team') }}</span>
                <span>✓ {{ __('Clear monthly rent') }}</span>
            </div>
        </div>
    </section>

    @if ($schools->isNotEmpty())
        <section class="border-b border-line bg-paper" aria-labelledby="schools-heading">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <h2 id="schools-heading" class="text-xl font-bold text-brand">{{ __('Popular schools') }}</h2>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($schools as $school)
                        <li>
                            <a href="{{ route('listings.search', ['reference_point_id' => $school->id, 'sort' => 'distance']) }}" class="flex h-full items-center gap-4 rounded-2xl border border-line bg-white p-4 transition hover:border-brand hover:shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand"><x-icon name="school" class="h-6 w-6" /></span>
                                <span class="min-w-0">
                                    <span class="block font-semibold leading-snug text-brand">{{ $school->name }}</span>
                                    <span class="mt-0.5 block text-sm text-muted">{{ __('See the closest rooms') }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('Places to start') }}</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-brand">{{ __('Featured stays') }}</h2>
            </div>
            <a href="{{ route('listings.search') }}" class="link">{{ __('See all listings') }}</a>
        </div>

        @if ($featuredListings->isNotEmpty())
            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($featuredListings as $listing)
                    @include('listings.card', ['listing' => $listing])
                @endforeach
            </div>
        @else
            <x-empty-state class="mt-8" icon="star" heading="h3" :title="__('Featured stays are on their way.')" :text="__('Try searching all approved listings to find a room near you.')" :href="route('listings.search')" :action="__('Explore rooms')" />
        @endif
    </section>

    <section class="border-y border-line bg-paper">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[0.8fr_1.2fr] lg:px-8 lg:py-20">
            <div>
                <p class="eyebrow">{{ __('Simple from the start') }}</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-brand">{{ __('A closer search for a place to call home.') }}</h2>
                <p class="mt-4 leading-7 text-muted">{{ __('Find practical details up front so you can spend less time guessing and more time finding the right fit.') }}</p>
            </div>
            <ol class="grid gap-4 sm:grid-cols-3">
                @foreach ([
                    ['01', 'Choose your place', 'Pick a school or work area as your reference point.'],
                    ['02', 'Compare what matters', 'Filter by rent, room type, utilities, curfew, and availability.'],
                    ['03', 'Get in touch', 'View listing details and connect with a landlord.'],
                ] as [$number, $heading, $description])
                    <li class="rounded-2xl border border-line bg-cream p-5">
                        <span class="text-sm font-bold text-gold-dark">{{ $number }}</span>
                        <h3 class="mt-4 font-bold text-brand">{{ __($heading) }}</h3>
                        <p class="mt-2 text-sm leading-6 text-muted">{{ __($description) }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-6 rounded-2xl bg-sand p-7 sm:p-10 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <p class="eyebrow">{{ __('For landlords') }}</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-brand sm:text-3xl">{{ __('Have a room to share?') }}</h2>
                <p class="mt-3 leading-7 text-muted">{{ __('Create a listing, add room details and photos, then submit it for review before it goes live.') }}</p>
            </div>
            <a href="{{ route('register', ['role' => 'landlord']) }}" class="btn btn-main w-fit shrink-0">{{ __('List your place') }}</a>
        </div>
    </section>
</x-public-layout>
