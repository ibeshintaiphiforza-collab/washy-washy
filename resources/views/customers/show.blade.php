@extends('layouts.app')

@php
    $bisaKelola = auth()->user()->can('customers.manage');
@endphp

@section('content')
<div class="space-y-6">

    {{-- ==================== HEADER PROFIL ==================== --}}
    <x-card :padding="false">
        <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-4">
                <span class="flex h-14 w-14 flex-shrink-0 items-center justify-center rounded-xl bg-navy text-lg font-semibold text-white">
                    {{ strtoupper(mb_substr($customer->name, 0, 2)) }}
                </span>

                <div class="min-w-0">
                    <h2 class="text-lg font-semibold text-navy">{{ $customer->name }}</h2>

                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-500">
                        <span class="inline-flex items-center gap-1.5">
                            <x-icon name="identification" class="h-4 w-4" />
                            {{ $customer->code }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-icon name="phone" class="h-4 w-4" />
                            {{ $customer->phone }}
                        </span>
                        @if ($customer->email)
                            <span class="inline-flex items-center gap-1.5">
                                <x-icon name="envelope" class="h-4 w-4" />
                                {{ $customer->email }}
                            </span>
                        @endif
                    </div>

                    @if ($customer->address)
                        <p class="mt-2 flex items-start gap-1.5 text-sm text-slate-500">
                            <x-icon name="map-pin" class="mt-0.5 h-4 w-4 flex-shrink-0" />
                            <span>{{ $customer->address }}</span>
                        </p>
                    @endif

                    <p class="mt-2 text-xs text-slate-400">
                        Terdaftar {{ tanggal_indo($customer->created_at) }}
                        @if ($customer->outlet)
                            &middot; {{ $customer->outlet->name }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 sm:flex-shrink-0">
                @if ($bisaKelola)
                    <x-btn
                        type="button"
                        variant="primary"
                        size="sm"
                        icon="star"
                        x-data
                        x-on:click="$dispatch('buka-modal', 'poin-pelanggan')"
                    >
                        Tambah Poin
                    </x-btn>

                    <x-btn :href="route('customers.edit', $customer)" variant="secondary" size="sm" icon="pencil">
                        Ubah
                    </x-btn>

                    <x-btn
                        type="button"
                        variant="danger"
                        size="sm"
                        icon="trash"
                        x-data
                        x-on:click="$dispatch('buka-modal', 'hapus-pelanggan')"
                    >
                        Hapus
                    </x-btn>
                @endif

                <x-btn :href="route('customers.index')" variant="ghost" size="sm" icon="arrow-left-on-rectangle">
                    Kembali
                </x-btn>
            </div>
        </div>
    </x-card>

    {{-- ==================== RINGKASAN ==================== --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Total Order"
            :value="number_format($customer->total_orders, 0, ',', '.')"
            icon="clipboard-document-list"
            tone="navy"
        />

        <x-stat-card
            label="Total Belanja"
            :value="rupiah($customer->total_spent)"
            icon="banknotes"
            tone="emerald"
            hint="Tidak termasuk order yang dibatalkan"
        />

        <x-stat-card
            label="Poin Loyalitas"
            :value="number_format($customer->loyalty_points, 0, ',', '.')"
            icon="star"
            tone="amber"
            hint="Bisa ditukar di kasir"
        />

        <x-stat-card
            label="Rata-rata per Order"
            :value="rupiah($ringkasan->rata_rata ?? 0)"
            icon="scale"
            tone="teal"
            :hint="$ringkasan->terakhir ? 'Order terakhir '.tanggal_indo($ringkasan->terakhir, withTime: false) : 'Belum ada order'"
        />
    </div>

    {{-- ==================== RIWAYAT ORDER ==================== --}}
    <x-card title="Riwayat Order" subtitle="Semua order yang pernah dibuat pelanggan ini." :padding="false">
        @if ($orders->isEmpty())
            <x-empty-state
                title="Belum ada order"
                message="Order pertama pelanggan ini akan muncul di sini."
                icon="clipboard-document-list"
            />
        @else
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/60">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Invoice</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Layanan</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Pembayaran</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Total</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @foreach ($orders as $order)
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

                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">
                                {{ tanggal_indo($order->order_date) }}
                            </td>

                            <td class="max-w-[240px] px-5 py-3 text-slate-600">
                                @forelse ($order->items as $item)
                                    <span class="block truncate text-xs">
                                        {{ $item->service_name }} &middot; {{ $item->qty_label }}
                                    </span>
                                @empty
                                    <span class="text-xs text-slate-400">Tidak ada item</span>
                                @endforelse
                            </td>

                            <td class="whitespace-nowrap px-5 py-3">
                                <x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3">
                                <x-badge :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</x-badge>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right font-medium text-navy tabular-nums">
                                {{ rupiah($order->total) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                </table>
            </div>

            {{-- Kartu untuk layar sempit --}}
            <div class="divide-y divide-slate-100 sm:hidden">
                @foreach ($orders as $order)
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
                                <p class="mt-0.5 text-xs text-slate-500">{{ tanggal_indo($order->order_date) }}</p>
                            </div>
                            <x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge>
                        </div>

                        <div class="mt-2 flex items-center justify-between gap-3">
                            <x-badge :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</x-badge>
                            <span class="text-sm font-semibold tabular-nums text-navy">{{ rupiah($order->total) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <x-pagination :paginator="$orders" />
        @endif
    </x-card>

    {{-- ==================== CATATAN ==================== --}}
    @if ($customer->notes)
        <x-card title="Catatan Pelanggan">
            <p class="whitespace-pre-line text-sm text-slate-600">{{ $customer->notes }}</p>
        </x-card>
    @endif
</div>

@if ($bisaKelola)
    {{-- ==================== MODAL TAMBAH POIN ==================== --}}
    <x-modal name="poin-pelanggan" title="Tambah / Kurangi Poin" :subtitle="$customer->name">
        <form method="POST" action="{{ route('customers.poin', $customer) }}" class="space-y-4">
            @csrf

            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                <p class="text-xs font-medium text-slate-500">Poin saat ini</p>
                <p class="mt-0.5 text-xl font-semibold tabular-nums text-navy">
                    {{ number_format($customer->loyalty_points, 0, ',', '.') }}
                </p>
            </div>

            <x-input
                name="points"
                label="Jumlah Poin"
                type="number"
                placeholder="Contoh: 10"
                hint="Isi angka negatif untuk mengurangi poin, misalnya -5. Poin tidak boleh menjadi negatif."
                required
            />

            <x-input
                name="note"
                label="Keterangan"
                placeholder="Contoh: penukaran hadiah"
                hint="Opsional, tercatat di log aktivitas."
            />

            <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                <x-btn type="button" variant="ghost" x-data x-on:click="$dispatch('tutup-modal')">Batal</x-btn>
                <x-btn type="submit" variant="primary" icon="star">Simpan Poin</x-btn>
            </div>
        </form>
    </x-modal>

    {{-- ==================== MODAL HAPUS ==================== --}}
    <x-modal name="hapus-pelanggan" title="Hapus Pelanggan">
        <div class="space-y-3">
            <p class="text-sm text-slate-600">
                Pelanggan <span class="font-medium text-navy">{{ $customer->name }}</span>
                akan dihapus dari daftar. Tindakan ini bisa dibatalkan oleh admin lewat database.
            </p>

            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3.5">
                <p class="flex items-start gap-2 text-sm text-amber-800">
                    <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 flex-shrink-0" />
                    <span>
                        Riwayat {{ number_format($customer->total_orders, 0, ',', '.') }} order pelanggan ini
                        <span class="font-semibold">tetap tersimpan</span> dan tidak ikut terhapus.
                    </span>
                </p>
            </div>

            <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="flex flex-wrap items-center justify-end gap-2 pt-1">
                @csrf
                @method('DELETE')

                <x-btn type="button" variant="ghost" x-data x-on:click="$dispatch('tutup-modal')">Batal</x-btn>
                <x-btn type="submit" variant="danger" icon="trash">Hapus Pelanggan</x-btn>
            </form>
        </div>
    </x-modal>
@endif
@endsection
