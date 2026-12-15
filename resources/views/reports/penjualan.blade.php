@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- ==================== HEADER: filter + aksi ==================== --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-filter-laporan />

        <div class="no-print flex flex-wrap items-center gap-2">
            @can('reports.export')
                <x-btn
                    :href="route('reports.sales.export', request()->query())"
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
            <h2 class="text-lg font-semibold text-navy">Laporan Penjualan</h2>
            <p class="mt-0.5 text-sm text-slate-500">
                Periode {{ $from ? tanggal_indo_panjang($from) : 'awal' }}
                &ndash; {{ $to ? tanggal_indo_panjang($to) : 'akhir' }}
            </p>
        </div>

        {{-- ==================== KARTU RINGKASAN ==================== --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card
                label="Total Order"
                :value="number_format($ringkasan['total_order'], 0, ',', '.')"
                icon="clipboard-document-list"
                tone="navy"
                hint="Tanpa order dibatalkan"
            />

            <x-stat-card
                label="Total Pendapatan"
                :value="rupiah($ringkasan['total_pendapatan'])"
                icon="banknotes"
                tone="emerald"
                hint="Nilai order pada periode ini"
            />

            <x-stat-card
                label="Rata-rata per Order"
                :value="rupiah($ringkasan['rata_rata'])"
                icon="chart-bar"
                tone="teal"
                hint="Pendapatan dibagi jumlah order"
            />

            <x-stat-card
                label="Total Diskon"
                :value="rupiah($ringkasan['total_diskon'])"
                icon="receipt-percent"
                tone="amber"
                hint="Potongan yang diberikan"
            />
        </div>

        {{-- ==================== GRAFIK HARIAN ==================== --}}
        <x-card title="Pendapatan Harian" subtitle="Total nilai order per hari pada periode terpilih.">
            @if ($harian->isEmpty())
                <x-empty-state
                    title="Belum ada penjualan"
                    message="Tidak ada order pada rentang tanggal ini."
                    icon="presentation-chart-line"
                />
            @else
                <div class="h-64">
                    <canvas id="grafikPenjualan" role="img" aria-label="Grafik garis pendapatan harian"></canvas>
                </div>
            @endif
        </x-card>

        {{-- ==================== TABEL HARIAN ==================== --}}
        <x-card title="Rincian per Hari" subtitle="Order, pendapatan, dan diskon setiap hari." :padding="false">
            @if ($harian->isEmpty())
                <x-empty-state
                    title="Belum ada data"
                    message="Tidak ada order pada rentang tanggal ini."
                    icon="calendar-days"
                />
            @else
                {{-- Tabel untuk layar >= sm --}}
                <div class="hidden overflow-x-auto sm:block">
                    <table class="w-full text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50/60">
                            <tr>
                                <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Order</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Pendapatan</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Diskon</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Rata-rata</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($harian as $baris)
                                <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-600">
                                        {{ tanggal_indo($baris->tanggal, withTime: false) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                        {{ number_format($baris->jumlah_order, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-navy">
                                        {{ rupiah($baris->pendapatan) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-amber-700">
                                        {{ rupiah($baris->diskon) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                        {{ rupiah($baris->rata_rata) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-slate-200 bg-slate-50/60">
                            <tr>
                                <td class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Total</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-navy">
                                    {{ number_format($ringkasan['total_order'], 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-navy">
                                    {{ rupiah($ringkasan['total_pendapatan']) }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-amber-700">
                                    {{ rupiah($ringkasan['total_diskon']) }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-slate-600">
                                    {{ rupiah($ringkasan['rata_rata']) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Kartu untuk layar sempit --}}
                <div class="divide-y divide-slate-100 sm:hidden">
                    @foreach ($harian as $baris)
                        <div class="px-4 py-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-sm font-medium text-navy">
                                    {{ tanggal_indo($baris->tanggal, withTime: false) }}
                                </span>
                                <span class="text-sm font-semibold tabular-nums text-navy">
                                    {{ rupiah($baris->pendapatan) }}
                                </span>
                            </div>

                            <div class="mt-1.5 flex items-center justify-between gap-3 text-xs text-slate-500">
                                <span>{{ number_format($baris->jumlah_order, 0, ',', '.') }} order</span>
                                <span>Diskon {{ rupiah($baris->diskon) }}</span>
                            </div>
                        </div>
                    @endforeach

                    <div class="bg-slate-50/60 px-4 py-3.5">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total</span>
                            <span class="text-sm font-semibold tabular-nums text-navy">
                                {{ rupiah($ringkasan['total_pendapatan']) }}
                            </span>
                        </div>
                    </div>
                </div>
            @endif
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
@if ($harian->isNotEmpty())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const warna = {
            navy: '#102A43',
            teal: '#168C8C',
            grid: '#E2E8F0',
            label: '#64748B',
        };

        const elemen = document.getElementById('grafikPenjualan');

        if (! elemen) {
            return;
        }

        const konteks = elemen.getContext('2d');
        const gradien = konteks.createLinearGradient(0, 0, 0, 260);
        gradien.addColorStop(0, 'rgba(22, 140, 140, 0.22)');
        gradien.addColorStop(1, 'rgba(22, 140, 140, 0)');

        new Chart(konteks, {
            type: 'line',
            data: {
                labels: @json($harian->map(fn ($baris) => tanggal_indo($baris->tanggal, withTime: false, withYear: false))),
                datasets: [{
                    label: 'Pendapatan',
                    data: @json($harian->map(fn ($baris) => $baris->pendapatan)),
                    borderColor: warna.teal,
                    backgroundColor: gradien,
                    borderWidth: 2,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#FFFFFF',
                    pointBorderColor: warna.teal,
                    pointBorderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: warna.navy,
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            label: (ctx) => 'Rp ' + ctx.parsed.y.toLocaleString('id-ID'),
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: warna.label, font: { size: 11 } },
                    },
                    y: {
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
                },
            },
        });
    });
</script>
@endif
@endpush
