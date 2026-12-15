@extends('layouts.app')

@section('content')
@php
    // Laba positif ditampilkan hijau, rugi merah — supaya sekali lihat langsung jelas.
    $untung = $labaRugi['laba'] >= 0;
@endphp

<div class="space-y-6">

    {{-- ==================== HEADER: filter + aksi ==================== --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-filter-laporan />

        <div class="no-print flex flex-wrap items-center gap-2">
            @can('reports.export')
                <x-btn
                    :href="route('reports.profit.export', request()->query())"
                    variant="secondary"
                    size="sm"
                    icon="arrow-down-tray"
                >
                    Export CSV
                </x-btn>
            @endcan

            <x-btn type="button" variant="secondary" size="sm" icon="printer" onclick="window.print()">
                Cetak
            </x-btn>
        </div>
    </div>

    <div class="print-area space-y-6">

        {{-- Judul cetak --}}
        <div>
            <h2 class="text-lg font-semibold text-navy">Laporan Laba Rugi</h2>
            <p class="mt-0.5 text-sm text-slate-500">
                Periode {{ $from ? tanggal_indo_panjang($from) : 'awal' }}
                &ndash; {{ $to ? tanggal_indo_panjang($to) : 'akhir' }}
            </p>
        </div>

        {{-- ==================== KARTU UTAMA ==================== --}}
        <div
            @class([
                'rounded-xl border p-5 shadow-soft',
                'border-emerald-200 bg-emerald-50' => $untung,
                'border-rose-200 bg-rose-50' => ! $untung,
            ])
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span
                        @class([
                            'flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-xl',
                            'bg-emerald-100 text-emerald-700' => $untung,
                            'bg-rose-100 text-rose-700' => ! $untung,
                        ])
                    >
                        <x-icon :name="$untung ? 'arrow-up' : 'arrow-down'" class="h-6 w-6" />
                    </span>

                    <div>
                        <p
                            @class([
                                'text-xs font-semibold uppercase tracking-wide',
                                'text-emerald-700' => $untung,
                                'text-rose-700' => ! $untung,
                            ])
                        >
                            {{ $untung ? 'Laba Bersih' : 'Rugi Bersih' }}
                        </p>
                        <p
                            @class([
                                'mt-0.5 text-3xl font-semibold tabular-nums',
                                'text-emerald-700' => $untung,
                                'text-rose-700' => ! $untung,
                            ])
                        >
                            {{ rupiah(abs($labaRugi['laba'])) }}
                        </p>
                    </div>
                </div>

                <div class="text-right">
                    <p
                        @class([
                            'text-xs font-semibold uppercase tracking-wide',
                            'text-emerald-700' => $untung,
                            'text-rose-700' => ! $untung,
                        ])
                    >
                        Margin
                    </p>
                    <p
                        @class([
                            'mt-0.5 text-2xl font-semibold tabular-nums',
                            'text-emerald-700' => $untung,
                            'text-rose-700' => ! $untung,
                        ])
                    >
                        {{ number_format($labaRugi['margin'], 2, ',', '.') }}%
                    </p>
                </div>
            </div>
        </div>

        {{-- ==================== RINCIAN ==================== --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card
                label="Pendapatan"
                :value="rupiah($labaRugi['pendapatan'])"
                icon="banknotes"
                tone="teal"
                hint="Nilai order tanpa yang dibatalkan"
            />

            <x-stat-card
                label="Pengeluaran"
                :value="rupiah($labaRugi['pengeluaran'])"
                icon="banknotes-2"
                tone="amber"
                hint="Biaya operasional periode ini"
            />

            <x-stat-card
                :label="$untung ? 'Laba Bersih' : 'Rugi Bersih'"
                :value="rupiah(abs($labaRugi['laba']))"
                icon="scale"
                :tone="$untung ? 'emerald' : 'rose'"
                :hint="$untung ? 'Pendapatan melebihi pengeluaran' : 'Pengeluaran melebihi pendapatan'"
            />
        </div>

        {{-- ==================== TABEL PERHITUNGAN ==================== --}}
        <x-card title="Perhitungan Laba Rugi" subtitle="Ringkasan pendapatan dikurangi pengeluaran.">
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt class="text-slate-600">Total Pendapatan</dt>
                    <dd class="font-medium tabular-nums text-navy">{{ rupiah($labaRugi['pendapatan']) }}</dd>
                </div>

                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt class="text-slate-600">Total Pengeluaran</dt>
                    <dd class="font-medium tabular-nums text-amber-700">({{ rupiah($labaRugi['pengeluaran']) }})</dd>
                </div>

                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt
                        @class([
                            'font-semibold',
                            'text-emerald-700' => $untung,
                            'text-rose-700' => ! $untung,
                        ])
                    >
                        {{ $untung ? 'Laba Bersih' : 'Rugi Bersih' }}
                    </dt>
                    <dd
                        @class([
                            'font-semibold tabular-nums',
                            'text-emerald-700' => $untung,
                            'text-rose-700' => ! $untung,
                        ])
                    >
                        {{ rupiah($labaRugi['laba']) }}
                    </dd>
                </div>

                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt class="text-slate-600">Margin</dt>
                    <dd class="font-medium tabular-nums text-slate-600">
                        {{ number_format($labaRugi['margin'], 2, ',', '.') }}%
                    </dd>
                </div>
            </dl>
        </x-card>

        {{-- ==================== PENGELUARAN PER KATEGORI ==================== --}}
        <x-card title="Pengeluaran per Kategori" subtitle="Rincian biaya operasional pada periode ini." :padding="false">
            @if ($pengeluaran->isEmpty())
                <x-empty-state
                    title="Belum ada pengeluaran"
                    message="Tidak ada pengeluaran tercatat pada rentang tanggal ini."
                    icon="banknotes"
                />
            @else
                {{-- Tabel untuk layar >= sm --}}
                <div class="hidden overflow-x-auto sm:block">
                    <table class="w-full text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50/60">
                            <tr>
                                <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Transaksi</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Total</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Porsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($pengeluaran as $baris)
                                @php
                                    $porsi = $labaRugi['pengeluaran'] > 0
                                        ? round(($baris->total / $labaRugi['pengeluaran']) * 100, 1)
                                        : 0;
                                @endphp

                                <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                    <td class="px-5 py-3 font-medium text-navy">{{ $baris->category }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                        {{ number_format($baris->jumlah, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-navy">
                                        {{ rupiah($baris->total) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                        {{ number_format($porsi, 1, ',', '.') }}%
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-slate-200 bg-slate-50/60">
                            <tr>
                                <td class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Total</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-navy">
                                    {{ number_format($pengeluaran->sum('jumlah'), 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-navy">
                                    {{ rupiah($labaRugi['pengeluaran']) }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-slate-600">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Kartu untuk layar sempit --}}
                <div class="divide-y divide-slate-100 sm:hidden">
                    @foreach ($pengeluaran as $baris)
                        <div class="flex items-center justify-between gap-3 px-4 py-3.5">
                            <div class="min-w-0">
                                <span class="text-sm font-medium text-navy">{{ $baris->category }}</span>
                                <span class="block text-xs text-slate-500">
                                    {{ number_format($baris->jumlah, 0, ',', '.') }} transaksi
                                </span>
                            </div>
                            <span class="flex-shrink-0 text-sm font-semibold tabular-nums text-navy">
                                {{ rupiah($baris->total) }}
                            </span>
                        </div>
                    @endforeach

                    <div class="flex items-center justify-between gap-3 bg-slate-50/60 px-4 py-3.5">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total</span>
                        <span class="text-sm font-semibold tabular-nums text-navy">
                            {{ rupiah($labaRugi['pengeluaran']) }}
                        </span>
                    </div>
                </div>
            @endif
        </x-card>
    </div>
</div>
@endsection
