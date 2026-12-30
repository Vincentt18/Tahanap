<x-public-layout :title="__('Find a room near campus or work')">
    <section class="relative overflow-hidden bg-[#123f42]">
        <div class="absolute -right-20 -top-32 h-96 w-96 rounded-full bg-[#1f5a58] opacity-70" aria-hidden="true"></div>
        <div class="absolute -bottom-48 left-1/4 h-96 w-96 rounded-full bg-[#0d3032] opacity-60" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8 lg:py-28">
            <div class="max-w-3xl">
                <p data-hero-reveal class="text-sm font-semibold uppercase tracking-[0.18em] text-[#f0c37f]">{{ __('A good place, closer to your day') }}</p>
                <h1 data-hero-reveal class="mt-4 text-4xl font-bold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">{{ __('Find a room that feels right, near where life happens.') }}</h1>
                <p data-hero-reveal class="mt-5 max-w-2xl text-lg leading-8 text-[#d5e5e0]">{{ __('Browse welcoming boarding houses near your school or workplace. Compare rent, house rules, and approximate walking time.') }}</p>
            </div>

            <form data-hero-reveal method="GET" action="{{ route('listings.search') }}" class="mt-9 grid gap-3 rounded-3xl bg-white p-4 shadow-[0_24px_70px_rgba(4,27,29,0.28)] sm:grid-cols-[1.3fr_1fr_auto] sm:items-end sm:p-5">
                <div>
                    <label for="q" class="block text-xs font-semibold uppercase tracking-wide text-[#52676a]">{{ auth()->user()?->hasVerifiedEmail() ? __('Street, neighborhood, or name') : __('Neighborhood or listing') }}</label>
                    <input id="q" name="q" type="search" maxlength="100" placeholder="{{ __('Try Katipunan or Diliman') }}" class="mt-2 block w-full rounded-xl border-[#d6d2c8] px-4 py-3 text-[#17383a] placeholder:text-[#899695] focus:border-[#123f42] focus:ring-[#123f42]">
                </div>
                <div>
                    <label for="reference_point_id" class="block text-xs font-semibold uppercase tracking-wide text-[#52676a]">{{ __('Near a school or work') }}</label>
                    <select id="reference_point_id" name="reference_point_id" class="mt-2 block w-full rounded-xl border-[#d6d2c8] px-4 py-3 text-[#17383a] focus:border-[#123f42] focus:ring-[#123f42]">
                        <option value="">{{ __('Choose a place (optional)') }}</option>
                        @foreach ($referencePoints as $point)
                            <option value="{{ $point->id }}">{{ $point->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-xl bg-[#c57d2a] px-6 py-3 font-semibold text-white transition hover:bg-[#a9631c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#123f42] focus-visible:ring-offset-2">{{ __('Search rooms') }}</button>
            </form>

            <div data-hero-reveal class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm text-[#d5e5e0]">
                <span>✓ {{ __('No booking fees') }}</span>
                <span>✓ {{ __('Landlord-reviewed listings') }}</span>
                <span>✓ {{ __('Clear monthly rent') }}</span>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ __('Places to start') }}</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">{{ __('Featured stays') }}</h2>
            </div>
            <a href="{{ route('listings.search') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('See all listings') }}</a>
        </div>

        @if ($featuredListings->isNotEmpty())
            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($featuredListings as $listing)
                    @include('listings.card', ['listing' => $listing])
                @endforeach
            </div>
        @else
            <div class="mt-8 rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-12 text-center">
                <h3 class="text-lg font-semibold text-[#123f42]">{{ __('Featured stays are on their way.') }}</h3>
                <p class="mt-2 text-sm text-[#52676a]">{{ __('Try searching all approved listings to find a room near you.') }}</p>
                <a href="{{ route('listings.search') }}" class="mt-5 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Explore rooms') }}</a>
            </div>
        @endif
    </section>

    <section class="border-y border-[#e7e2d7] bg-[#fffefa]">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[0.8fr_1.2fr] lg:px-8 lg:py-20">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ __('Simple from the start') }}</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">{{ __('A closer search for a place to call home.') }}</h2>
                <p class="mt-4 leading-7 text-[#52676a]">{{ __('Find practical details up front so you can spend less time guessing and more time finding the right fit.') }}</p>
            </div>
            <ol class="grid gap-4 sm:grid-cols-3">
                @foreach ([
                    ['01', 'Choose your place', 'Pick a school or work area as your reference point.'],
                    ['02', 'Compare what matters', 'Filter by rent, room type, utilities, curfew, and availability.'],
                    ['03', 'Get in touch', 'View listing details and connect with a landlord.'],
                ] as [$number, $heading, $description])
                    <li class="rounded-2xl border border-[#e7e2d7] bg-[#f7f5ef] p-5">
                        <span class="text-sm font-bold text-[#c57d2a]">{{ $number }}</span>
                        <h3 class="mt-4 font-bold text-[#123f42]">{{ __($heading) }}</h3>
                        <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __($description) }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-6 rounded-3xl bg-[#f2e8d7] p-7 sm:p-10 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#8b5319]">{{ __('For landlords') }}</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-[#123f42] sm:text-3xl">{{ __('Have a room to share?') }}</h2>
                <p class="mt-3 leading-7 text-[#52676a]">{{ __('Create a listing, add room details and photos, then submit it for review before it goes live.') }}</p>
            </div>
            <a href="{{ route('register', ['role' => 'landlord']) }}" class="inline-flex w-fit shrink-0 rounded-xl bg-[#123f42] px-5 py-3 font-semibold text-white transition hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2">{{ __('List your place') }}</a>
        </div>
    </section>
</x-public-layout>
