@props([
    'name',
    'label' => null,
    'hint' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'placeholder' => null,
    'icon' => null,
    'readonly' => false,
])

@php
    $adaError = $errors->has($name);
    $nilai = old($name, $value);

    $kelasInput = 'block w-full rounded-lg border text-sm text-navy placeholder:text-slate-400 shadow-sm transition-colors duration-150 '
        .'focus:ring-2 focus:ring-offset-0 disabled:bg-slate-50 disabled:text-slate-500 read-only:bg-slate-50 '
        .($adaError
            ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 '
            : 'border-slate-300 focus:border-teal focus:ring-teal/20 ')
        .($icon ? 'pl-10 ' : '');
@endphp

<div {{ $attributes->only('class')->merge(['class' => '']) }}>
    @if ($label)
        <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-navy">
            {{ $label }}
            @if ($required)
                <span class="text-rose-500">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        @if ($icon)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                <x-icon :name="$icon" class="h-4 w-4" />
            </span>
        @endif

        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $name }}"
            value="{{ $nilai }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($required) required @endif
            @if ($readonly) readonly @endif
            {{ $attributes->except('class')->merge(['class' => $kelasInput]) }}
        >
    </div>

    @if ($hint && ! $adaError)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @if ($adaError)
        <p class="mt-1.5 flex items-start gap-1 text-xs text-rose-600">
            <x-icon name="exclamation-circle" class="mt-px h-3.5 w-3.5 flex-shrink-0" />
            <span>{{ $errors->first($name) }}</span>
        </p>
    @endif
</div>
