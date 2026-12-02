@props(['href', 'icon', 'active' => false])
<a href="{{ $href }}" @if($active) aria-current="page" @endif @class([
    'flex items-center gap-2.5 px-3 py-2.5 rounded-lg text-[15px] font-medium',
    'bg-brand-soft text-ink' => $active,
    'text-muted hover:bg-chip' => !$active,
])>
    <x-icon :name="$icon" />
    <span>{{ $slot }}</span>
</a>
