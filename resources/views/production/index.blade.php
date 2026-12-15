@extends('layouts.app')

@section('content')
<div
    x-data="papanProduksi({
        dataUrl: '{{ route('production.data', request()->only(['q', 'express', 'from', 'to'])) }}',
        csrf: '{{ csrf_token() }}',
        statusUrlTemplate: '{{ route('orders.status', ['order' => 'ID_PLACEHOLDER']) }}',
    })"
    x-init="mulai()"
    class="space-y-5"
>
    {{-- ===================== RINGKASAN & FILTER ===================== --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-surface px-3.5 py-2">
                <span class="h-2 w-2 rounded-full bg-teal" :class="memuat ? 'animate-pulse' : ''"></span>
                <span class="text-xs text-slate-600">
                    <span class="font-semibold tabular-nums text-navy" x-text="jumlahAktif"></span> order aktif
                </span>
            </div>

            <div x-show="jumlahOverdue > 0" class="flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2">
                <x-icon name="exclamation-triangle" class="h-4 w-4 text-rose-600" />
                <span class="text-xs text-rose-700">
                    <span class="font-semibold tabular-nums" x-text="jumlahOverdue"></span> terlambat
                </span>
            </div>

            <span class="text-xs text-slate-400">
                Diperbarui <span x-text="diperbarui"></span>
            </span>
        </div>

        <div class="flex items-center gap-2">
            <x-btn type="button" variant="ghost" size="sm" icon="arrow-path" x-on:click="muat()">
                Muat Ulang
            </x-btn>

            @can('orders.view')
                <x-btn :href="route('orders.index')" variant="secondary" size="sm" icon="clipboard-document-list">
                    Semua Order
                </x-btn>
            @endcan
        </div>
    </div>

    {{-- Filter --}}
    <x-card :padding="false">
        <form method="GET" action="{{ route('production.index') }}" class="p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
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
                            placeholder="mis. WW-20261215 atau nama"
                            class="block w-full rounded-lg border border-slate-300 py-2 pl-10 pr-3 text-sm text-navy placeholder:text-slate-400 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                        >
                    </div>
                </div>

                <x-input name="from" label="Dari Tanggal" type="date" :value="$filter['from'] ?? null" />
                <x-input name="to" label="Sampai Tanggal" type="date" :value="$filter['to'] ?? null" />

                <div>
                    <label class="mb-1.5 block text-xs font-medium text-slate-600">Mode</label>
                    <label class="flex h-[38px] cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3">
                        <input type="checkbox" name="express" value="1" @checked(($filter['express'] ?? null) === '1') class="h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30">
                        <span class="text-sm text-slate-600">Express saja</span>
                    </label>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <x-btn type="submit" variant="primary" size="sm" icon="funnel">Terapkan Filter</x-btn>
                <x-btn :href="route('production.index')" variant="ghost" size="sm">Reset</x-btn>
            </div>
        </form>
    </x-card>

    {{-- ===================== TAB STATUS (mobile) ===================== --}}
    <div class="lg:hidden">
        <div class="flex gap-1.5 overflow-x-auto pb-1">
            <template x-for="kolom in kolomData" :key="'tab-' + kolom.status">
                <button
                    type="button"
                    x-on:click="tabAktif = kolom.status"
                    :class="tabAktif === kolom.status ? 'bg-navy text-white' : 'bg-surface text-slate-600 border border-slate-200'"
                    class="flex-shrink-0 rounded-lg px-3.5 py-2 text-xs font-medium transition-colors duration-150"
                >
                    <span x-text="kolom.label"></span>
                    <span class="ml-1.5 rounded-full px-1.5 py-0.5 text-[10px] tabular-nums"
                          :class="tabAktif === kolom.status ? 'bg-white/20' : 'bg-slate-100'"
                          x-text="kolom.order.length"></span>
                </button>
            </template>
        </div>
    </div>

    {{-- ===================== PAPAN KANBAN (desktop) ===================== --}}
    <div class="hidden gap-4 lg:grid lg:grid-cols-5">
        <template x-for="kolom in kolomData" :key="kolom.status">
            <div class="flex flex-col rounded-xl border border-slate-200 bg-slate-50/60">
                {{-- Kepala kolom --}}
                <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-3.5 py-3">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold text-navy" x-text="kolom.label"></span>
                    </div>
                    <span class="rounded-full bg-surface px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-600 ring-1 ring-inset ring-slate-200"
                          x-text="kolom.order.length"></span>
                </div>

                {{-- Kartu order --}}
                <div class="flex-1 space-y-2.5 overflow-y-auto p-2.5" style="max-height: calc(100vh - 22rem); min-height: 8rem;">
                    <template x-for="order in kolom.order" :key="order.id">
                        <div class="rounded-lg border border-slate-200 bg-surface p-3 shadow-soft transition-colors duration-150 hover:border-teal/40">
                            {{-- Invoice + badge --}}
                            <div class="flex items-start justify-between gap-2">
                                <a :href="order.detail_url" class="truncate font-mono text-xs font-semibold text-teal hover:underline" x-text="order.invoice_no"></a>

                                <template x-if="order.overdue">
                                    <span class="flex-shrink-0 rounded-full bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">Telat</span>
                                </template>
                            </div>

                            {{-- Pelanggan --}}
                            <p class="mt-1.5 truncate text-sm font-medium text-navy" x-text="order.pelanggan"></p>

                            {{-- Meta --}}
                            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500">
                                <span class="flex items-center gap-1">
                                    <x-icon name="rectangle-stack" class="h-3 w-3" />
                                    <span x-text="order.jumlah_item + ' item'"></span>
                                </span>

                                <template x-if="order.express">
                                    <span class="flex items-center gap-1 font-medium text-amber-600">
                                        <x-icon name="bolt" class="h-3 w-3" />
                                        Express
                                    </span>
                                </template>
                            </div>

                            <div class="mt-1.5 text-[11px] text-slate-400">
                                Masuk <span x-text="order.masuk"></span>
                            </div>

                            <div class="text-[11px]" :class="order.overdue ? 'font-medium text-rose-600' : 'text-slate-500'">
                                Estimasi <span x-text="order.estimasi"></span>
                            </div>

                            {{-- Tombol pindah status --}}
                            @can('orders.change_status')
                                <template x-if="order.aksi.length > 0">
                                    <div class="mt-2.5 flex flex-wrap gap-1.5 border-t border-slate-100 pt-2.5">
                                        <template x-for="aksi in order.aksi" :key="aksi.value">
                                            <button
                                                type="button"
                                                x-on:click="pindahStatus(order, aksi)"
                                                :disabled="memproses === order.id"
                                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-600 transition-colors duration-150 hover:border-teal hover:bg-teal-50 hover:text-teal disabled:opacity-50"
                                            >
                                                <span x-text="aksi.label"></span>
                                                <x-icon name="arrow-right" class="h-3 w-3" />
                                            </button>
                                        </template>
                                    </div>
                                </template>
                            @endcan
                        </div>
                    </template>

                    {{-- Kolom kosong --}}
                    <template x-if="kolom.order.length === 0">
                        <p class="px-2 py-6 text-center text-xs text-slate-400">Tidak ada order</p>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- ===================== DAFTAR VERTIKAL (mobile) ===================== --}}
    <div class="space-y-2.5 lg:hidden">
        <template x-for="kolom in kolomData.filter(k => k.status === tabAktif)" :key="'mobile-' + kolom.status">
            <div class="space-y-2.5">
                <template x-if="kolom.order.length === 0">
                    <x-card>
                        <p class="py-4 text-center text-sm text-slate-500">
                            Tidak ada order berstatus <span x-text="kolom.label"></span>.
                        </p>
                    </x-card>
                </template>

                <template x-for="order in kolom.order" :key="'m-' + order.id">
                    <x-card>
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a :href="order.detail_url" class="font-mono text-sm font-semibold text-teal hover:underline" x-text="order.invoice_no"></a>
                                <p class="mt-0.5 truncate text-sm text-navy" x-text="order.pelanggan"></p>
                            </div>

                            <div class="flex flex-shrink-0 flex-col items-end gap-1">
                                <template x-if="order.express">
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">Express</span>
                                </template>
                                <template x-if="order.overdue">
                                    <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">Terlambat</span>
                                </template>
                            </div>
                        </div>

                        <div class="mt-2.5 space-y-1 border-t border-slate-100 pt-2.5 text-xs">
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Jumlah item</span>
                                <span class="text-navy" x-text="order.jumlah_item + ' item'"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Masuk</span>
                                <span class="text-navy" x-text="order.masuk"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Estimasi</span>
                                <span :class="order.overdue ? 'font-medium text-rose-600' : 'text-navy'" x-text="order.estimasi"></span>
                            </div>
                        </div>

                        @can('orders.change_status')
                            <template x-if="order.aksi.length > 0">
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <template x-for="aksi in order.aksi" :key="'ma-' + aksi.value">
                                        <button
                                            type="button"
                                            x-on:click="pindahStatus(order, aksi)"
                                            :disabled="memproses === order.id"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-teal px-3 py-1.5 text-xs font-medium text-white transition-colors duration-150 hover:bg-teal-600 disabled:opacity-50"
                                        >
                                            <span x-text="aksi.label"></span>
                                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                        </button>
                                    </template>
                                </div>
                            </template>
                        @endcan
                    </x-card>
                </template>
            </div>
        </template>
    </div>
