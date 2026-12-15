@extends('layouts.app')

@section('content')
@php
    $kategoriAwal = old('category', $kategori[0] ?? '');
    $tanggalAwal = old('expense_date', today()->toDateString());
@endphp

<div class="space-y-6">

    {{-- ==================== HEADER: filter + aksi ==================== --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-filter-laporan default-preset="bulan_ini" />

        <div class="no-print flex flex-wrap items-center gap-2">
            <x-btn
                type="button"
                variant="primary"
                size="sm"
                icon="plus"
                x-on:click="$dispatch('buka-modal', 'pengeluaran')"
            >
                Catat Pengeluaran
            </x-btn>
        </div>
    </div>

    {{-- ==================== KARTU RINGKASAN ==================== --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Total Pengeluaran"
            :value="rupiah($total)"
            icon="banknotes"
            tone="amber"
            hint="Seluruh kategori pada periode ini"
        />

        <x-stat-card
            label="Jumlah Transaksi"
            :value="number_format($pengeluaran->total(), 0, ',', '.')"
            icon="receipt-percent"
            tone="navy"
            hint="Baris pengeluaran tercatat"
        />

        <x-stat-card
            label="Kategori Terpakai"
            :value="number_format($rekapKategori->count(), 0, ',', '.')"
            icon="rectangle-stack"
            tone="teal"
            hint="Kategori dengan pengeluaran"
        />
    </div>

    {{-- ==================== REKAP PER KATEGORI ==================== --}}
    <x-card title="Rekap per Kategori" subtitle="Total pengeluaran setiap kategori pada periode ini." :padding="false">
        @if ($rekapKategori->isEmpty())
            <x-empty-state
                title="Belum ada pengeluaran"
                message="Catat pengeluaran pertama pada rentang tanggal ini."
                icon="banknotes"
                action-label="Catat Pengeluaran"
                action-href="#"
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
                        @foreach ($rekapKategori as $baris)
                            @php
                                $porsi = $total > 0 ? round(($baris->total / $total) * 100, 1) : 0;
                            @endphp

                            <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                <td class="px-5 py-3">
                                    <x-badge color="navy">{{ $baris->category }}</x-badge>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">
                                    {{ number_format($baris->jumlah, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-navy">
                                    {{ rupiah($baris->total) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <span class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-100">
                                            <span class="block h-full rounded-full bg-teal" style="width: {{ min(100, $porsi) }}%"></span>
                                        </span>
                                        <span class="w-12 text-right tabular-nums text-slate-600">
                                            {{ number_format($porsi, 1, ',', '.') }}%
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-slate-200 bg-slate-50/60">
                        <tr>
                            <td class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Total</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums text-navy">
                                {{ number_format($rekapKategori->sum('jumlah'), 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums text-navy">
                                {{ rupiah($total) }}
                            </td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums text-slate-600">100%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Kartu untuk layar sempit --}}
            <div class="divide-y divide-slate-100 sm:hidden">
                @foreach ($rekapKategori as $baris)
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
                    <span class="text-sm font-semibold tabular-nums text-navy">{{ rupiah($total) }}</span>
                </div>
            </div>
        @endif
    </x-card>

    {{-- ==================== DAFTAR PENGELUARAN ==================== --}}
    <x-card title="Daftar Pengeluaran" subtitle="Riwayat pengeluaran pada periode ini." :padding="false">
        @if ($pengeluaran->isEmpty())
            <x-empty-state
                title="Belum ada pengeluaran"
                message="Catat pengeluaran pertama pada rentang tanggal ini."
                icon="banknotes"
            />
        @else
            {{-- Tabel untuk layar >= sm --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/60">
                        <tr>
                            <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal</th>
                            <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori</th>
                            <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Keterangan</th>
                            <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Dicatat oleh</th>
                            <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Nominal</th>
                            <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($pengeluaran as $item)
                            <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">
                                    {{ tanggal_indo($item->expense_date, withTime: false) }}
                                </td>
                                <td class="px-5 py-3">
                                    <x-badge color="navy">{{ $item->category }}</x-badge>
                                </td>
                                <td class="max-w-[240px] truncate px-5 py-3 text-slate-600">{{ $item->description }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->user?->name ?? '-' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-navy">
                                    {{ rupiah($item->amount) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-btn
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            icon="pencil"
                                            x-on:click="$dispatch('buka-modal', { nama: 'pengeluaran', data: {{ Js::from([
                                                'id' => $item->id,
                                                'category' => $item->category,
                                                'description' => $item->description,
                                                'amount' => (float) $item->amount,
                                                'expense_date' => $item->expense_date?->toDateString(),
                                            ]) }} })"
                                        >
                                            <span class="sr-only">Ubah</span>
                                        </x-btn>

                                        <form
                                            method="POST"
                                            action="{{ route('expenses.destroy', $item) }}"
                                            onsubmit="return confirm('Hapus pengeluaran ini?')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <x-btn type="submit" variant="ghost" size="sm" icon="trash">
                                                <span class="sr-only">Hapus</span>
                                            </x-btn>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu untuk layar sempit --}}
            <div class="divide-y divide-slate-100 sm:hidden">
                @foreach ($pengeluaran as $item)
                    <div class="px-4 py-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <x-badge color="navy">{{ $item->category }}</x-badge>
                                <p class="mt-1 truncate text-sm text-navy">{{ $item->description }}</p>
                            </div>
                            <span class="flex-shrink-0 text-sm font-semibold tabular-nums text-navy">
                                {{ rupiah($item->amount) }}
                            </span>
                        </div>

                        <div class="mt-2 flex items-center justify-between gap-3">
                            <span class="text-xs text-slate-500">
                                {{ tanggal_indo($item->expense_date, withTime: false) }}
                                &middot; {{ $item->user?->name ?? '-' }}
                            </span>

                            <div class="flex items-center gap-1">
                                <x-btn
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    icon="pencil"
                                    x-on:click="$dispatch('buka-modal', { nama: 'pengeluaran', data: {{ Js::from([
                                        'id' => $item->id,
                                        'category' => $item->category,
                                        'description' => $item->description,
                                        'amount' => (float) $item->amount,
                                        'expense_date' => $item->expense_date?->toDateString(),
                                    ]) }} })"
                                >
                                    <span class="sr-only">Ubah</span>
                                </x-btn>

                                <form
                                    method="POST"
                                    action="{{ route('expenses.destroy', $item) }}"
                                    onsubmit="return confirm('Hapus pengeluaran ini?')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <x-btn type="submit" variant="ghost" size="sm" icon="trash">
                                        <span class="sr-only">Hapus</span>
                                    </x-btn>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <x-pagination :paginator="$pengeluaran" />
        @endif
    </x-card>

    {{-- ==================== MODAL FORM ==================== --}}
    {{-- Satu modal dipakai untuk tambah dan ubah; data baris dikirim lewat
         event `buka-modal` dengan payload { nama, data }. --}}
    <div
        x-data="{
            mode: 'create',
            form: {
                id: null,
                category: @js($kategoriAwal),
                description: @js(old('description', '')),
                amount: @js(old('amount', '')),
                expense_date: @js($tanggalAwal),
            },
            get aksi() {
                const dasar = @js(route('expenses.update', ['expense' => '__ID__']));

                return this.mode === 'edit'
                    ? dasar.replace('__ID__', this.form.id)
                    : @js(route('expenses.store'));
            },
            terapkan(detail) {
                const data = detail?.data ?? null;

                if (data && data.id) {
                    this.mode = 'edit';
                    this.form = { ...data };
                } else {
                    this.mode = 'create';
                    this.form = {
                        id: null,
                        category: @js($kategori[0] ?? ''),
                        description: '',
                        amount: '',
                        expense_date: @js(today()->toDateString()),
                    };
                }
            },
        }"
        x-on:buka-modal.window="terapkan($event.detail)"
    >
        <x-modal name="pengeluaran" title="Catat Pengeluaran" subtitle="Biaya operasional di luar transaksi pelanggan.">
            <form :action="aksi" method="POST" class="space-y-4">
                @csrf

                <template x-if="mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <x-select
                    name="category"
                    label="Kategori"
                    required
                    placeholder="Pilih kategori"
                    :options="collect($kategori)->mapWithKeys(fn ($item) => [$item => $item])->all()"
                    x-model="form.category"
                />

                <x-input
                    name="description"
                    label="Keterangan"
                    required
                    maxlength="150"
                    placeholder="mis. Token listrik bulan ini"
                    x-model="form.description"
                />

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input
                        name="amount"
                        label="Nominal"
                        type="number"
                        required
                        min="1"
                        step="any"
                        icon="banknotes"
                        placeholder="0"
                        x-model="form.amount"
                    />

                    <x-input
                        name="expense_date"
                        label="Tanggal"
                        type="date"
                        required
                        x-model="form.expense_date"
                    />
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <x-btn type="button" variant="ghost" x-on:click="$dispatch('tutup-modal')">
                        Batal
                    </x-btn>

                    <x-btn type="submit" variant="primary" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan'"></x-btn>
                </div>
            </form>
        </x-modal>
    </div>
</div>
@endsection
