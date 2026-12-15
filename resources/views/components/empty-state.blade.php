@props([
    'title' => 'Belum ada data',
    'message' => null,
    'icon' => 'inbox',
    'actionLabel' => null,
    'actionHref' => null,
    'tone' => 'neutral',
])

@php
    $warna = match ($tone) {
        'positive' => 'bg-emerald-50 text-emerald-600',
        'warning' => 'bg-amber-50 text-amber-600',
        default => 'bg-slate-100 text-slate-400',
    };
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    {{-- Ilustrasi SVG sederhana, tanpa aset eksternal. --}}
    <span class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl {{ $warna }}">
        <x-icon :name="$icon" class="h-8 w-8" />
    </span>

    <p class="text-sm font-semibold text-navy">{{ $title }}</p>

    @if ($message)
        <p class="mt-1 max-w-sm text-sm text-slate-500">{{ $message }}</p>
    @endif

    @if ($actionLabel && $actionHref)
        <x-btn :href="$actionHref" variant="primary" size="sm" class="mt-4">
            {{ $actionLabel }}
        </x-btn>
    @endif

    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