</div>

{{-- Form tersembunyi untuk mengirim perubahan status (POST biasa, bukan fetch,
     supaya redirect & flash message tetap bekerja). --}}
<form method="POST" x-ref="formStatus" class="hidden">
    @csrf
    <input type="hidden" name="status" x-ref="inputStatus">
</form>
@endsection

@push('scripts')
<script>
    function papanProduksi(config) {
        const pengaturan = config;

        return {
            kolomData: @js(collect($kolom)->map(fn ($k) => [
                'status' => $k['status']->value,
                'label' => $k['status']->label(),
                'order' => $k['order']->map(fn ($o) => [
                    'id' => $o->id,
                    'invoice_no' => $o->invoice_no,
                    'pelanggan' => $o->customer?->name ?? '-',
                    'jumlah_item' => $o->items->count(),
                    'express' => $o->express_flag,
                    'overdue' => $o->is_overdue,
                    'masuk' => tanggal_indo($o->order_date, withTime: false, withYear: false),
                    'estimasi' => tanggal_indo($o->estimated_done_at, withTime: false, withYear: false),
                    'detail_url' => route('orders.show', $o),
                    'aksi' => collect($o->status->transisiYangDiizinkan())->map(fn ($s) => [
                        'value' => $s->value,
                        'label' => $s->label(),
                    ])->values(),
                ])->values(),
            ])->values()),

            tabAktif: '{{ $kolom[0]['status']->value }}',
            jumlahAktif: {{ $jumlahAktif }},
            jumlahOverdue: {{ $jumlahOverdue }},
            diperbarui: '{{ now()->format('H:i:s') }}',
            memuat: false,
            memproses: null,
            timer: null,

            mulai() {
                // Auto-refresh tiap 30 detik supaya layar produksi selalu terbaru
                // tanpa reload manual.
                this.timer = setInterval(() => this.muat(), 30000);

                // Hentikan polling saat tab tidak aktif — hemat resource.
                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) {
                        clearInterval(this.timer);
                    } else {
                        this.muat();
                        this.timer = setInterval(() => this.muat(), 30000);
                    }
                });
            },

            async muat() {
                if (this.memuat) return;

                this.memuat = true;

                try {
                    const respons = await fetch(pengaturan.dataUrl, {
                        headers: { 'Accept': 'application/json' },
                    });

                    if (!respons.ok) return;

                    const data = await respons.json();

                    this.kolomData = data.kolom.map(kolom => ({
                        status: kolom.status,
                        label: kolom.label,
                        order: kolom.order,
                    }));

                    this.jumlahAktif = data.jumlah_aktif;
                    this.jumlahOverdue = data.jumlah_overdue;
                    this.diperbarui = data.diperbarui_pada;

                    // Jaga tab mobile tetap pada status yang valid.
                    if (!this.kolomData.some(k => k.status === this.tabAktif)) {
                        this.tabAktif = this.kolomData[0]?.status ?? '';
                    }
                } catch (error) {
                    // Diamkan — percobaan berikutnya 30 detik lagi.
                } finally {
                    this.memuat = false;
                }
            },

            pindahStatus(order, aksi) {
                // Pembatalan butuh alasan, jadi arahkan ke halaman detail.
                if (aksi.value === 'dibatalkan') {
                    window.location.href = order.detail_url;
                    return;
                }

                this.memproses = order.id;

                const form = this.$refs.formStatus;
                form.action = pengaturan.statusUrlTemplate.replace('ID_PLACEHOLDER', order.id);
                this.$refs.inputStatus.value = aksi.value;
                form.submit();
            },
        };
    }
</script>
@endpush
