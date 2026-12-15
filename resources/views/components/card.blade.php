@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

<div {{ $attributes->merge(['class' => 'bg-surface rounded-xl border border-slate-200 shadow-soft']) }}>
    @if ($title || isset($header) || isset($actions))
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div class="min-w-0">
                @if ($title)
                    <h3 class="text-base font-semibold text-navy">{{ $title }}</h3>
                @endif

                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }}</p>
                @endif

                @isset($header)
                    {{ $header }}
                @endisset
            </div>

            @isset($actions)
                <div class="flex flex-shrink-0 items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $padding ? 'p-5' : '' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-slate-200 bg-slate-50/60 px-5 py-3.5">
            {{ $footer }}
        </div>
    @endisset
</div>
