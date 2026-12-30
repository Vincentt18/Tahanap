<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('Admin workspace') }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Reference points') }}</h1>
            </div>
            <a href="{{ route('admin.reference-points.create') }}" class="btn btn-main">{{ __('Add a place') }}</a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <div class="overflow-x-auto rounded-2xl border border-line bg-white shadow-sm">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <caption class="sr-only">{{ __('Schools and workplaces used for walking-time search') }}</caption>
                <thead class="bg-cream text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="px-5 py-4">{{ __('Place') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Type') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Coordinates') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Status') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($referencePoints as $referencePoint)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-brand">{{ $referencePoint->name }}</p>
                                <p class="mt-1 text-xs text-muted">{{ $referencePoint->slug }}</p>
                            </td>
                            <td class="px-5 py-4 text-body">{{ __(ucfirst($referencePoint->type)) }}</td>
                            <td class="px-5 py-4 text-body">{{ $referencePoint->latitude }}, {{ $referencePoint->longitude }}</td>
                            <td class="px-5 py-4 text-body">{{ $referencePoint->is_active ? __('Active') : __('Inactive') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-3">
                                    <a href="{{ route('admin.reference-points.edit', $referencePoint) }}" class="link">{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('admin.reference-points.destroy', $referencePoint) }}" data-confirm="{{ __('Remove this reference point?') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-danger underline decoration-danger-line underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ __('Delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-5"><x-empty-state compact icon="pin" heading="p" :title="__('No reference points have been added.')" :href="route('admin.reference-points.create')" :action="__('Add a place')" /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $referencePoints->links() }}</div>
    </div>
</x-app-layout>
