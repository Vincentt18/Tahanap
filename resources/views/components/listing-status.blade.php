@props(['status'])
<span {{ $attributes->merge(['class' => 'rounded-full px-3 py-1 text-xs font-semibold '.match ($status) { 'approved' => 'bg-good-soft text-good', 'rejected' => 'bg-danger-soft text-danger', default => 'bg-warn-soft text-warn' }]) }}>{{ __(ucfirst($status)) }}</span>
