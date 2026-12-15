@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- ==================== HEADER: filter + aksi ==================== --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-filter-laporan />

        <div class="no-print flex flex-wrap items-center gap-2">
            @can('reports.export')
                <x-btn
                    :href="route('reports.cashiers.export', request()->query())"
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
            <h2 class="text-lg font-semibold text-navy">Pendapatan per Kasir</h2>
            <p class="mt-0.5 text-sm text-slate-500">
                Periode {{ $from ? tanggal_indo_panjang($from) : 'awal' }}
                &ndash; {{ $to ? tanggal_indo_panjang($to) : 'akhir' }}
            </p>
        </div>

        {{-- ==================== KARTU RINGKASAN ==================== --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card
                label="Kasir Aktif"
                :value="number_format($kasir->count(), 0, ',', '.')"
                icon="users"
                tone="navy"
                hint="Membuat order atau menerima bayaran"
            />

            <x-stat-card
                label="Total Nilai Order"
                :value="rupiah($kasir->sum('total_order'))"
                icon="clipboard-document-list"
                tone="teal"
                hint="Order yang dibuat seluruh kasir"
            />

            <x-stat-card
                label="Total Pembayaran Diterima"
                :value="rupiah($kasir->sum('total_bayar'))"
                icon="banknotes"
                tone="emerald"
                hint="Termasuk pelunasan order lama"
            />
        </div>

        {{-- ==================== GRAFIK ==================== --}}
        <x-card title="Perbandingan Nilai Order" subtitle="Nilai order yang dibuat setiap kasir pada periode ini.">
            @if ($kasir->isEmpty())
                <x-empty-state
                    title="Belum ada aktivitas kasir"
                    message="Tidak ada order pada rentang tanggal ini."
                    icon="users"
                />
            @else
                <div class="h-64">
                    <canvas id="grafikKasir" role="img" aria-label="Grafik batang pendapatan per kasir"></canvas>
                </div>
            @endif
        </x-card>

        {{-- ==================== TABEL ==================== --}}
        <x-card title="Rincian per Kasir" subtitle="Order yang dibuat dan pembayaran yang diterima." :padding="false">
            @if ($kasir->isEmpty())
                <x-empty-state
                    title="Belum ada data"
                    message="Tidak ada order pada rentang tanggal ini."
                    icon="users"
                />
            @else
                {{-- Tabel untuk layar >= sm --}}
                <div class="hidden overflow-x-auto sm:block">
                    <table class="w-full text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50/60">
                            <tr>
                                <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Kasir</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Order Dibuat</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Nilai Order</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Transaksi Bayar</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Pembayaran Diterima</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($kasir as $baris)
                                <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                    <td class="px-5 py-3">
                                        <span class="font-medium text-navy">{{ $baris->nama }}</span>
                                        <span class="block text-xs text-slate-500">{{ $baris->role }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                        {{ number_format($baris->jumlah_order, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-navy">
                                        {{ rupiah($baris->total_order) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                        {{ number_format($baris->jumlah_transaksi, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-emerald-700">
                                        {{ rupiah($baris->total_bayar) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-slate-200 bg-slate-50/60">
                            <tr>
                                <td class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Total</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-navy">
                                    {{ number_format($kasir->sum('jumlah_order'), 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-navy">
                                    {{ rupiah($kasir->sum('total_order')) }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-navy">
                                    {{ number_format($kasir->sum('jumlah_transaksi'), 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-emerald-700">
                                    {{ rupiah($kasir->sum('total_bayar')) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Kartu untuk layar sempit --}}
                <div class="divide-y divide-slate-100 sm:hidden">
                    @foreach ($kasir as $baris)
                        <div class="px-4 py-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="text-sm font-medium text-navy">{{ $baris->nama }}</span>
                                    <span class="block text-xs text-slate-500">{{ $baris->role }}</span>
                                </div>
                                <span class="flex-shrink-0 text-sm font-semibold tabular-nums text-navy">
                                    {{ rupiah($baris->total_order) }}
                                </span>
                            </div>

                            <div class="mt-1.5 flex items-center justify-between gap-3 text-xs text-slate-500">
                                <span>{{ number_format($baris->jumlah_order, 0, ',', '.') }} order dibuat</span>
                                <span>{{ number_format($baris->jumlah_transaksi, 0, ',', '.') }} transaksi bayar</span>
                            </div>

                            <div class="mt-1 flex items-center justify-between gap-3 text-xs">
                                <span class="text-slate-500">Pembayaran diterima</span>
                                <span class="font-medium tabular-nums text-emerald-700">{{ rupiah($baris->total_bayar) }}</span>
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
@if ($kasir->isNotEmpty())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const warna = {
            navy: '#102A43',
            teal: '#168C8C',
            grid: '#E2E8F0',
            label: '#64748B',
        };

        const elemen = document.getElementById('grafikKasir');

        if (! elemen) {
            return;
        }

        new Chart(elemen.getContext('2d'), {
            type: 'bar',
            data: {
                labels: @json($kasir->pluck('nama')),
                datasets: [
                    {
                        label: 'Nilai Order',
                        data: @json($kasir->pluck('total_order')),
                        backgroundColor: warna.teal,
                        hoverBackgroundColor: '#127676',
                        borderRadius: 6,
                        barThickness: 22,
                    },
                    {
                        label: 'Pembayaran Diterima',
                        data: @json($kasir->pluck('total_bayar')),
                        backgroundColor: '#0EA5E9',
                        hoverBackgroundColor: '#0284C7',
                        borderRadius: 6,
                        barThickness: 22,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: warna.label,
                            font: { size: 11 },
                            boxWidth: 10,
                            boxHeight: 10,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 12,
                        },
                    },
                    tooltip: {
                        backgroundColor: warna.navy,
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (ctx) => ' ' + ctx.dataset.label + ': Rp ' + ctx.parsed.y.toLocaleString('id-ID'),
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
