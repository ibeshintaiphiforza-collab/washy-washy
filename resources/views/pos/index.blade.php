@extends('layouts.app')

@section('content')
<div
    x-data="pos({
        taxPercent: {{ $taxPercent }},
        allowPartial: {{ $allowPartial ? 'true' : 'false' }},
        cariUrl: '{{ route('pos.cari-pelanggan') }}',
        pelangganUrl: '{{ route('pos.pelanggan.store') }}',
        csrf: '{{ csrf_token() }}',
        layanan: @js($semuaLayanan),
    })"
    x-cloak
    class="space-y-5"
>
    {{-- ============ BARIS ATAS: pemilih pelanggan & pencarian layanan ============ --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

        {{-- Pencarian layanan --}}
        <div class="lg:col-span-2">
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <x-icon name="magnifying-glass" class="h-5 w-5" />
                </span>
                <input
                    type="search"
                    x-model="cariLayanan"
                    placeholder="Cari layanan cepat… (mis. cuci setrika)"
                    class="block w-full rounded-xl border border-slate-300 py-3 pl-11 pr-4 text-sm text-navy placeholder:text-slate-400 shadow-soft transition-colors duration-150 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                    aria-label="Cari layanan"
                >
            </div>
        </div>

        {{-- Pemilih pelanggan --}}
        <div class="relative" x-on:click.outside="daftarPelangganTerbuka = false">
            <template x-if="pelanggan">
                <div class="flex items-center gap-3 rounded-xl border border-teal/30 bg-teal-50 px-4 py-2.5">
                    <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-teal text-xs font-semibold text-white"
                          x-text="inisial(pelanggan.name)"></span>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-navy" x-text="pelanggan.name"></p>
                        <p class="truncate text-xs text-slate-500">
                            <span x-text="pelanggan.phone"></span>
                            &middot; <span x-text="pelanggan.total_orders"></span> order
                        </p>
                    </div>

                    <button type="button" x-on:click="pelanggan = null" class="flex-shrink-0 rounded-lg p-1 text-slate-400 hover:bg-white hover:text-navy" aria-label="Ganti pelanggan">
                        <x-icon name="x-mark" class="h-4 w-4" />
                    </button>
                </div>
            </template>

            <template x-if="!pelanggan">
                <div>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <x-icon name="user" class="h-5 w-5" />
                        </span>
                        <input
                            type="text"
                            x-model="cariPelanggan"
                            x-on:input.debounce.300ms="cariPelangganApi()"
                            x-on:focus="cariPelangganApi()"
                            placeholder="Cari pelanggan (nama / nomor HP)…"
                            class="block w-full rounded-xl border border-slate-300 py-3 pl-11 pr-4 text-sm text-navy placeholder:text-slate-400 shadow-soft transition-colors duration-150 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                            aria-label="Cari pelanggan"
                        >
                    </div>

                    {{-- Hasil pencarian --}}
                    <div
                        x-show="daftarPelangganTerbuka"
                        x-transition
                        class="absolute z-20 mt-2 max-h-72 w-full overflow-y-auto rounded-xl border border-slate-200 bg-surface shadow-md"
                    >
                        <template x-if="memuatPelanggan">
                            <p class="px-4 py-3 text-xs text-slate-500">Mencari…</p>
                        </template>

                        <template x-if="!memuatPelanggan && hasilPelanggan.length === 0">
                            <div class="px-4 py-3">
                                <p class="text-xs text-slate-500" x-text="cariPelanggan.length < 2 ? 'Ketik minimal 2 huruf untuk mencari.' : 'Pelanggan tidak ditemukan.'"></p>

                                <button
                                    type="button"
                                    x-on:click="bukaModalPelanggan()"
                                    class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-teal px-3 py-1.5 text-xs font-medium text-teal transition-colors duration-150 hover:bg-teal-50"
                                >
                                    <x-icon name="plus" class="h-3.5 w-3.5" />
                                    Pelanggan Baru
                                </button>
                            </div>
                        </template>

                        <template x-for="p in hasilPelanggan" :key="p.id">
                            <button
                                type="button"
                                x-on:click="pilihPelanggan(p)"
                                class="flex w-full items-center gap-3 border-b border-slate-100 px-4 py-2.5 text-left transition-colors duration-150 last:border-0 hover:bg-slate-50"
                            >
                                <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-navy text-xs font-semibold text-white" x-text="inisial(p.name)"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-navy" x-text="p.name"></span>
                                    <span class="block truncate text-xs text-slate-500">
                                        <span x-text="p.phone"></span> &middot; <span x-text="p.code"></span>
                                    </span>
                                </span>
                                <span class="flex-shrink-0 text-xs text-slate-400" x-text="p.total_orders + ' order'"></span>
                            </button>
                        </template>

                        <template x-if="hasilPelanggan.length > 0">
                            <button
                                type="button"
                                x-on:click="bukaModalPelanggan()"
                                class="flex w-full items-center gap-2 border-t border-slate-200 px-4 py-2.5 text-left text-xs font-medium text-teal transition-colors duration-150 hover:bg-teal-50"
                            >
                                <x-icon name="plus" class="h-3.5 w-3.5" />
                                Tambah pelanggan baru
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- ============ LAYOUT DUA KOLOM ============ --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-5">

        {{-- ================= KIRI: grid layanan (60%) ================= --}}
        <div class="lg:col-span-3">
            <x-card :padding="false">
                {{-- Tab kategori --}}
                <div class="border-b border-slate-200 px-4 pt-4">
                    <div class="flex gap-1.5 overflow-x-auto pb-3">
                        <button
                            type="button"
                            x-on:click="kategoriAktif = null"
                            :class="kategoriAktif === null ? 'bg-navy text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="flex-shrink-0 rounded-lg px-3.5 py-1.5 text-xs font-medium transition-colors duration-150"
                        >
                            Semua
                        </button>

                        @foreach ($kategori as $kat)
                            <button
                                type="button"
                                x-on:click="kategoriAktif = {{ $kat->id }}"
                                :class="kategoriAktif === {{ $kat->id }} ? 'bg-navy text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                class="flex-shrink-0 rounded-lg px-3.5 py-1.5 text-xs font-medium transition-colors duration-150"
                            >
                                {{ $kat->name }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Grid kartu layanan --}}
                <div class="max-h-[calc(100vh-20rem)] overflow-y-auto p-4">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <template x-for="s in layananTampil" :key="s.id">
                            <button
                                type="button"
                                x-on:click="tambahItem(s)"
                                class="group flex flex-col rounded-xl border border-slate-200 bg-surface p-3.5 text-left shadow-soft transition-colors duration-150 hover:border-teal hover:bg-teal-50/40 focus:outline-none focus:ring-2 focus:ring-teal/30"
                            >
                                <span class="flex items-start justify-between gap-2">
                                    <span class="text-sm font-medium leading-snug text-navy" x-text="s.nama"></span>
                                    <template x-if="s.express">
                                        <span class="flex-shrink-0 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700 ring-1 ring-inset ring-amber-600/20">Express</span>
                                    </template>
                                </span>

                                <span class="mt-2 block text-base font-semibold tabular-nums text-teal">
                                    Rp <span x-text="s.harga.toLocaleString('id-ID')"></span>
                                </span>

                                <span class="mt-0.5 block text-xs text-slate-500">
                                    per <span x-text="s.satuan"></span>
                                    <template x-if="s.min_qty > 1">
                                        <span> &middot; min <span x-text="s.min_qty"></span></span>
                                    </template>
                                </span>
                            </button>
                        </template>
                    </div>

                    {{-- State kosong saat filter tidak menemukan apa pun --}}
                    <div x-show="layananTampil.length === 0" class="py-10 text-center">
                        <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                            <x-icon name="magnifying-glass" class="h-6 w-6" />
                        </span>
                        <p class="text-sm font-medium text-navy">Layanan tidak ditemukan</p>
                        <p class="mt-1 text-xs text-slate-500">Coba kata kunci lain atau pilih kategori berbeda.</p>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- ================= KANAN: keranjang (40%) ================= --}}
        <div class="lg:col-span-2">
            <div class="lg:sticky lg:top-24">
                <x-card :padding="false">
                    <x-slot:header>
                        <h3 class="flex items-center gap-2 text-base font-semibold text-navy">
                            <x-icon name="shopping-cart" class="h-4 w-4 text-teal" />
                            Keranjang
                            <span class="rounded-full bg-teal-50 px-2 py-0.5 text-xs font-semibold text-teal" x-text="items.length"></span>
                        </h3>
                    </x-slot:header>

                    {{-- Daftar item --}}
                    <div class="max-h-80 overflow-y-auto">
                        <template x-if="items.length === 0">
                            <div class="px-5 py-10 text-center">
                                <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                                    <x-icon name="shopping-cart" class="h-6 w-6" />
                                </span>
                                <p class="text-sm font-medium text-navy">Keranjang masih kosong</p>
                                <p class="mt-1 text-xs text-slate-500">Klik kartu layanan di sebelah kiri untuk menambah.</p>
                            </div>
                        </template>

                        <template x-for="(item, index) in items" :key="item.service_id">
                            <div class="border-b border-slate-100 px-4 py-3 last:border-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium leading-snug text-navy" x-text="item.service_name"></p>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            Rp <span x-text="hargaSatuan(item).toLocaleString('id-ID')"></span> / <span x-text="item.unit"></span>
                                        </p>
                                    </div>

                                    <button
                                        type="button"
                                        x-on:click="hapusItem(index)"
                                        class="flex-shrink-0 rounded-lg p-1 text-slate-400 transition-colors duration-150 hover:bg-rose-50 hover:text-rose-600"
                                        aria-label="Hapus item"
                                    >
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>

                                <div class="mt-2.5 flex items-center justify-between gap-3">
                                    {{-- Kontrol qty --}}
                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            x-on:click="kurangiQty(index)"
                                            class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-300 text-slate-600 transition-colors duration-150 hover:border-teal hover:text-teal"
                                            aria-label="Kurangi jumlah"
                                        >
                                            <x-icon name="minus" class="h-3.5 w-3.5" />
                                        </button>

                                        <input
                                            type="number"
                                            x-model.number="item.qty"
                                            x-on:change="perbaikiQty(index)"
                                            :step="item.desimal ? 0.5 : 1"
                                            :min="item.min_qty"
                                            class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-center text-sm tabular-nums text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                                            :aria-label="'Jumlah ' + item.service_name"
                                        >

                                        <button
                                            type="button"
                                            x-on:click="tambahQty(index)"
                                            class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-300 text-slate-600 transition-colors duration-150 hover:border-teal hover:text-teal"
                                            aria-label="Tambah jumlah"
                                        >
                                            <x-icon name="plus" class="h-3.5 w-3.5" />
                                        </button>

                                        <span class="ml-1 text-xs text-slate-400" x-text="item.unit"></span>
                                    </div>

                                    <span class="text-sm font-semibold tabular-nums text-navy">
                                        Rp <span x-text="subtotalItem(item).toLocaleString('id-ID')"></span>
                                    </span>
                                </div>

                                {{-- Peringatan min_qty, dicek juga di server --}}
                                <p
                                    x-show="item.qty < item.min_qty"
                                    class="mt-1.5 flex items-center gap-1 text-xs text-rose-600"
                                >
                                    <x-icon name="exclamation-circle" class="h-3.5 w-3.5" />
                                    Minimal <span x-text="item.min_qty"></span> <span x-text="item.unit"></span>.
                                </p>
                            </div>
                        </template>
                    </div>

                    {{-- ============ Ringkasan & pengaturan ============ --}}
                    <div class="border-t border-slate-200 bg-slate-50/60 p-4 space-y-3.5">

                        {{-- Toggle express --}}
                        <label class="flex cursor-pointer items-center justify-between gap-3">
                            <span class="flex items-center gap-2">
                                <x-icon name="bolt" class="h-4 w-4 text-amber-500" />
                                <span class="text-sm text-slate-700">Layanan Express</span>
                            </span>
                            <input
                                type="checkbox"
                                x-model="express"
                                class="h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
                            >
                        </label>

                        {{-- Diskon --}}
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-slate-600">Diskon</label>
                            <div class="flex gap-2">
                                <div class="flex flex-1 overflow-hidden rounded-lg border border-slate-300">
                                    <button
                                        type="button"
                                        x-on:click="modeDiskon = 'nominal'"
                                        :class="modeDiskon === 'nominal' ? 'bg-navy text-white' : 'bg-surface text-slate-600'"
                                        class="flex-1 px-2 py-1.5 text-xs font-medium transition-colors duration-150"
                                    >
                                        Nominal
                                    </button>
                                    <button
                                        type="button"
                                        x-on:click="modeDiskon = 'persen'"
                                        :class="modeDiskon === 'persen' ? 'bg-navy text-white' : 'bg-surface text-slate-600'"
                                        class="flex-1 px-2 py-1.5 text-xs font-medium transition-colors duration-150"
                                    >
                                        Persen
                                    </button>
                                </div>

                                <template x-if="modeDiskon === 'nominal'">
                                    <input
                                        type="number"
                                        min="0"
                                        x-model.number="diskonNominal"
                                        placeholder="0"
                                        class="w-28 rounded-lg border border-slate-300 px-2.5 py-1.5 text-right text-sm tabular-nums text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                                        aria-label="Nominal diskon"
                                    >
                                </template>

                                <template x-if="modeDiskon === 'persen'">
                                    <input
                                        type="number"
                                        min="0"
                                        max="100"
                                        x-model.number="diskonPersen"
                                        placeholder="0"
                                        class="w-28 rounded-lg border border-slate-300 px-2.5 py-1.5 text-right text-sm tabular-nums text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                                        aria-label="Persen diskon"
                                    >
                                </template>
                            </div>
                        </div>

                        {{-- Catatan --}}
                        <div>
                            <label for="catatan" class="mb-1.5 block text-xs font-medium text-slate-600">Catatan Order</label>
                            <textarea
                                id="catatan"
                                x-model="catatan"
                                rows="2"
                                placeholder="mis. pisahkan pakaian putih"
                                class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-navy placeholder:text-slate-400 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                            ></textarea>
                        </div>

                        {{-- Rincian biaya --}}
                        <dl class="space-y-1.5 border-t border-slate-200 pt-3.5 text-sm">
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-600">Subtotal</dt>
                                <dd class="tabular-nums text-navy">Rp <span x-text="subtotal.toLocaleString('id-ID')"></span></dd>
                            </div>

                            <div x-show="nilaiDiskon > 0" class="flex items-center justify-between">
                                <dt class="text-slate-600">Diskon</dt>
                                <dd class="tabular-nums text-rose-600">− Rp <span x-text="nilaiDiskon.toLocaleString('id-ID')"></span></dd>
                            </div>

                            <div x-show="pajak > 0" class="flex items-center justify-between">
                                <dt class="text-slate-600">Pajak ({{ rtrim(rtrim(number_format($taxPercent, 2, ',', '.'), '0'), ',') }}%)</dt>
                                <dd class="tabular-nums text-navy">Rp <span x-text="pajak.toLocaleString('id-ID')"></span></dd>
                            </div>

                            <div class="flex items-center justify-between border-t border-slate-200 pt-2.5">
                                <dt class="text-base font-semibold text-navy">Total</dt>
                                <dd class="text-xl font-semibold tabular-nums text-teal">
                                    Rp <span x-text="total.toLocaleString('id-ID')"></span>
                                </dd>
                            </div>
                        </dl>

                        {{-- Estimasi selesai --}}
                        <div class="flex items-start gap-2 rounded-lg bg-teal-50 px-3 py-2">
                            <x-icon name="clock" class="mt-0.5 h-4 w-4 flex-shrink-0 text-teal" />
                            <p class="text-xs text-slate-700">
                                Estimasi selesai:
                                <span class="font-semibold text-navy" x-text="estimasiTeks"></span>
                            </p>
                        </div>

                        {{-- Tombol aksi --}}
                        <div class="space-y-2 pt-1">
                            <x-btn
                                type="button"
                                variant="primary"
                                size="lg"
                                full
                                icon="banknotes"
                                x-bind:disabled="!bolehSimpan"
                                x-on:click="bukaModalBayar()"
                            >
                                Simpan &amp; Bayar
                            </x-btn>

                            <x-btn
                                type="button"
                                variant="secondary"
                                full
                                icon="document-text"
                                x-bind:disabled="!bolehSimpan"
                                x-on:click="simpanTanpaBayar()"
                            >
                                Simpan Tanpa Bayar
                            </x-btn>
                        </div>

                        {{-- Petunjuk kalau belum bisa simpan --}}
                        <p x-show="!bolehSimpan" class="flex items-start gap-1.5 text-xs text-amber-700">
                            <x-icon name="exclamation-triangle" class="mt-px h-3.5 w-3.5 flex-shrink-0" />
                            <span x-text="alasanTidakBisaSimpan"></span>
                        </p>
                    </div>
                </x-card>
            </div>
        </div>
    </div>

    {{-- ============ FORM TERSEMBUNYI: dikirim ke server ============ --}}
    <form method="POST" action="{{ route('pos.store') }}" x-ref="formOrder" class="hidden">
        @csrf
        <input type="hidden" name="customer_id" :value="pelanggan?.id ?? ''">
        <input type="hidden" name="express_flag" :value="express ? 1 : 0">
        <input type="hidden" name="discount_amount" :value="modeDiskon === 'nominal' ? (diskonNominal || 0) : 0">
        <input type="hidden" name="discount_percent" :value="modeDiskon === 'persen' ? (diskonPersen || 0) : 0">
        <input type="hidden" name="notes" :value="catatan">

        {{-- Item keranjang: nama field mengikuti aturan validasi items.* --}}
        <template x-for="(item, index) in items" :key="'field-' + item.service_id">
            <span>
                <input type="hidden" :name="`items[${index}][service_id]`" :value="item.service_id">
                <input type="hidden" :name="`items[${index}][qty]`" :value="item.qty">
            </span>
        </template>

        {{-- Data pembayaran, diisi saat konfirmasi modal --}}
        <input type="hidden" name="payment[method]" :value="bayar.method">
        <input type="hidden" name="payment[amount]" :value="bayar.amount">
        <input type="hidden" name="payment[reference]" :value="bayar.reference">
    </form>

    {{-- ============ MODAL: pembayaran ============ --}}
    <x-modal name="bayar" title="Pembayaran" subtitle="Pilih metode dan masukkan nominal yang diterima.">
        <div class="space-y-4">
            {{-- Total tagihan --}}
            <div class="rounded-xl bg-navy px-4 py-3.5">
                <p class="text-xs text-white/60">Total Tagihan</p>
                <p class="mt-0.5 text-2xl font-semibold tabular-nums text-white">
                    Rp <span x-text="total.toLocaleString('id-ID')"></span>
                </p>
                <p class="mt-0.5 text-xs text-white/60" x-text="pelanggan ? pelanggan.name : 'Belum pilih pelanggan'"></p>
            </div>

            {{-- Metode pembayaran --}}
            <div>
                <label class="mb-2 block text-sm font-medium text-navy">Metode Pembayaran</label>
                <div class="grid grid-cols-2 gap-2">
                    @foreach ([
                        ['cash', 'Tunai', 'banknotes'],
                        ['transfer', 'Transfer', 'building-storefront'],
                        ['qris', 'QRIS', 'qr-code'],
                        ['ewallet', 'E-Wallet', 'wallet'],
                    ] as [$nilai, $label, $ikon])
                        <button
                            type="button"
                            x-on:click="bayar.method = '{{ $nilai }}'; bayar.reference = ''"
                            :class="bayar.method === '{{ $nilai }}' ? 'border-teal bg-teal-50 text-teal' : 'border-slate-300 bg-surface text-slate-600 hover:border-slate-400'"
                            class="flex items-center gap-2.5 rounded-lg border px-3.5 py-2.5 text-sm font-medium transition-colors duration-150"
                        >
                            <x-icon name="{{ $ikon }}" class="h-4 w-4" />
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Nominal bayar --}}
            <div>
                <label for="nominal-bayar" class="mb-1.5 block text-sm font-medium text-navy">Nominal Diterima</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">Rp</span>
                    <input
                        type="number"
                        id="nominal-bayar"
                        min="0"
                        x-model.number="bayar.amount"
                        class="block w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-3 text-right text-lg font-semibold tabular-nums text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                    >
                </div>

                {{-- Tombol nominal cepat untuk tunai --}}
                <div x-show="bayar.method === 'cash'" class="mt-2 flex flex-wrap gap-1.5">
                    <template x-for="nominal in [total, Math.ceil(total / 10000) * 10000, Math.ceil(total / 50000) * 50000, Math.ceil(total / 100000) * 100000]" :key="nominal">
                        <button
                            type="button"
                            x-on:click="bayar.amount = nominal"
                            class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs tabular-nums text-slate-600 transition-colors duration-150 hover:border-teal hover:text-teal"
                            x-text="'Rp ' + nominal.toLocaleString('id-ID')"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Nomor referensi untuk non-tunai --}}
            <div x-show="bayar.method !== 'cash'">
                <label for="referensi" class="mb-1.5 block text-sm font-medium text-navy">
                    Nomor Referensi <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="referensi"
                    x-model="bayar.reference"
                    placeholder="mis. TRF-20261215-001"
                    class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-navy placeholder:text-slate-400 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                >
            </div>

            {{-- Kembalian (live) --}}
            <div x-show="bayar.method === 'cash'" class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                <span class="text-sm text-slate-600">Kembalian</span>
                <span class="text-lg font-semibold tabular-nums" :class="kembalian < 0 ? 'text-rose-600' : 'text-emerald-600'">
                    Rp <span x-text="kembalian.toLocaleString('id-ID')"></span>
                </span>
            </div>

            {{-- Peringatan nominal kurang --}}
            <p x-show="kembalian < 0" class="flex items-start gap-1.5 text-xs text-rose-600">
                <x-icon name="exclamation-circle" class="mt-px h-3.5 w-3.5 flex-shrink-0" />
                <span>
                    Nominal kurang Rp <span x-text="Math.abs(kembalian).toLocaleString('id-ID')"></span>.
                    @if ($allowPartial)
                        Simpan sebagai pembayaran sebagian (DP).
                    @else
                        Pembayaran sebagian tidak diizinkan di outlet ini.
                    @endif
                </span>
            </p>

            {{-- Peringatan referensi kosong --}}
            <p x-show="bayar.method !== 'cash' && !bayar.reference" class="flex items-start gap-1.5 text-xs text-amber-700">
                <x-icon name="exclamation-triangle" class="mt-px h-3.5 w-3.5 flex-shrink-0" />
                <span>Nomor referensi wajib diisi untuk metode ini.</span>
            </p>
        </div>

        <x-slot:footer>
            <x-btn type="button" variant="ghost" x-on:click="$dispatch('tutup-modal')">Batal</x-btn>
            <x-btn
                type="button"
                variant="primary"
                icon="check-circle"
                x-bind:disabled="!bolehBayar"
                x-on:click="konfirmasiBayar()"
            >
                Konfirmasi Pembayaran
            </x-btn>
        </x-slot:footer>
    </x-modal>

    {{-- ============ MODAL: pelanggan baru ============ --}}
    <x-modal name="pelanggan-baru" title="Pelanggan Baru" subtitle="Nama dan nomor HP wajib diisi.">
        <div class="space-y-4">
            <div>
                <label for="pelanggan-nama" class="mb-1.5 block text-sm font-medium text-navy">
                    Nama Pelanggan <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="pelanggan-nama"
                    x-model="pelangganBaru.name"
                    class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                >
            </div>

            <div>
                <label for="pelanggan-hp" class="mb-1.5 block text-sm font-medium text-navy">
                    Nomor HP <span class="text-rose-500">*</span>
                </label>
                <input
                    type="tel"
                    id="pelanggan-hp"
                    x-model="pelangganBaru.phone"
                    placeholder="081234567890"
                    class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-navy placeholder:text-slate-400 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                >
                <p class="mt-1.5 text-xs text-slate-500">Nomor HP yang sudah terdaftar akan ditolak.</p>
            </div>

            <div>
                <label for="pelanggan-alamat" class="mb-1.5 block text-sm font-medium text-navy">Alamat</label>
                <textarea
                    id="pelanggan-alamat"
                    x-model="pelangganBaru.address"
                    rows="2"
                    class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                ></textarea>
            </div>

            {{-- Pesan error dari server --}}
            <p x-show="pelangganBaruError" class="flex items-start gap-1.5 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">
                <x-icon name="exclamation-circle" class="mt-px h-3.5 w-3.5 flex-shrink-0" />
                <span x-text="pelangganBaruError"></span>
            </p>
        </div>

        <x-slot:footer>
            <x-btn type="button" variant="ghost" x-on:click="$dispatch('tutup-modal')">Batal</x-btn>
            <x-btn
                type="button"
                variant="primary"
                icon="plus"
                x-bind:disabled="!pelangganBaru.name || !pelangganBaru.phone || menyimpanPelanggan"
                x-on:click="simpanPelanggan()"
            >
                <span x-text="menyimpanPelanggan ? 'Menyimpan…' : 'Simpan Pelanggan'"></span>
            </x-btn>
        </x-slot:footer>
    </x-modal>
