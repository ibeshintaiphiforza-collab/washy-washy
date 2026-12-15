@php
    /**
     * Form bersama untuk tambah & ubah pelanggan.
     * Variabel: $customer, $action, $method, $labelSimpan
     */
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-input
            name="name"
            label="Nama Pelanggan"
            :value="$customer->name"
            placeholder="Contoh: Ibu Siti"
            required
        />
    </div>

    <x-input
        name="phone"
        label="Nomor HP"
        :value="$customer->phone"
        placeholder="08xxxxxxxxxx"
        hint="Dipakai untuk mencari pelanggan di kasir. Harus unik."
        required
    />

    <x-input
        name="email"
        label="Email"
        type="email"
        :value="$customer->email"
        placeholder="nama@email.com"
        hint="Opsional."
    />

    <div class="sm:col-span-2">
        <x-textarea
            name="address"
            label="Alamat"
            :value="$customer->address"
            rows="3"
            placeholder="Nama jalan, nomor rumah, kelurahan…"
        />
    </div>

    <div class="sm:col-span-2">
        <x-textarea
            name="notes"
            label="Catatan"
            :value="$customer->notes"
            rows="2"
            placeholder="Catatan internal, misalnya pelanggan langganan atau permintaan khusus."
        />
    </div>
</div>

@if ($customer->exists)
    <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
        <dl class="grid gap-3 text-sm sm:grid-cols-3">
            <div>
                <dt class="text-xs font-medium text-slate-500">Kode Pelanggan</dt>
                <dd class="mt-0.5 font-medium text-navy">{{ $customer->code }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Total Order</dt>
                <dd class="mt-0.5 text-navy tabular-nums">{{ number_format($customer->total_orders, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Poin Loyalitas</dt>
                <dd class="mt-0.5 text-navy tabular-nums">{{ number_format($customer->loyalty_points, 0, ',', '.') }}</dd>
            </div>
        </dl>
        <p class="mt-3 text-xs text-slate-500">
            Kode pelanggan, total order, dan poin tidak diubah lewat form ini.
            Poin diatur dari halaman detail pelanggan.
        </p>
    </div>
@endif

<div class="mt-6 flex flex-wrap items-center gap-2">
    <x-btn type="submit" variant="primary" icon="check-circle">{{ $labelSimpan }}</x-btn>

    <x-btn :href="route('customers.index')" variant="ghost">Batal</x-btn>
</div>
