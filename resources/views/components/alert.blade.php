@props([
    'type' => 'success',
    'message' => null,
    'dismissible' => true,
    'timeout' => 4500,
])

@php
    $kelas = match ($type) {
        'error', 'danger' => 'border-rose-200 bg-rose-50 text-rose-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'info' => 'border-sky-200 bg-sky-50 text-sky-800',
        default => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    };

    $ikon = match ($type) {
        'error', 'danger' => 'x-circle',
        'warning' => 'exclamation-triangle',
        'info' => 'information-circle',
        default => 'check-circle',
    };
@endphp

@if ($message)
    <div
        x-data="{ tampil: true }"
        x-show="tampil"
        x-init="@if ($dismissible && $timeout > 0) setTimeout(() => tampil = false, {{ $timeout }}) @endif"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-soft {$kelas}"]) }}
        role="status"
    >
        <x-icon :name="$ikon" class="mt-0.5 h-5 w-5 flex-shrink-0" />

        <div class="min-w-0 flex-1">{{ $message }}</div>

        @if ($dismissible)
            <button
                type="button"
                x-on:click="tampil = false"
                class="flex-shrink-0 rounded p-0.5 opacity-60 transition-opacity duration-150 hover:opacity-100"
                aria-label="Tutup notifikasi"
            >
                <x-icon name="x-mark" class="h-4 w-4" />
            </button>
        @endif
    </div>
@endif
