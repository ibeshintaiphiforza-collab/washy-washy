@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- ==================== HEADER: filter + aksi ==================== --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-filter-laporan />

        <div class="no-print flex flex-wrap items-center gap-2">
            @can('reports.export')
                <x-btn
                    :href="route('reports.services.export', request()->query())"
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
            <h2 class="text-lg font-semibold text-navy">Layanan Terlaris</h2>
            <p class="mt-0.5 text-sm text-slate-500">
                Periode {{ $from ? tanggal_indo_panjang($from) : 'awal' }}
                &ndash; {{ $to ? tanggal_indo_panjang($to) : 'akhir' }}
            </p>
        </div>

        {{-- ==================== KARTU RINGKASAN ==================== --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card
                label="Jenis Layanan Terjual"
                :value="number_format($layanan->count(), 0, ',', '.')"
                icon="tag"
                tone="navy"
                hint="Layanan berbeda pada periode ini"
            />

            <x-stat-card
                label="Total Qty Terjual"
                :value="format_qty($layanan->sum('total_qty'))"
                icon="rectangle-stack"
                tone="sky"
                hint="Akumulasi seluruh satuan"
            />

            <x-stat-card
                label="Total Pendapatan"
                :value="rupiah($totalPendapatan)"
                icon="banknotes"
                tone="emerald"
                hint="Nilai seluruh item layanan"
            />
        </div>

        {{-- ==================== GRAFIK HORIZONTAL ==================== --}}
        <x-card title="Sepuluh Layanan dengan Pendapatan Tertinggi" subtitle="Batang horizontal memudahkan membandingkan layanan bernama panjang.">
            @if ($layanan->isEmpty())
                <x-empty-state
                    title="Belum ada penjualan layanan"
                    message="Tidak ada item layanan pada rentang tanggal ini."
                    icon="trophy"
                />
            @else
                <div class="h-96">
                    <canvas id="grafikLayanan" role="img" aria-label="Grafik batang horizontal layanan terlaris"></canvas>
                </div>
            @endif
        </x-card>

        {{-- ==================== TABEL RANKING ==================== --}}
        <x-card title="Ranking Layanan" subtitle="Diurutkan berdasarkan pendapatan tertinggi." :padding="false">
            @if ($layanan->isEmpty())
                <x-empty-state
                    title="Belum ada data"
                    message="Tidak ada item layanan pada rentang tanggal ini."
                    icon="tag"
                />
            @else
                {{-- Tabel untuk layar >= sm --}}
                <div class="hidden overflow-x-auto sm:block">
                    <table class="w-full text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50/60">
                            <tr>
                                <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">#</th>
                                <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Layanan</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Qty</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Order</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Pendapatan</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Kontribusi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($layanan as $urutan => $baris)
                                @php
                                    $kontribusi = $totalPendapatan > 0
                                        ? round(($baris->total_pendapatan / $totalPendapatan) * 100, 1)
                                        : 0;
                                @endphp

                                <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-3 tabular-nums text-slate-400">{{ $urutan + 1 }}</td>
                                    <td class="px-5 py-3">
                                        <span class="font-medium text-navy">{{ $baris->nama }}</span>
                                        @if ($baris->satuan)
                                            <span class="text-xs text-slate-500">/ {{ $baris->satuan }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                        {{ format_qty($baris->total_qty) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                        {{ number_format($baris->jumlah_order, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-navy">
                                        {{ rupiah($baris->total_pendapatan) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <span class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-100">
                                                <span class="block h-full rounded-full bg-teal" style="width: {{ min(100, $kontribusi) }}%"></span>
                                            </span>
                                            <span class="w-12 text-right tabular-nums text-slate-600">
                                                {{ number_format($kontribusi, 1, ',', '.') }}%
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Kartu untuk layar sempit --}}
                <div class="divide-y divide-slate-100 sm:hidden">
                    @foreach ($layanan as $urutan => $baris)
                        @php
                            $kontribusi = $totalPendapatan > 0
                                ? round(($baris->total_pendapatan / $totalPendapatan) * 100, 1)
                                : 0;
                        @endphp

                        <div class="px-4 py-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="text-xs text-slate-400 tabular-nums">{{ $urutan + 1 }}.</span>
                                    <span class="text-sm font-medium text-navy">{{ $baris->nama }}</span>
                                    @if ($baris->satuan)
                                        <span class="text-xs text-slate-500">/ {{ $baris->satuan }}</span>
                                    @endif
                                </div>
                                <span class="flex-shrink-0 text-sm font-semibold tabular-nums text-navy">
                                    {{ rupiah($baris->total_pendapatan) }}
                                </span>
                            </div>

                            <div class="mt-1.5 flex items-center justify-between gap-3 text-xs text-slate-500">
                                <span>{{ format_qty($baris->total_qty) }} {{ $baris->satuan }} &middot; {{ number_format($baris->jumlah_order, 0, ',', '.') }} order</span>
                                <span class="tabular-nums">{{ number_format($kontribusi, 1, ',', '.') }}%</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
@if ($layanan->isNotEmpty())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const warna = {
            navy: '#102A43',
            teal: '#168C8C',
            grid: '#E2E8F0',
            label: '#64748B',
        };

        const elemen = document.getElementById('grafikLayanan');

        if (! elemen) {
            return;
        }

        new Chart(elemen.getContext('2d'), {
            type: 'bar',
            data: {
                labels: @json($layanan->take(10)->pluck('nama')),
                datasets: [{
                    label: 'Pendapatan',
                    data: @json($layanan->take(10)->pluck('total_pendapatan')),
                    backgroundColor: warna.teal,
                    hoverBackgroundColor: '#127676',
                    borderRadius: 6,
                    barThickness: 18,
                }],
            },
            options: {
                // Batang horizontal: nama layanan terbaca tanpa diputar.
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: warna.navy,
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            label: (ctx) => 'Rp ' + ctx.parsed.x.toLocaleString('id-ID'),
                        },
                    },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: warna.grid },
                        border: { display: false },
                        ticks: {
                            color: warna.label,
                            font: { size: 11 },
                            callback: (nilai) => {
                                if (nilai >= 1000000) return 'Rp ' + (nilai / 1000000) + 'jt';
                                if (nilai >= 1000) return 'Rp ' + (nilai / 1000) + 'rb';
                                return 'Rp ' + nilai;
                            },
                        },
                    },
                    y: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: warna.label, font: { size: 11 } },
                    },
                },
            },
        });
    });
</script>
@endif
@endpush
