@props([
    'name',
    'title' => null,
    'subtitle' => null,
    'size' => 'md',
])

@php
    $lebar = match ($size) {
        'sm' => 'max-w-sm',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
        default => 'max-w-lg',
    };
@endphp

{{--
    Modal Alpine.js. Dikontrol lewat event global supaya bisa dipicu dari
    mana saja tanpa mengoper state antar komponen:
        $dispatch('buka-modal', 'nama-modal')
        $dispatch('tutup-modal')
--}}
<div
    x-data="{ terbuka: false }"
    x-on:buka-modal.window="terbuka = ($event.detail === '{{ $name }}' || $event.detail?.nama === '{{ $name }}')"
    x-on:tutup-modal.window="terbuka = false"
    x-on:keydown.escape.window="terbuka = false"
    x-show="terbuka"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-{{ $name }}-title"
>
    {{-- Backdrop dengan blur halus --}}
    <div
        x-show="terbuka"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-on:click="terbuka = false"
        class="fixed inset-0 bg-navy/40 backdrop-blur-sm"
    ></div>

    <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
        <div
            x-show="terbuka"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative w-full {{ $lebar }} transform overflow-hidden rounded-xl bg-surface shadow-md"
        >
            @if ($title)
                <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                    <div class="min-w-0">
                        <h3 id="modal-{{ $name }}-title" class="text-base font-semibold text-navy">{{ $title }}</h3>
                        @if ($subtitle)
                            <p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }}</p>
                        @endif
                    </div>

                    <button
                        type="button"
                        x-on:click="terbuka = false"
                        class="rounded-lg p-1 text-slate-400 transition-colors duration-150 hover:bg-slate-100 hover:text-navy"
                        aria-label="Tutup"
                    >
                        <x-icon name="x-mark" class="h-5 w-5" />
                    </button>
                </div>
            @endif

            <div class="px-5 py-4">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/60 px-5 py-3.5">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
