@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- ==================== RINGKASAN ==================== --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Total Layanan"
            :value="number_format($services->total(), 0, ',', '.')"
            icon="tag"
            tone="navy"
            hint="Sesuai filter yang aktif"
        />

        <x-stat-card
            label="Layanan Aktif"
            :value="number_format($jumlahAktif, 0, ',', '.')"
            icon="check-badge"
            tone="teal"
            hint="Tampil di halaman kasir"
        />

        <x-stat-card
            label="Layanan Nonaktif"
            :value="number_format($jumlahNonaktif, 0, ',', '.')"
            icon="eye-slash"
            tone="amber"
            hint="Disembunyikan dari kasir"
        />
    </div>

    {{-- ==================== DAFTAR LAYANAN ==================== --}}
    <x-card title="Daftar Layanan" subtitle="Harga dan estimasi pengerjaan tiap layanan." :padding="false">
        <x-slot:actions>
            @can('services.manage')
                <x-btn :href="route('services.create')" variant="primary" size="sm" icon="plus">Layanan Baru</x-btn>
            @endcan

            <x-btn :href="route('service-categories.index')" variant="teal-outline" size="sm" icon="rectangle-stack">
                Kelola Kategori
            </x-btn>
        </x-slot:actions>

        <form method="GET" action="{{ route('services.index') }}" class="border-b border-slate-200 bg-slate-50/60 px-5 py-4">
            <div class="grid gap-3 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <x-input
                        name="q"
                        :value="$filters['q']"
                        placeholder="Cari nama layanan…"
                        icon="magnifying-glass"
                        aria-label="Cari layanan"
                    />
                </div>

                <div class="sm:col-span-3">
                    <x-select
                        name="kategori"
                        :value="$filters['kategori']"
                        :options="$categories->pluck('name', 'id')->all()"
                        with-empty
                        empty-label="Semua Kategori"
                        aria-label="Filter kategori"
                    />
                </div>

                <div class="sm:col-span-2">
                    <x-select
                        name="status"
                        :value="$filters['status']"
                        :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']"
                        with-empty
                        empty-label="Semua Status"
                        aria-label="Filter status"
                    />
                </div>

                <div class="flex items-center gap-2 sm:col-span-2">
                    <x-btn type="submit" variant="secondary" size="md" icon="funnel" class="w-full">Terapkan</x-btn>

                    @if ($filters['q'] !== '' || $filters['kategori'] || $filters['status'])
                        <x-btn :href="route('services.index')" variant="ghost" size="md" class="flex-shrink-0">Reset</x-btn>
                    @endif
                </div>
            </div>
        </form>

        @if ($services->isEmpty())
            <x-empty-state
                title="Belum ada layanan"
                message="Tambahkan layanan beserta harganya supaya bisa dipilih di kasir."
                icon="tag"
                :action-label="auth()->user()->can('services.manage') ? 'Tambah Layanan' : null"
                :action-href="auth()->user()->can('services.manage') ? route('services.create') : null"
            />
        @else
            {{-- Tabel untuk layar >= sm --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/60">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Layanan</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Satuan</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Harga</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Harga Express</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Durasi</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @foreach ($services as $service)
                        <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                            <td class="max-w-[240px] px-5 py-3">
                                <p class="truncate font-medium text-navy">{{ $service->name }}</p>
                                @if ((float) $service->min_qty > 1)
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Minimal {{ format_qty($service->min_qty) }} {{ $service->unit->short() }}
                                    </p>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">
                                {{ $service->serviceCategory?->name ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">
                                <x-badge color="navy">{{ $service->unit?->short() ?? '—' }}</x-badge>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right font-medium text-navy tabular-nums">
                                {{ rupiah($service->price) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums">
                                @if ($service->is_express_available && $service->express_price !== null)
                                    <span class="font-medium text-navy">{{ rupiah($service->express_price) }}</span>
                                    <span class="block text-xs text-slate-500">{{ $service->express_duration_hours }} jam</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right text-slate-600 tabular-nums">
                                {{ $service->duration_hours }} jam
                            </td>

                            <td class="whitespace-nowrap px-5 py-3">
                                <x-badge :color="$service->is_active ? 'emerald' : 'slate'" dot>
                                    {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                                </x-badge>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    @can('services.manage')
                                        <form method="POST" action="{{ route('services.toggle', $service) }}">
                                            @csrf
                                            @method('PATCH')

                                            <x-btn
                                                type="submit"
                                                variant="ghost"
                                                size="sm"
                                                :icon="$service->is_active ? 'eye-slash' : 'eye'"
                                                :title="$service->is_active ? 'Nonaktifkan layanan' : 'Aktifkan layanan'"
                                            >
                                                <span class="sr-only sm:not-sr-only">
                                                    {{ $service->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </span>
                                            </x-btn>
                                        </form>

                                        <x-btn :href="route('services.edit', $service)" variant="ghost" size="sm" icon="pencil">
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
                @foreach ($services as $service)
                    <div class="px-4 py-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-navy">{{ $service->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $service->serviceCategory?->name ?? 'Tanpa kategori' }}
                                    &middot; {{ $service->unit?->short() }}
                                </p>
                            </div>

                            <x-badge :color="$service->is_active ? 'emerald' : 'slate'" dot>
                                {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </div>

                        <div class="mt-2.5 space-y-0.5">
                            <x-kartu-baris label="Harga" :value="rupiah($service->price)" />
                            @if ($service->is_express_available && $service->express_price !== null)
                                <x-kartu-baris label="Express" :value="rupiah($service->express_price).' · '.$service->express_duration_hours.' jam'" />
                            @endif
                            <x-kartu-baris label="Durasi" :value="$service->duration_hours.' jam'" />
                        </div>

                        @can('services.manage')
                            <div class="mt-3 flex gap-2">
                                <x-btn :href="route('services.edit', $service)" variant="secondary" size="sm" class="flex-1">
                                    Ubah
                                </x-btn>

                                <form method="POST" action="{{ route('services.toggle', $service) }}" class="flex-1">
                                    @csrf
                                    @method('PATCH')

                                    <x-btn type="submit" variant="ghost" size="sm" full>
                                        {{ $service->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </x-btn>
                                </form>
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>

            <x-pagination :paginator="$services" />
        @endif
    </x-card>
</div>
@endsection
