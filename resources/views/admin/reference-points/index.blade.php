<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Admin workspace') }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Reference points') }}</h1>
            </div>
            <a href="{{ route('admin.reference-points.create') }}" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Add a place') }}</a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <div class="overflow-x-auto rounded-3xl border border-[#e7e2d7] bg-white shadow-sm">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <caption class="sr-only">{{ __('Schools and workplaces used for walking-time search') }}</caption>
                <thead class="bg-[#f7f5ef] text-xs uppercase tracking-wide text-[#52676a]">
                    <tr>
                        <th scope="col" class="px-5 py-4">{{ __('Place') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Type') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Coordinates') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Status') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eeeae2]">
                    @forelse ($referencePoints as $referencePoint)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#123f42]">{{ $referencePoint->name }}</p>
                                <p class="mt-1 text-xs text-[#52676a]">{{ $referencePoint->slug }}</p>
                            </td>
                            <td class="px-5 py-4 text-[#40575a]">{{ __(ucfirst($referencePoint->type)) }}</td>
                            <td class="px-5 py-4 text-[#40575a]">{{ $referencePoint->latitude }}, {{ $referencePoint->longitude }}</td>
                            <td class="px-5 py-4 text-[#40575a]">{{ $referencePoint->is_active ? __('Active') : __('Inactive') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-3">
                                    <a href="{{ route('admin.reference-points.edit', $referencePoint) }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('admin.reference-points.destroy', $referencePoint) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Remove this reference point?')) }})">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-[#8b3c2c] underline decoration-[#e2b9ae] underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-[#52676a]">{{ __('No reference points have been added.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $referencePoints->links() }}</div>
    </div>
</x-app-layout>
