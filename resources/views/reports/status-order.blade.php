@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- ==================== HEADER: filter + aksi ==================== --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-filter-laporan />

        <div class="no-print flex flex-wrap items-center gap-2">
            @can('reports.export')
                <x-btn
                    :href="route('reports.status.export', request()->query())"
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
            <h2 class="text-lg font-semibold text-navy">Status Order</h2>
            <p class="mt-0.5 text-sm text-slate-500">
                Periode {{ $from ? tanggal_indo_panjang($from) : 'awal' }}
                &ndash; {{ $to ? tanggal_indo_panjang($to) : 'akhir' }}
            </p>
        </div>

        {{-- ==================== KARTU RINGKASAN ==================== --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card
                label="Total Order"
                :value="number_format($perStatus->sum('jumlah'), 0, ',', '.')"
                icon="clipboard-document-list"
                tone="navy"
                hint="Seluruh status termasuk dibatalkan"
            />

            <x-stat-card
                label="Order Terlambat"
                :value="number_format($overdue, 0, ',', '.')"
                icon="clock"
                :tone="$overdue > 0 ? 'rose' : 'emerald'"
                :hint="$overdue > 0 ? 'Melewati estimasi selesai' : 'Semua order on-track'"
            />

            <x-stat-card
                label="Belum Lunas"
                :value="number_format($belumLunas, 0, ',', '.')"
                icon="banknotes"
                :tone="$belumLunas > 0 ? 'amber' : 'emerald'"
                hint="Belum bayar atau bayar sebagian"
            />

            <x-stat-card
                label="Total Piutang"
                :value="rupiah($totalPiutang)"
                icon="scale"
                :tone="$totalPiutang > 0 ? 'amber' : 'emerald'"
                hint="Sisa tagihan yang belum dibayar"
            />
        </div>

        {{-- ==================== GRAFIK DONUT ==================== --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <x-card title="Sebaran Status" subtitle="Proporsi order per status pada periode ini.">
                @if ($perStatus->isEmpty())
                    <x-empty-state
                        title="Belum ada order"
                        message="Tidak ada order pada rentang tanggal ini."
                        icon="chart-pie"
                    />
                @else
                    <div class="h-64">
                        <canvas id="grafikStatusOrder" role="img" aria-label="Grafik donat sebaran status order"></canvas>
                    </div>
                @endif
            </x-card>

            {{-- Rincian per status --}}
            <div class="lg:col-span-2">
                <x-card title="Rincian per Status" subtitle="Jumlah dan nilai order pada setiap tahap." :padding="false">
                    @if ($perStatus->isEmpty())
                        <x-empty-state
                            title="Belum ada data"
                            message="Tidak ada order pada rentang tanggal ini."
                            icon="list-bullet"
                        />
                    @else
                        {{-- Tabel untuk layar >= sm --}}
                        <div class="hidden overflow-x-auto sm:block">
                            <table class="w-full text-sm">
                                <thead class="border-b border-slate-200 bg-slate-50/60">
                                    <tr>
                                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Jumlah</th>
                                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Nilai Order</th>
                                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Porsi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @php $totalOrder = $perStatus->sum('jumlah'); @endphp

                                    @foreach ($perStatus as $baris)
                                        @php
                                            $porsi = $totalOrder > 0
                                                ? round(($baris->jumlah / $totalOrder) * 100, 1)
                                                : 0;
                                        @endphp

                                        <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                            <td class="px-5 py-3">
                                                <x-badge :color="$baris->status->color()">{{ $baris->status->label() }}</x-badge>
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-navy">
                                                {{ number_format($baris->jumlah, 0, ',', '.') }}
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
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
                                            {{ number_format($totalOrder, 0, ',', '.') }}
                                        </td>
                                        <td class="px-5 py-3 text-right font-semibold tabular-nums text-navy">
                                            {{ rupiah($perStatus->sum('total')) }}
                                        </td>
                                        <td class="px-5 py-3 text-right font-semibold tabular-nums text-slate-600">100%</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        {{-- Kartu untuk layar sempit --}}
                        <div class="divide-y divide-slate-100 sm:hidden">
                            @foreach ($perStatus as $baris)
                                <div class="flex items-center justify-between gap-3 px-4 py-3.5">
                                    <div class="min-w-0">
                                        <x-badge :color="$baris->status->color()">{{ $baris->status->label() }}</x-badge>
                                        <span class="mt-1 block text-xs text-slate-500">{{ rupiah($baris->total) }}</span>
                                    </div>
                                    <span class="flex-shrink-0 text-sm font-semibold tabular-nums text-navy">
                                        {{ number_format($baris->jumlah, 0, ',', '.') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>

        {{-- ==================== PERLU PERHATIAN ==================== --}}
        <x-card title="Perlu Perhatian" subtitle="Ringkasan order terlambat dan piutang pada periode ini.">
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <dt class="text-xs font-medium text-slate-500">Order Terlambat</dt>
                    <dd @class(['mt-1 text-2xl font-semibold tabular-nums', 'text-rose-600' => $overdue > 0, 'text-emerald-600' => $overdue === 0])>
                        {{ number_format($overdue, 0, ',', '.') }}
                    </dd>
                    <p class="mt-1 text-xs text-slate-500">Melewati estimasi selesai dan belum diambil.</p>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <dt class="text-xs font-medium text-slate-500">Order Belum Lunas</dt>
                    <dd @class(['mt-1 text-2xl font-semibold tabular-nums', 'text-amber-600' => $belumLunas > 0, 'text-emerald-600' => $belumLunas === 0])>
                        {{ number_format($belumLunas, 0, ',', '.') }}
                    </dd>
                    <p class="mt-1 text-xs text-slate-500">Belum bayar atau baru bayar sebagian.</p>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <dt class="text-xs font-medium text-slate-500">Total Piutang</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums text-navy">
                        {{ rupiah($totalPiutang) }}
                    </dd>
                    <p class="mt-1 text-xs text-slate-500">Sisa tagihan dari order yang belum lunas.</p>
                </div>
            </dl>
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
@if (count($grafikStatus['data']) > 0)
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const warna = {
            navy: '#102A43',
            label: '#64748B',
        };

        const elemen = document.getElementById('grafikStatusOrder');

        if (! elemen) {
            return;
        }

        new Chart(elemen.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: @json($grafikStatus['labels']),
                datasets: [{
                    data: @json($grafikStatus['data']),
                    backgroundColor: @json($grafikStatus['colors']),
                    borderColor: '#FFFFFF',
                    borderWidth: 2,
                    hoverOffset: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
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
                            label: (ctx) => ' ' + ctx.parsed + ' order',
                        },
                    },
                },
            },
        });
    });
</script>
@endif
@endpush
