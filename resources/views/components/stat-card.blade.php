@props([
    'label',
    'value',
    'icon' => 'chart-bar',
    'change' => null,
    'tone' => 'navy',
    'hint' => null,
])

@php
    $warnaIkon = match ($tone) {
        'teal' => 'bg-teal-50 text-teal',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'rose' => 'bg-rose-50 text-rose-600',
        'sky' => 'bg-sky-50 text-sky-600',
        default => 'bg-navy/5 text-navy',
    };
@endphp

<div class="bg-surface rounded-xl border border-slate-200 shadow-soft p-5">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-navy truncate">{{ $value }}</p>
        </div>

        <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-lg {{ $warnaIkon }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
    </div>

    <div class="mt-3 flex items-center gap-2">
        @if ($change !== null)
            <x-badge :color="$change >= 0 ? 'emerald' : 'rose'" :icon="$change >= 0 ? 'arrow-up' : 'arrow-down'">
                {{ $change >= 0 ? '+' : '' }}{{ number_format($change, 1, ',', '.') }}%
            </x-badge>
            <span class="text-xs text-slate-500">vs kemarin</span>
        @endif

        @if ($hint)
            <span class="text-xs text-slate-500">{{ $hint }}</span>
        @endif
    </div>
</div>
