@props([
    'name',
    'options' => [],
    'label' => null,
    'hint' => null,
    'value' => null,
    'required' => false,
    'placeholder' => null,
    'withEmpty' => false,
    'emptyLabel' => 'Semua',
])

@php
    $adaError = $errors->has($name);
    $nilai = old($name, $value);

    $kelasSelect = 'block w-full rounded-lg border text-sm text-navy shadow-sm transition-colors duration-150 '
        .'focus:ring-2 focus:ring-offset-0 '
        .($adaError
            ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 '
            : 'border-slate-300 focus:border-teal focus:ring-teal/20 ');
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

    <select
        name="{{ $name }}"
        id="{{ $name }}"
        @if ($required) required @endif
        {{ $attributes->except('class')->merge(['class' => $kelasSelect]) }}
    >
        @if ($withEmpty)
            <option value="">{{ $emptyLabel }}</option>
        @elseif ($placeholder)
            <option value="" disabled {{ $nilai === null || $nilai === '' ? 'selected' : '' }}>{{ $placeholder }}</option>
        @endif

        @foreach ($options as $kunci => $teks)
            <option value="{{ $kunci }}" @selected((string) $nilai === (string) $kunci)>{{ $teks }}</option>
        @endforeach
    </select>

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
