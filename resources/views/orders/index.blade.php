@extends('layouts.app')

@section('content')
<div class="space-y-5">

    {{-- ===================== FILTER ===================== --}}
    <x-card :padding="false">
        <form method="GET" action="{{ route('orders.index') }}" class="p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-2">
                    <label for="q" class="mb-1.5 block text-xs font-medium text-slate-600">Cari Invoice / Pelanggan</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <x-icon name="magnifying-glass" class="h-4 w-4" />
                        </span>
                        <input
                            type="search"
                            name="q"
                            id="q"
                            value="{{ $filter['q'] ?? '' }}"
                            placeholder="mis. WW-20261215 atau nama pelanggan"
                            class="block w-full rounded-lg border border-slate-300 py-2 pl-10 pr-3 text-sm text-navy placeholder:text-slate-400 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                        >
                    </div>
                </div>

                <x-select
                    name="status"
                    label="Status"
                    :options="$daftarStatus"
                    :value="$filter['status'] ?? null"
                    :with-empty="true"
                    empty-label="Semua status"
                />

                <x-select
                    name="payment_status"
                    label="Pembayaran"
                    :options="$daftarPembayaran"
                    :value="$filter['payment_status'] ?? null"
                    :with-empty="true"
                    empty-label="Semua pembayaran"
                />

                <x-input name="from" label="Dari Tanggal" type="date" :value="$filter['from'] ?? null" />
                <x-input name="to" label="Sampai Tanggal" type="date" :value="$filter['to'] ?? null" />

                <x-select
                    name="created_by"
                    label="Kasir"
                    :options="$daftarKasir"
                    :value="$filter['created_by'] ?? null"
                    :with-empty="true"
                    empty-label="Semua kasir"
                />

                <div>
                    <label class="mb-1.5 block text-xs font-medium text-slate-600">Mode</label>
                    <label class="flex h-[38px] cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3">
                        <input
                            type="checkbox"
                            name="express"
                            value="1"
                            @checked(($filter['express'] ?? null) === '1')
                            class="h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
                        >
                        <span class="text-sm text-slate-600">Express saja</span>
                    </label>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <x-btn type="submit" variant="primary" size="sm" icon="funnel">Terapkan Filter</x-btn>
                <x-btn :href="route('orders.index')" variant="ghost" size="sm">Reset</x-btn>

                @can('pos.access')
                    <div class="ml-auto">
                        <x-btn :href="route('pos.index')" variant="primary" size="sm" icon="plus">Order Baru</x-btn>
                    </div>
                @endcan
            </div>
        </form>
    </x-card>

    {{-- ===================== DAFTAR ===================== --}}
    <x-card :padding="false">
        <x-slot:header>
            <h3 class="text-base font-semibold text-navy">Daftar Order</h3>
            <p class="mt-0.5 text-xs text-slate-500">Total {{ number_format($order->total(), 0, ',', '.') }} order sesuai filter.</p>
        </x-slot:header>

        @if ($order->isEmpty())
            <x-empty-state
                title="Belum ada order"
                message="Tidak ada order yang cocok dengan filter yang dipilih."
                icon="clipboard-document-list"
                :action-label="auth()->user()->can('pos.access') ? 'Buat Order' : null"
                :action-href="auth()->user()->can('pos.access') ? route('pos.index') : null"
            />
        @else
            {{-- Tabel: layar >= md --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/60">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Invoice</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Pelanggan</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Estimasi</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">Item</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Total</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Bayar</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($order as $item)
                            <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <a href="{{ route('orders.show', $item) }}" class="font-medium text-teal hover:underline">
                                        {{ $item->invoice_no }}
                                    </a>
                                    @if ($item->express_flag)
                                        <x-badge color="amber" class="ml-1.5">Express</x-badge>
                                    @endif
                                </td>
                                <td class="max-w-[160px] px-4 py-3">
                                    <span class="block truncate text-slate-700">{{ $item->customer?->name ?? '-' }}</span>
                                    <span class="block truncate text-xs text-slate-400">{{ $item->customer?->phone }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ tanggal_indo($item->order_date) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs">
                                    <span class="{{ $item->is_overdue ? 'font-medium text-rose-600' : 'text-slate-500' }}">
                                        {{ tanggal_indo($item->estimated_done_at) }}
                                    </span>
                                    @if ($item->is_overdue)
                                        <span class="mt-0.5 block text-[11px] text-rose-500">Terlambat</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600">{{ $item->items->count() }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-medium tabular-nums text-navy">{{ rupiah($item->total) }}</td>
                                <td class="px-4 py-3">
                                    <x-badge :color="$item->status->color()">{{ $item->status->label() }}</x-badge>
                                </td>
                                <td class="px-4 py-3">
                                    <x-badge :color="$item->payment_status->color()">{{ $item->payment_status->label() }}</x-badge>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('orders.show', $item) }}" class="rounded-lg p-1.5 text-slate-400 transition-colors duration-150 hover:bg-teal-50 hover:text-teal" title="Lihat detail">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>

                                        @can('orders.print')
                                            <a href="{{ route('orders.nota', $item) }}" target="_blank" class="rounded-lg p-1.5 text-slate-400 transition-colors duration-150 hover:bg-teal-50 hover:text-teal" title="Cetak nota">
                                                <x-icon name="printer" class="h-4 w-4" />
                                            </a>
                                        @endcan

                                        @can('orders.update')
                                            @if ($item->bisaDiedit())
                                                <a href="{{ route('orders.edit', $item) }}" class="rounded-lg p-1.5 text-slate-400 transition-colors duration-150 hover:bg-teal-50 hover:text-teal" title="Ubah order">
                                                    <x-icon name="pencil" class="h-4 w-4" />
                                                </a>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu: layar < md --}}
            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($order as $item)
                    <div class="px-4 py-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('orders.show', $item) }}" class="text-sm font-medium text-teal hover:underline">
                                    {{ $item->invoice_no }}
                                </a>
                                <p class="mt-0.5 truncate text-xs text-slate-500">{{ $item->customer?->name ?? '-' }}</p>
                            </div>
                            <div class="flex flex-shrink-0 flex-col items-end gap-1">
                                <x-badge :color="$item->status->color()">{{ $item->status->label() }}</x-badge>
                                <x-badge :color="$item->payment_status->color()">{{ $item->payment_status->label() }}</x-badge>
                            </div>
                        </div>

                        <div class="mt-2.5 space-y-1 border-t border-slate-100 pt-2.5 text-xs">
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Tanggal</span>
                                <span class="text-navy">{{ tanggal_indo($item->order_date) }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Estimasi</span>
                                <span class="{{ $item->is_overdue ? 'font-medium text-rose-600' : 'text-navy' }}">
                                    {{ tanggal_indo($item->estimated_done_at) }}
                                </span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Item</span>
                                <span class="tabular-nums text-navy">{{ $item->items->count() }} layanan</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Total</span>
                                <span class="font-semibold tabular-nums text-navy">{{ rupiah($item->total) }}</span>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <x-btn :href="route('orders.show', $item)" variant="secondary" size="sm">Detail</x-btn>

                            @can('orders.print')
                                <x-btn :href="route('orders.nota', $item)" variant="ghost" size="sm" icon="printer">Nota</x-btn>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>

            <x-pagination :paginator="$order" />
        @endif
    </x-card>
</div>
@endsection
