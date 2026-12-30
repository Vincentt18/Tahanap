@props(['count'])
<a href="{{ route('notifications.index') }}" data-notification-bell aria-label="{{ $count > 0 ? trans_choice(':count new notification|:count new notifications', $count) : __('Notifications') }}" title="{{ __('Notifications') }}" class="relative grid h-11 w-11 shrink-0 place-items-center rounded-full text-[#123f42] hover:bg-[#eaf2ef] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
    <x-icon name="bell" class="h-6 w-6" />
    @if ($count > 0)
        <span aria-hidden="true" class="absolute right-0 top-0 grid h-5 min-w-5 place-items-center rounded-full bg-[#b8442f] px-1 text-xs font-bold leading-none text-white">{{ $count > 9 ? '9+' : $count }}</span>
    @endif
</a>
