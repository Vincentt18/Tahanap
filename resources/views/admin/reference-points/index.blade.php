<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">Admin workspace</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">Reference points</h1>
            </div>
            <a href="{{ route('admin.reference-points.create') }}" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Add a place</a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div role="status" class="mb-6 rounded-2xl border border-[#bfd8cc] bg-[#edf7f0] px-4 py-3 text-sm text-[#24543e]">{{ session('status') }}</div>
        @endif

        <div class="overflow-x-auto rounded-3xl border border-[#e7e2d7] bg-white shadow-sm">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <caption class="sr-only">Schools and workplaces used for walking-time search</caption>
                <thead class="bg-[#f7f5ef] text-xs uppercase tracking-wide text-[#52676a]">
                    <tr>
                        <th scope="col" class="px-5 py-4">Place</th>
                        <th scope="col" class="px-5 py-4">Type</th>
                        <th scope="col" class="px-5 py-4">Coordinates</th>
                        <th scope="col" class="px-5 py-4">Status</th>
                        <th scope="col" class="px-5 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eeeae2]">
                    @forelse ($referencePoints as $referencePoint)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#123f42]">{{ $referencePoint->name }}</p>
                                <p class="mt-1 text-xs text-[#52676a]">{{ $referencePoint->slug }}</p>
                            </td>
                            <td class="px-5 py-4 text-[#40575a]">{{ ucfirst($referencePoint->type) }}</td>
                            <td class="px-5 py-4 text-[#40575a]">{{ $referencePoint->latitude }}, {{ $referencePoint->longitude }}</td>
                            <td class="px-5 py-4 text-[#40575a]">{{ $referencePoint->is_active ? 'Active' : 'Inactive' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-3">
                                    <a href="{{ route('admin.reference-points.edit', $referencePoint) }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">Edit</a>
                                    <form method="POST" action="{{ route('admin.reference-points.destroy', $referencePoint) }}" onsubmit="return confirm('Remove this reference point?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-[#8b3c2c] underline decoration-[#e2b9ae] underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-[#52676a]">No reference points have been added.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $referencePoints->links() }}</div>
    </div>
</x-app-layout>
