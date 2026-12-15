@extends('layouts.app')

@section('content')
<div
    x-data="editOrder({
        itemsAwal: @js($order->items->map(fn ($i) => [
            'service_id' => $i->service_id,
            'service_name' => $i->service_name,
            'unit' => $i->unit,
            'price' => (float) $i->price,
            'qty' => (float) $i->qty,
            'min_qty' => (float) ($i->service?->min_qty ?? 1),
            'desimal' => $i->unit === 'kg',
            'durasi' => (int) ($i->service?->duration_hours ?? 48),
        ])),
        layanan: @js($semuaLayanan),
        expressAwal: {{ $order->express_flag ? 'true' : 'false' }},
        pelangganAwal: {{ $order->customer_id }},
        diskonAwal: {{ (float) $order->discount_amount }},
        diskonPersenAwal: {{ (float) $order->discount_percent }},
        catatanAwal: @js($order->notes ?? ''),
    })"
    x-cloak
    class="space-y-5"
>
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        {{-- ===================== KIRI: pilih layanan ===================== --}}
        <div class="space-y-5 lg:col-span-2">
            <x-card title="Ubah Layanan" subtitle="Klik layanan untuk menambah atau mengubah jumlahnya." :padding="false">
                {{-- Pencarian --}}
                <div class="border-b border-slate-200 p-4">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <x-icon name="magnifying-glass" class="h-4 w-4" />
                        </span>
                        <input
                            type="search"
                            x-model="cari"
                            placeholder="Cari layanan…"
                            class="block w-full rounded-lg border border-slate-300 py-2 pl-10 pr-3 text-sm text-navy placeholder:text-slate-400 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                        >
                    </div>
                </div>

                {{-- Daftar layanan per kategori --}}
                <div class="max-h-[32rem] overflow-y-auto p-4">
                    @foreach ($kategori as $kat)
                        @php
                            $layananKategori = $kat->activeServices->filter(fn ($s) => true);
                        @endphp

                        @if ($layananKategori->isNotEmpty())
                            <div class="mb-5 last:mb-0">
                                <p class="label-tabel mb-2">{{ $kat->name }}</p>

                                <div class="space-y-2">
                                    @foreach ($layananKategori as $layanan)
                                        <button
                                            type="button"
                                            x-show="cari === '' || '{{ strtolower($layanan->name) }}'.includes(cari.toLowerCase())"
                                            x-on:click="tambahItem({
                                                id: {{ $layanan->id }},
                                                nama: @js($layanan->name),
                                                satuan: '{{ $layanan->unit->short() }}',
                                                harga: {{ (float) $layanan->price }},
                                                harga_express: {{ $layanan->express_price !== null ? (float) $layanan->express_price : 'null' }},
                                                express: {{ $layanan->is_express_available ? 'true' : 'false' }},
                                                min_qty: {{ (float) $layanan->min_qty }},
                                                desimal: {{ $layanan->unit->desimalDiizinkan() ? 'true' : 'false' }},
                                                durasi: {{ (int) $layanan->duration_hours }},
                                            })"
                                            class="flex w-full items-center justify-between gap-3 rounded-lg border border-slate-200 px-3.5 py-2.5 text-left transition-colors duration-150 hover:border-teal hover:bg-teal-50/40"
                                        >
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-medium text-navy">{{ $layanan->name }}</span>
                                                <span class="block text-xs text-slate-500">
                                                    Rp {{ number_format((float) $layanan->price, 0, ',', '.') }} / {{ $layanan->unit->short() }}
                                                    @if ((float) $layanan->min_qty > 1)
                                                        &middot; min {{ format_qty($layanan->min_qty) }} {{ $layanan->unit->short() }}
                                                    @endif
                                                </span>
                                            </span>

                                            <span class="flex-shrink-0 text-slate-300">
                                                <x-icon name="plus" class="h-4 w-4" />
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </x-card>
        </div>

        {{-- ===================== KANAN: keranjang & simpan ===================== --}}
        <div>
            <div class="lg:sticky lg:top-24">
                <x-card title="Keranjang">
                    {{-- Pelanggan --}}
                    <div class="mb-4">
                        <label for="customer_id" class="mb-1.5 block text-sm font-medium text-navy">Pelanggan</label>
                        <select
                            name="customer_id"
                            id="customer_id"
                            x-model.number="pelangganId"
                            form="formEdit"
                            class="block w-full rounded-lg border border-slate-300 text-sm text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                        >
                            @foreach ($pelanggan as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} — {{ $p->phone }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Item --}}
                    <div class="max-h-72 space-y-3 overflow-y-auto">
                        <template x-if="items.length === 0">
                            <p class="py-6 text-center text-sm text-slate-500">Belum ada layanan dipilih.</p>
                        </template>

                        <template x-for="(item, index) in items" :key="item.service_id">
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="min-w-0 text-sm font-medium text-navy" x-text="item.service_name"></span>
                                    <button type="button" x-on:click="hapusItem(index)" class="flex-shrink-0 rounded p-0.5 text-slate-400 hover:text-rose-600" aria-label="Hapus">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>

                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" x-on:click="kurangiQty(index)" class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-300 text-slate-600 hover:border-teal hover:text-teal" aria-label="Kurangi">
                                            <x-icon name="minus" class="h-3.5 w-3.5" />
                                        </button>
                                        <input
                                            type="number"
                                            x-model.number="item.qty"
                                            :step="item.desimal ? 0.5 : 1"
                                            :min="item.min_qty"
                                            class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-center text-sm tabular-nums text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                                        >
                                        <button type="button" x-on:click="tambahQty(index)" class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-300 text-slate-600 hover:border-teal hover:text-teal" aria-label="Tambah">
                                            <x-icon name="plus" class="h-3.5 w-3.5" />
                                        </button>
                                        <span class="text-xs text-slate-400" x-text="item.unit"></span>
                                    </div>

                                    <span class="text-sm font-semibold tabular-nums text-navy" x-text="'Rp ' + subtotalItem(item).toLocaleString('id-ID')"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Express --}}
                    <label class="mt-4 flex cursor-pointer items-center justify-between gap-3">
                        <span class="flex items-center gap-2">
                            <x-icon name="bolt" class="h-4 w-4 text-amber-500" />
                            <span class="text-sm text-slate-700">Mode Express</span>
                        </span>
                        <input type="checkbox" x-model="express" class="h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30">
                    </label>

                    {{-- Diskon --}}
                    <div class="mt-4">
                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Diskon</label>
                        <div class="flex gap-2">
                            <div class="flex flex-1 overflow-hidden rounded-lg border border-slate-300">
                                <button type="button" x-on:click="modeDiskon = 'nominal'" :class="modeDiskon === 'nominal' ? 'bg-navy text-white' : 'bg-surface text-slate-600'" class="flex-1 px-2 py-1.5 text-xs font-medium">Nominal</button>
                                <button type="button" x-on:click="modeDiskon = 'persen'" :class="modeDiskon === 'persen' ? 'bg-navy text-white' : 'bg-surface text-slate-600'" class="flex-1 px-2 py-1.5 text-xs font-medium">Persen</button>
                            </div>

                            <template x-if="modeDiskon === 'nominal'">
                                <input type="number" min="0" x-model.number="diskonNominal" class="w-24 rounded-lg border border-slate-300 px-2 py-1.5 text-right text-sm tabular-nums text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0" aria-label="Nominal diskon">
                            </template>

                            <template x-if="modeDiskon === 'persen'">
                                <input type="number" min="0" max="100" x-model.number="diskonPersen" class="w-24 rounded-lg border border-slate-300 px-2 py-1.5 text-right text-sm tabular-nums text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0" aria-label="Persen diskon">
                            </template>
                        </div>
                    </div>

                    {{-- Catatan --}}
                    <div class="mt-4">
                        <label for="notes" class="mb-1.5 block text-xs font-medium text-slate-600">Catatan</label>
                        <textarea
                            name="notes"
                            id="notes"
                            form="formEdit"
                            x-model="catatan"
                            rows="2"
                            class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                        ></textarea>
                    </div>

                    {{-- Ringkasan --}}
                    <dl class="mt-4 space-y-1.5 border-t border-slate-200 pt-3.5 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-600">Subtotal</dt>
                            <dd class="tabular-nums text-navy">Rp <span x-text="subtotal.toLocaleString('id-ID')"></span></dd>
                        </div>

                        <div x-show="nilaiDiskon > 0" class="flex justify-between gap-4">
                            <dt class="text-slate-600">Diskon</dt>
                            <dd class="tabular-nums text-rose-600">− Rp <span x-text="nilaiDiskon.toLocaleString('id-ID')"></span></dd>
                        </div>

                        <div class="flex justify-between gap-4 border-t border-slate-200 pt-2">
                            <dt class="font-semibold text-navy">Total</dt>
                            <dd class="text-lg font-semibold tabular-nums text-teal">Rp <span x-text="total.toLocaleString('id-ID')"></span></dd>
                        </div>
                    </dl>

                    <p class="mt-3 text-xs text-slate-500">
                        Pajak dihitung ulang di server sesuai pengaturan outlet.
                    </p>

                    {{-- Tombol simpan --}}
                    <div class="mt-4 space-y-2">
                        <x-btn type="submit" form="formEdit" variant="primary" size="lg" full icon="check-circle" x-bind:disabled="items.length === 0">
                            Simpan Perubahan
                        </x-btn>

                        <x-btn :href="route('orders.show', $order)" variant="ghost" full>Batal</x-btn>
                    </div>

                    <p x-show="items.length === 0" class="mt-2 text-xs text-rose-600">
                        Order harus berisi minimal satu layanan.
                    </p>
                </x-card>
            </div>
        </div>
    </div>

    {{-- ===================== FORM ===================== --}}
    <form method="POST" action="{{ route('orders.update', $order) }}" id="formEdit" class="hidden">
        @csrf
        @method('PUT')

        <input type="hidden" name="express_flag" :value="express ? 1 : 0">
        <input type="hidden" name="discount_amount" :value="modeDiskon === 'nominal' ? (diskonNominal || 0) : 0">
        <input type="hidden" name="discount_percent" :value="modeDiskon === 'persen' ? (diskonPersen || 0) : 0">

        <template x-for="(item, index) in items" :key="'field-' + item.service_id">
            <span>
                <input type="hidden" :name="`items[${index}][service_id]`" :value="item.service_id">
                <input type="hidden" :name="`items[${index}][qty]`" :value="item.qty">
            </span>
        </template>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function editOrder(config) {
        const pengaturan = config;

        return {
            items: pengaturan.itemsAwal || [],
            layanan: pengaturan.layanan || [],
            express: pengaturan.expressAwal,
            pelangganId: pengaturan.pelangganAwal,

            modeDiskon: pengaturan.diskonPersenAwal > 0 ? 'persen' : 'nominal',
            diskonNominal: pengaturan.diskonAwal,
            diskonPersen: pengaturan.diskonPersenAwal,

            catatan: pengaturan.catatanAwal || '',
            cari: '',

            get subtotal() {
                return this.items.reduce((total, item) => total + this.subtotalItem(item), 0);
            },

            get nilaiDiskon() {
                if (this.modeDiskon === 'persen') {
                    return Math.min(Math.round(this.subtotal * (this.diskonPersen || 0) / 100), this.subtotal);
                }
                return Math.min(this.diskonNominal || 0, this.subtotal);
            },

            get total() {
                return Math.max(0, this.subtotal - this.nilaiDiskon);
            },

            hargaSatuan(item) {
                return this.express && item.harga_express ? item.harga_express : item.price;
            },

            subtotalItem(item) {
                return Math.round(this.hargaSatuan(item) * (item.qty || 0));
            },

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
                    price: layanan.harga,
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

            bulatkan(nilai, desimal) {
                return desimal ? Math.round(nilai * 100) / 100 : Math.round(nilai);
            },
        };
    }
</script>
@endpush
