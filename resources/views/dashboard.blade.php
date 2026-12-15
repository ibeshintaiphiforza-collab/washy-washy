@extends('layouts.app')

@php
    $user = auth()->user();
@endphp

@section('content')
<div class="space-y-6">

    {{-- Sapaan singkat --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-navy">
                Selamat datang, {{ explode(' ', trim($user->name))[0] }}
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ tanggal_indo_panjang(now()) }} &middot; {{ $user->role?->name }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @can('pos.access')
                <x-btn :href="route('pos.index')" variant="primary" icon="shopping-cart">Order Baru</x-btn>
            @endcan
            @can('production.view')
                <x-btn :href="route('production.index')" variant="secondary" icon="squares-2x2">Papan Produksi</x-btn>
            @endcan
        </div>
    </div>

    {{-- =================== KARTU STATISTIK =================== --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Order Hari Ini"
            :value="number_format($statistik['order_hari_ini'], 0, ',', '.')"
            icon="clipboard-document-list"
            :change="$statistik['perubahan_order']"
            tone="navy"
        />

        @if ($punyaLaporan)
            <x-stat-card
                label="Pendapatan Hari Ini"
                :value="rupiah($statistik['pendapatan_hari_ini'])"
                icon="banknotes"
                :change="$statistik['perubahan_pendapatan']"
                tone="emerald"
            />
        @else
            <x-stat-card
                label="Order Hari Ini Selesai"
                :value="number_format($statistik['siap_diambil'], 0, ',', '.')"
                icon="check-badge"
                tone="emerald"
                hint="Siap diambil pelanggan"
            />
        @endif

        <x-stat-card
            label="Sedang Diproses"
            :value="number_format($statistik['sedang_diproses'], 0, ',', '.')"
            icon="arrow-path"
            tone="sky"
            hint="Diterima, dicuci, disetrika"
        />

        <x-stat-card
            label="Siap Diambil"
            :value="number_format($statistik['siap_diambil'], 0, ',', '.')"
            icon="check-badge"
            :tone="$statistik['siap_diambil'] > 0 ? 'teal' : 'navy'"
            :hint="$statistik['siap_diambil'] > 0 ? 'Menunggu diambil pelanggan' : 'Tidak ada tunggakan'"
        />
    </div>

    {{-- =================== GRAFIK =================== --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Grafik garis pendapatan 7 hari (butuh reports.view) --}}
        @if ($punyaLaporan)
            <div class="lg:col-span-2">
                <x-card title="Pendapatan 7 Hari Terakhir" subtitle="Total nilai order per hari, tanpa order yang dibatalkan.">
                    <div class="h-64">
                        <canvas id="grafikPendapatan" aria-label="Grafik pendapatan tujuh hari terakhir" role="img"></canvas>
                    </div>
                </x-card>
            </div>
        @else
            <div class="lg:col-span-2">
                <x-card title="Ringkasan Hari Ini">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-medium text-slate-500">Order masuk hari ini</p>
                            <p class="mt-1 text-2xl font-semibold tabular-nums text-navy">{{ $statistik['order_hari_ini'] }}</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-medium text-slate-500">Menunggu diambil</p>
                            <p class="mt-1 text-2xl font-semibold tabular-nums text-teal">{{ $statistik['siap_diambil'] }}</p>
                        </div>
                    </div>

                    <p class="mt-4 flex items-start gap-1.5 text-xs text-slate-500">
                        <x-icon name="information-circle" class="mt-px h-3.5 w-3.5 flex-shrink-0" />
                        <span>Grafik pendapatan hanya tampil untuk pengguna dengan akses laporan.</span>
                    </p>
                </x-card>
            </div>
        @endif

        {{-- Donut distribusi status --}}
        <x-card title="Distribusi Status" subtitle="Seluruh order yang tercatat.">
            @if (count($grafikStatus['data']) > 0)
                <div class="h-64">
                    <canvas id="grafikStatus" aria-label="Grafik distribusi status order" role="img"></canvas>
                </div>
            @else
                <x-empty-state title="Belum ada order" message="Grafik akan muncul setelah ada order masuk." icon="chart-pie" />
            @endif
        </x-card>
    </div>

    {{-- =================== TABEL =================== --}}
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">

        {{-- Order terbaru --}}
        <div class="xl:col-span-2">
            <x-card title="Order Terbaru" subtitle="Delapan order terakhir yang masuk." :padding="false">
                <x-slot:actions>
                    @can('orders.view')
                        <x-btn :href="route('orders.index')" variant="ghost" size="sm" icon="arrow-right">Lihat Semua</x-btn>
                    @endcan
                </x-slot:actions>

                @if ($orderTerbaru->isEmpty())
                    <x-empty-state
                        title="Belum ada order"
                        message="Order yang dibuat di kasir akan muncul di sini."
                        icon="clipboard-document-list"
                        :action-label="$user->can('pos.access') ? 'Buat Order Pertama' : null"
                        :action-href="$user->can('pos.access') ? route('pos.index') : null"
                    />
                @else
                    {{-- Tabel untuk layar >= sm --}}
                    <div class="hidden overflow-x-auto sm:block">
                        <table class="w-full text-sm">
                            <thead class="border-b border-slate-200 bg-slate-50/60">
                                <tr>
                                    <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Invoice</th>
                                    <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Pelanggan</th>
                                    <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Total</th>
                                    <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                                    <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Waktu</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($orderTerbaru as $order)
                                    <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                        <td class="whitespace-nowrap px-5 py-3">
                                            @can('orders.view')
                                                <a href="{{ route('orders.show', $order) }}" class="font-medium text-teal hover:underline">
                                                    {{ $order->invoice_no }}
                                                </a>
                                            @else
                                                <span class="font-medium text-navy">{{ $order->invoice_no }}</span>
                                            @endcan

                                            @if ($order->express_flag)
                                                <x-badge color="amber" class="ml-1.5">Express</x-badge>
                                            @endif
                                        </td>
                                        <td class="max-w-[180px] truncate px-5 py-3 text-slate-600">{{ $order->customer?->name ?? '-' }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-navy">
                                            @if ($punyaLaporan)
                                                {{ rupiah($order->total) }}
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3">
                                            <x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">
                                            {{ tanggal_indo($order->order_date) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Kartu untuk layar sempit --}}
                    <div class="divide-y divide-slate-100 sm:hidden">
                        @foreach ($orderTerbaru as $order)
                            <div class="px-4 py-3.5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        @can('orders.view')
                                            <a href="{{ route('orders.show', $order) }}" class="text-sm font-medium text-teal hover:underline">
                                                {{ $order->invoice_no }}
                                            </a>
                                        @else
                                            <span class="text-sm font-medium text-navy">{{ $order->invoice_no }}</span>
                                        @endcan
                                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $order->customer?->name ?? '-' }}</p>
                                    </div>
                                    <x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge>
                                </div>

                                <div class="mt-2 flex items-center justify-between gap-3">
                                    <span class="text-xs text-slate-500">{{ tanggal_indo($order->order_date) }}</span>
                                    @if ($punyaLaporan)
                                        <span class="text-sm font-semibold tabular-nums text-navy">{{ rupiah($order->total) }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Perlu perhatian --}}
        <div>
            <x-card title="Perlu Perhatian" subtitle="Order terlambat dan belum lunas." :padding="false">
                @if ($overdue->isEmpty() && $belumLunas->isEmpty())
                    <x-empty-state
                        title="Semua order on-track"
                        message="Tidak ada order yang melewati estimasi atau menunggak pembayaran."
                        icon="check-circle"
                        tone="positive"
                    />
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($overdue as $order)
                            <div class="flex items-start gap-3 px-5 py-3">
                                <span class="mt-0.5 flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                                    <x-icon name="exclamation-triangle" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    @can('orders.view')
                                        <a href="{{ route('orders.show', $order) }}" class="text-sm font-medium text-teal hover:underline">
                                            {{ $order->invoice_no }}
                                        </a>
                                    @else
                                        <span class="text-sm font-medium text-navy">{{ $order->invoice_no }}</span>
                                    @endcan
                                    <p class="truncate text-xs text-slate-500">{{ $order->customer?->name ?? '-' }}</p>
                                    <p class="mt-0.5 text-xs text-rose-600">
                                        Estimasi lewat {{ $order->estimated_done_at?->diffForHumans(short: true) }}
                                    </p>
                                </div>
                            </div>
                        @endforeach

                        @foreach ($belumLunas as $order)
                            <div class="flex items-start gap-3 px-5 py-3">
                                <span class="mt-0.5 flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                    <x-icon name="banknotes" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    @can('orders.view')
                                        <a href="{{ route('orders.show', $order) }}" class="text-sm font-medium text-teal hover:underline">
                                            {{ $order->invoice_no }}
                                        </a>
                                    @else
                                        <span class="text-sm font-medium text-navy">{{ $order->invoice_no }}</span>
                                    @endcan
                                    <p class="truncate text-xs text-slate-500">{{ $order->customer?->name ?? '-' }}</p>
                                    <p class="mt-0.5 text-xs text-amber-700">
                                        {{ $order->payment_status->label() }}
                                        @if ($punyaLaporan)
                                            &middot; sisa {{ rupiah($order->remaining_amount) }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            {{-- Ringkasan piutang, hanya untuk yang boleh lihat laporan --}}
            @if ($punyaLaporan)
                <div class="mt-4">
                    <x-card title="Piutang Berjalan">
                        <p class="text-2xl font-semibold tabular-nums text-navy">{{ rupiah($totalPiutang) }}</p>
                        <p class="mt-1 text-xs text-slate-500">
                            Total tagihan yang belum dibayar dari order aktif.
                        </p>
                        <x-btn :href="route('reports.status')" variant="teal-outline" size="sm" class="mt-3" icon="chart-pie">
                            Lihat Laporan Status
                        </x-btn>
                    </x-card>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const warna = {
            navy: '#102A43',
            teal: '#168C8C',
            grid: '#E2E8F0',
            label: '#64748B',
        };

        // ---------------- Grafik garis: pendapatan 7 hari ----------------
        @if ($punyaLaporan && $grafikPendapatan)
            const elemenPendapatan = document.getElementById('grafikPendapatan');

            if (elemenPendapatan) {
                const konteks = elemenPendapatan.getContext('2d');
                const gradien = konteks.createLinearGradient(0, 0, 0, 260);
                gradien.addColorStop(0, 'rgba(22, 140, 140, 0.22)');
                gradien.addColorStop(1, 'rgba(22, 140, 140, 0)');

                new Chart(konteks, {
                    type: 'line',
                    data: {
                        labels: @json($grafikPendapatan['labels']),
                        datasets: [{
                            label: 'Pendapatan',
                            data: @json($grafikPendapatan['data']),
                            borderColor: warna.teal,
                            backgroundColor: gradien,
                            borderWidth: 2,
                            fill: true,
                            tension: 0.35,
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: warna.teal,
                            pointBorderWidth: 2,
                            pointRadius: 4,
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
            }
        @endif

        // ---------------- Grafik donut: distribusi status ----------------
        const elemenStatus = document.getElementById('grafikStatus');

        @if (count($grafikStatus['data']) > 0)
            if (elemenStatus) {
                new Chart(elemenStatus.getContext('2d'), {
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
            }
        @endif
    });
</script>
@endpush
