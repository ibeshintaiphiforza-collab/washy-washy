@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- ==================== RINGKASAN SINGKAT ==================== --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Total Pelanggan"
            :value="number_format($totalPelanggan, 0, ',', '.')"
            icon="user-group"
            tone="navy"
            hint="Seluruh pelanggan terdaftar"
        />

        <x-stat-card
            label="Pelanggan Baru"
            :value="number_format($pelangganBaru, 0, ',', '.')"
            icon="sparkles"
            tone="teal"
            hint="Terdaftar bulan ini"
        />

        <x-stat-card
            label="Poin Beredar"
            :value="number_format($customers->sum('loyalty_points'), 0, ',', '.')"
            icon="star"
            tone="amber"
            hint="Total poin pada halaman ini"
        />
    </div>

    {{-- ==================== FILTER ==================== --}}
    <x-card title="Daftar Pelanggan" subtitle="Cari berdasarkan nama, nomor HP, atau kode pelanggan." :padding="false">
        <x-slot:actions>
            @can('customers.manage')
                <x-btn :href="route('customers.create')" variant="primary" size="sm" icon="plus">Pelanggan Baru</x-btn>
            @endcan

            <x-btn
                :href="route('customers.export', array_filter(['q' => $filters['q'], 'sort' => $filters['sort']]))"
                variant="teal-outline"
                size="sm"
                icon="arrow-down-tray"
            >
                Export CSV
            </x-btn>
        </x-slot:actions>

        <form method="GET" action="{{ route('customers.index') }}" class="border-b border-slate-200 bg-slate-50/60 px-5 py-4">
            <div class="grid gap-3 sm:grid-cols-12">
                <div class="sm:col-span-6">
                    <x-input
                        name="q"
                        :value="$filters['q']"
                        placeholder="Cari nama, nomor HP, atau kode…"
                        icon="magnifying-glass"
                        aria-label="Cari pelanggan"
                    />
                </div>

                <div class="sm:col-span-4">
                    <x-select
                        name="sort"
                        :value="$filters['sort']"
                        :options="$pilihanUrutan"
                        aria-label="Urutkan pelanggan"
                    />
                </div>

                <div class="flex items-center gap-2 sm:col-span-2">
                    <x-btn type="submit" variant="secondary" size="md" icon="funnel" class="w-full">Terapkan</x-btn>

                    @if ($filters['q'] !== '' || $filters['sort'] !== 'terbaru')
                        <x-btn :href="route('customers.index')" variant="ghost" size="md" class="flex-shrink-0">
                            Reset
                        </x-btn>
                    @endif
                </div>
            </div>
        </form>

        @if ($customers->isEmpty())
            <x-empty-state
                title="Belum ada pelanggan"
                :message="$filters['q'] !== ''
                    ? 'Tidak ada pelanggan yang cocok dengan pencarian “'.$filters['q'].'”.'
                    : 'Pelanggan yang mendaftar di kasir akan muncul di sini.'"
                icon="user-group"
                :action-label="auth()->user()->can('customers.manage') ? 'Tambah Pelanggan' : null"
                :action-href="auth()->user()->can('customers.manage') ? route('customers.create') : null"
            />
        @else
            {{-- Tabel untuk layar >= sm --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/60">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Kode</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Nama</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Nomor HP</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Alamat</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Order</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Total Belanja</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Poin</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @foreach ($customers as $customer)
                        <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3">
                                <a href="{{ route('customers.show', $customer) }}" class="font-medium text-teal hover:underline">
                                    {{ $customer->code }}
                                </a>
                            </td>

                            <td class="max-w-[200px] truncate px-5 py-3 font-medium text-navy">{{ $customer->name }}</td>

                            <td class="whitespace-nowrap px-5 py-3 text-slate-600 tabular-nums">{{ $customer->phone }}</td>

                            <td class="max-w-[220px] truncate px-5 py-3 text-slate-500">
                                {{ $customer->address ?: '—' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right text-slate-600 tabular-nums">
                                {{ number_format($customer->total_orders, 0, ',', '.') }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right font-medium text-navy tabular-nums">
                                {{ rupiah($customer->total_spent) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @if ($customer->loyalty_points > 0)
                                    <x-badge color="amber">{{ number_format($customer->loyalty_points, 0, ',', '.') }}</x-badge>
                                @else
                                    <span class="text-slate-400">0</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <x-btn :href="route('customers.show', $customer)" variant="ghost" size="sm" icon="eye">
                                        <span class="sr-only sm:not-sr-only">Detail</span>
                                    </x-btn>

                                    @can('customers.manage')
                                        <x-btn :href="route('customers.edit', $customer)" variant="ghost" size="sm" icon="pencil">
                                            <span class="sr-only sm:not-sr-only">Ubah</span>
                                        </x-btn>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                </table>
            </div>

            {{-- Kartu untuk layar sempit --}}
            <div class="divide-y divide-slate-100 sm:hidden">
                @foreach ($customers as $customer)
                    <div class="px-4 py-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('customers.show', $customer) }}" class="text-sm font-medium text-teal hover:underline">
                                    {{ $customer->name }}
                                </a>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $customer->code }} &middot; {{ $customer->phone }}</p>
                            </div>

                            @if ($customer->loyalty_points > 0)
                                <x-badge color="amber">{{ number_format($customer->loyalty_points, 0, ',', '.') }} poin</x-badge>
                            @endif
                        </div>

                        @if ($customer->address)
                            <p class="mt-2 line-clamp-2 text-xs text-slate-500">{{ $customer->address }}</p>
                        @endif

                        <div class="mt-2.5 flex items-center justify-between gap-3">
                            <span class="text-xs text-slate-500">
                                {{ number_format($customer->total_orders, 0, ',', '.') }} order
                            </span>
                            <span class="text-sm font-semibold tabular-nums text-navy">{{ rupiah($customer->total_spent) }}</span>
                        </div>

                        @can('customers.manage')
                            <div class="mt-3 flex gap-2">
                                <x-btn :href="route('customers.show', $customer)" variant="secondary" size="sm" class="flex-1">Detail</x-btn>
                                <x-btn :href="route('customers.edit', $customer)" variant="ghost" size="sm" class="flex-1">Ubah</x-btn>
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>

            <x-pagination :paginator="$customers" />
        @endif
    </x-card>
</div>
@endsection
