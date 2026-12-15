@props([
    'presets' => [
        'hari_ini' => 'Hari Ini',
        '7_hari' => '7 Hari',
        'bulan_ini' => 'Bulan Ini',
        'bulan_lalu' => 'Bulan Lalu',
        '30_hari' => '30 Hari',
    ],
    'defaultPreset' => '30_hari',
])

@php
    $dari = request()->query('from');
    $sampai = request()->query('to');

    // Rentang kustom dianggap aktif kalau from/to terisi.
    $kustomAktif = filled($dari) || filled($sampai);

    // Tanpa from/to, preset default-lah yang dipakai controller.
    $presetTerpilih = (string) request()->query('preset', $defaultPreset);

    // Filter lain (selain tanggal) dipertahankan di query string.
    $filterLain = request()->except(['from', 'to', 'preset', 'page']);

    $tautanPreset = fn (string $kunci) => request()->url()
        .'?'.http_build_query(array_merge($filterLain, ['preset' => $kunci]));
@endphp

<div {{ $attributes->merge(['class' => 'no-print']) }}>
    {{-- Tombol preset --}}
    <div class="flex flex-wrap items-center gap-1.5">
        @foreach ($presets as $kunci => $label)
            @php $aktif = ! $kustomAktif && $presetTerpilih === $kunci; @endphp

            <a
                href="{{ $tautanPreset($kunci) }}"
                @class([
                    'inline-flex items-center rounded-lg px-3 py-1.5 text-xs font-medium transition-colors duration-150',
                    'bg-teal text-white shadow-sm' => $aktif,
                    'border border-slate-300 text-slate-600 hover:border-teal hover:bg-teal-50 hover:text-teal' => ! $aktif,
                ])
                @if ($aktif) aria-current="page" @endif
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Rentang kustom --}}
    <form method="GET" action="{{ url()->current() }}" class="mt-2.5 flex flex-wrap items-end gap-2">
        @foreach ($filterLain as $kunci => $nilai)
            @if (is_scalar($nilai))
                <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">
            @endif
        @endforeach

        <x-input
            name="from"
            type="date"
            label="Dari"
            :value="$dari"
            class="w-[9.5rem]"
        />

        <x-input
            name="to"
            type="date"
            label="Sampai"
            :value="$sampai"
            class="w-[9.5rem]"
        />

        <x-btn type="submit" variant="secondary" size="sm" icon="funnel">Terapkan</x-btn>
    </form>
</div>
