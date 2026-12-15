@php
    /**
     * Form bersama untuk tambah & ubah layanan.
     * Variabel: $service, $categories, $labelSimpan
     */
    $expressTersedia = (bool) old('is_express_available', $service->is_express_available);
    $satuan = \App\Support\ServiceUnit::cases();
@endphp

<div
    x-data="{
        express: {{ $expressTersedia ? 'true' : 'false' }},
    }"
    class="space-y-5"
>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-select
            name="service_category_id"
            label="Kategori Layanan"
            :value="$service->service_category_id"
            :options="$categories->pluck('name', 'id')->all()"
            placeholder="— Pilih kategori —"
            required
        />

        <x-input
            name="name"
            label="Nama Layanan"
            :value="$service->name"
            placeholder="Contoh: Cuci Kering Setrika"
            required
        />
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-select
            name="unit"
            label="Satuan"
            :value="$service->unit?->value ?? 'kg'"
            :options="collect($satuan)->mapWithKeys(fn ($u) => [$u->value => $u->label()])->all()"
            hint="kg boleh desimal, pcs harus bulat."
            required
        />

        <x-input
            name="price"
            label="Harga Reguler"
            :value="$service->price !== null ? (float) $service->price : null"
            placeholder="Contoh: 7000"
            hint="Rupiah per satuan. Boleh pakai titik, mis. 25.000."
            required
        />

        <x-input
            name="duration_hours"
            label="Durasi Reguler (jam)"
            type="number"
            :value="$service->duration_hours"
            placeholder="48"
            hint="Estimasi selesai, dalam jam."
            required
        />
    </div>

    {{-- ==================== PENGATURAN EXPRESS ==================== --}}
    <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4">
        <label class="flex cursor-pointer items-start gap-3">
            <input
                type="checkbox"
                name="is_express_available"
                value="1"
                x-model="express"
                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
            >
            <span>
                <span class="block text-sm font-medium text-navy">Sediakan Layanan Express</span>
                <span class="mt-0.5 block text-xs text-slate-500">
                    Kalau dicentang, kasir bisa memilih mode express dengan harga dan durasi tersendiri.
                </span>
            </span>
        </label>

        <div x-show="express" x-cloak class="mt-4 grid gap-4 border-t border-slate-200 pt-4 sm:grid-cols-2">
            <x-input
                name="express_price"
                label="Harga Express"
                :value="$service->express_price !== null ? (float) $service->express_price : null"
                placeholder="Contoh: 12000"
                hint="Harus lebih tinggi dari harga reguler."
            />

            <x-input
                name="express_duration_hours"
                label="Durasi Express (jam)"
                type="number"
                :value="$service->express_duration_hours"
                placeholder="6"
                hint="Harus lebih cepat dari durasi reguler."
            />
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-input
            name="min_qty"
            label="Minimal Qty"
            :value="$service->min_qty !== null ? (float) $service->min_qty : 1"
            placeholder="1"
            hint="Qty terkecil yang bisa dipesan, mis. 3 untuk paket minimum 3 kg."
            required
        />

        <div class="flex items-end pb-1">
            <label class="flex cursor-pointer items-start gap-3">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked(old('is_active', $service->is_active ?? true))
                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
                >
                <span>
                    <span class="block text-sm font-medium text-navy">Layanan Aktif</span>
                    <span class="mt-0.5 block text-xs text-slate-500">
                        Layanan nonaktif tidak muncul di halaman kasir.
                    </span>
                </span>
            </label>
        </div>
    </div>

    <x-textarea
        name="description"
        label="Deskripsi"
        :value="$service->description"
        rows="3"
        placeholder="Penjelasan singkat layanan ini."
    />

    <div class="flex flex-wrap items-center gap-2">
        <x-btn type="submit" variant="primary" icon="check-circle">{{ $labelSimpan }}</x-btn>
        <x-btn :href="route('services.index')" variant="ghost">Batal</x-btn>
    </div>
</div>