</div>
@endsection

@push('scripts')
<script>
    function pos(config) {
        // Parameter di-rename dulu supaya tidak bentrok dengan properti
        // `config` pada objek yang dikembalikan Alpine.
        const pengaturan = config;

        return {
            // ---------------------------------------------------------- state
            cariLayanan: '',
            kategoriAktif: null,

            cariPelanggan: '',
            hasilPelanggan: [],
            daftarPelangganTerbuka: false,
            memuatPelanggan: false,
            pelanggan: null,

            items: [],
            express: false,

            modeDiskon: 'nominal',
            diskonNominal: 0,
            diskonPersen: 0,

            catatan: '',

            bayar: { method: 'cash', amount: 0, reference: '' },

            pelangganBaru: { name: '', phone: '', address: '' },
            pelangganBaruError: '',
            menyimpanPelanggan: false,

            // Data layanan aktif, dikirim dari server sebagai JSON.
            layanan: pengaturan.layanan || [],

            config: pengaturan,

            // -------------------------------------------------------- computed
            get layananTampil() {
                const kata = (this.cariLayanan || '').toLowerCase().trim();

                return this.layanan.filter(item =>
                    (this.kategoriAktif === null || item.kategori_id === this.kategoriAktif)
                    && (kata === '' || item.nama.toLowerCase().includes(kata)),
                );
            },

            get subtotal() {
                return this.items.reduce((total, item) => total + this.subtotalItem(item), 0);
            },

            get nilaiDiskon() {
                if (this.modeDiskon === 'persen') {
                    return Math.min(Math.round(this.subtotal * (this.diskonPersen || 0) / 100), this.subtotal);
                }
                return Math.min(this.diskonNominal || 0, this.subtotal);
            },

            get pajak() {
                return Math.round((this.subtotal - this.nilaiDiskon) * this.config.taxPercent / 100);
            },

            get total() {
                return Math.max(0, this.subtotal - this.nilaiDiskon + this.pajak);
            },

            get kembalian() {
                return Math.round((this.bayar.amount || 0) - this.total);
            },

            // Estimasi selesai = waktu sekarang + durasi layanan terlama.
            get estimasiTeks() {
                if (this.items.length === 0) return '—';

                const durasiTerlama = Math.max(...this.items.map(i => i.durasi));
                const selesai = new Date(Date.now() + durasiTerlama * 3600 * 1000);

                return selesai.toLocaleDateString('id-ID', {
                    day: 'numeric', month: 'short', year: 'numeric',
                }) + ', ' + selesai.toLocaleTimeString('id-ID', {
                    hour: '2-digit', minute: '2-digit',
                });
            },

            get alasanTidakBisaSimpan() {
                if (this.items.length === 0) return 'Tambahkan minimal satu layanan ke keranjang.';
                if (!this.pelanggan) return 'Pilih pelanggan terlebih dahulu.';
                if (this.items.some(i => i.qty < i.min_qty)) return 'Ada layanan yang jumlahnya di bawah minimum.';
                return '';
            },

            get bolehSimpan() {
                return this.alasanTidakBisaSimpan === '';
            },

            get bolehBayar() {
                if (this.bayar.method !== 'cash' && !this.bayar.reference) return false;
                if ((this.bayar.amount || 0) <= 0) return false;

                // Tunai boleh lebih (kembalian). Non-tunai harus tepat, kecuali
                // outlet mengizinkan pembayaran sebagian.
                if (this.bayar.method !== 'cash') {
                    if (this.config.allowPartial) return this.bayar.amount <= this.total + 1;
                    return Math.abs(this.bayar.amount - this.total) < 1;
                }

                if (!this.config.allowPartial && this.bayar.amount < this.total) return false;

                return true;
            },

            // ---------------------------------------------------------- helper
            inisial(nama) {
                return (nama || '?').split(/\s+/).slice(0, 2).map(k => k[0]).join('').toUpperCase();
            },

            hargaSatuan(item) {
                return this.express && item.harga_express ? item.harga_express : item.harga;
            },

            subtotalItem(item) {
                return Math.round(this.hargaSatuan(item) * (item.qty || 0));
            },

            // ------------------------------------------------------ keranjang
            tambahItem(layanan) {
                const ada = this.items.find(i => i.service_id === layanan.id);

                if (ada) {
                    ada.qty = this.bulatkan(ada.qty + (ada.desimal ? 0.5 : 1), ada.desimal);
                    return;
                }

                this.items.push({
                    service_id: layanan.id,
                    service_name: layanan.nama,
                    unit: layanan.satuan,
                    harga: layanan.harga,
                    harga_express: layanan.harga_express,
                    min_qty: layanan.min_qty,
                    desimal: layanan.desimal,
                    durasi: layanan.durasi,
                    qty: layanan.min_qty,
                });
            },

            hapusItem(index) {
                this.items.splice(index, 1);
            },

            tambahQty(index) {
                const item = this.items[index];
                item.qty = this.bulatkan(item.qty + (item.desimal ? 0.5 : 1), item.desimal);
            },

            kurangiQty(index) {
                const item = this.items[index];
                const langkah = item.desimal ? 0.5 : 1;
                item.qty = this.bulatkan(Math.max(item.min_qty, item.qty - langkah), item.desimal);
            },

            perbaikiQty(index) {
                const item = this.items[index];

                if (!item.desimal) item.qty = Math.round(item.qty || 0);
                if (item.qty < item.min_qty) item.qty = item.min_qty;
            },

            bulatkan(nilai, desimal) {
                return desimal ? Math.round(nilai * 100) / 100 : Math.round(nilai);
            },

            // ------------------------------------------------ cari pelanggan
            async cariPelangganApi() {
                if (this.cariPelanggan.length < 2) {
                    this.hasilPelanggan = [];
                    this.daftarPelangganTerbuka = true;
                    return;
                }

                this.memuatPelanggan = true;
                this.daftarPelangganTerbuka = true;

                try {
                    const respons = await fetch(
                        this.config.cariUrl + '?q=' + encodeURIComponent(this.cariPelanggan),
                        { headers: { 'Accept': 'application/json' } },
                    );
                    const data = await respons.json();
                    this.hasilPelanggan = data.data || [];
                } catch (error) {
                    this.hasilPelanggan = [];
                } finally {
                    this.memuatPelanggan = false;
                }
            },

            pilihPelanggan(p) {
                this.pelanggan = p;
                this.daftarPelangganTerbuka = false;
                this.cariPelanggan = '';
                this.hasilPelanggan = [];
            },

            bukaModalPelanggan() {
                // Prefill nama dari kata kunci yang sudah diketik kasir.
                if (this.cariPelanggan.length >= 3 && !/\d/.test(this.cariPelanggan)) {
                    this.pelangganBaru.name = this.cariPelanggan;
                }

                this.pelangganBaruError = '';
                this.$dispatch('buka-modal', 'pelanggan-baru');
            },

            async simpanPelanggan() {
                this.menyimpanPelanggan = true;
                this.pelangganBaruError = '';

                try {
                    const respons = await fetch(this.config.pelangganUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.config.csrf,
                        },
                        body: JSON.stringify(this.pelangganBaru),
                    });

                    const data = await respons.json();

                    if (!respons.ok) {
                        // Nomor HP duplikat: server mengirim data pelanggan lama,
                        // langsung pakai saja supaya kasir tidak mengetik ulang.
                        if (data.customer) {
                            this.pilihPelanggan(data.customer);
                            this.$dispatch('tutup-modal');
                            this.pelangganBaru = { name: '', phone: '', address: '' };
                            return;
                        }

                        this.pelangganBaruError = data.message
                            || Object.values(data.errors || {})[0]?.[0]
                            || 'Gagal menyimpan pelanggan.';
                        return;
                    }

                    this.pilihPelanggan(data.customer);
                    this.$dispatch('tutup-modal');
                    this.pelangganBaru = { name: '', phone: '', address: '' };
                } catch (error) {
                    this.pelangganBaruError = 'Tidak bisa menghubungi server. Coba lagi.';
                } finally {
                    this.menyimpanPelanggan = false;
                }
            },

            // ------------------------------------------------------ pembayaran
            bukaModalBayar() {
                this.bayar.amount = this.total;
                this.bayar.reference = '';
                this.$dispatch('buka-modal', 'bayar');
            },

            konfirmasiBayar() {
                if (!this.bolehBayar) return;

                // Isi field tersembunyi lalu submit form.
                this.$nextTick(() => this.$refs.formOrder.submit());
            },

            simpanTanpaBayar() {
                this.bayar = { method: 'cash', amount: '', reference: '' };
                this.$nextTick(() => this.$refs.formOrder.submit());
            },
        };
    }
</script>
@endpush
