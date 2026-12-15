@props([
    'color' => 'slate',
    'icon' => null,
    'dot' => false,
])

@php
    $kelas = (new \App\View\Components\Badge(color: $color, icon: $icon, dot: $dot))->classes();
    $titik = (new \App\View\Components\Badge(color: $color, icon: $icon, dot: $dot))->dotColor();
@endphp

<span {{ $attributes->merge(['class' => $kelas]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $titik }}"></span>
    @endif

    @if ($icon)
        <x-icon :name="$icon" class="h-3.5 w-3.5" />
    @endif

    {{ $slot }}
</span>
