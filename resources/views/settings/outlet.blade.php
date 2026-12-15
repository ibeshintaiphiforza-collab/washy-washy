@extends('layouts.app')

@php
    $tab = old('_tab', request('tab', 'profil'));
@endphp

@section('content')
<div
    x-data="{
        tab: @js($tab),
        logoBaru: null,
        tampilkanTab(nama) {
            this.tab = nama;
        },
    }"
    class="space-y-6"
>
    @if (! $outlet)
        <x-alert type="warning">
            Outlet belum dibuat. Isi profil outlet di bawah untuk mulai memakai aplikasi.
        </x-alert>
    @endif

    {{-- ==================== TAB ==================== --}}
    <div class="border-b border-slate-200">
        <nav class="-mb-px flex gap-1 overflow-x-auto" aria-label="Tab pengaturan">
            <button
                type="button"
                x-on:click="tampilkanTab('profil')"
                :class="tab === 'profil'
                    ? 'border-teal text-teal'
                    : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-navy'"
                class="flex flex-shrink-0 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors duration-150"
            >
                <x-icon name="building-storefront" class="h-4 w-4" />
                Profil Outlet
            </button>

            <button
                type="button"
                x-on:click="tampilkanTab('nota')"
                :class="tab === 'nota'
                    ? 'border-teal text-teal'
                    : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-navy'"
                class="flex flex-shrink-0 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors duration-150"
            >
                <x-icon name="printer" class="h-4 w-4" />
                Nota
            </button>

            <button
                type="button"
                x-on:click="tampilkanTab('transaksi')"
                :class="tab === 'transaksi'
                    ? 'border-teal text-teal'
                    : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-navy'"
                class="flex flex-shrink-0 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors duration-150"
            >
                <x-icon name="credit-card" class="h-4 w-4" />
                Transaksi
            </button>

            <button
                type="button"
                x-on:click="tampilkanTab('loyalitas')"
                :class="tab === 'loyalitas'
                    ? 'border-teal text-teal'
                    : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-navy'"
                class="flex flex-shrink-0 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors duration-150"
            >
                <x-icon name="star" class="h-4 w-4" />
                Loyalitas
            </button>
        </nav>
    </div>

    {{-- ==================== TAB: PROFIL OUTLET ==================== --}}
    <div x-show="tab === 'profil'" x-cloak>
        <form method="POST" action="{{ route('settings.outlet.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="_tab" value="profil">

            <x-card title="Profil Outlet" subtitle="Identitas outlet yang tampil di nota dan sidebar.">
                <div class="grid gap-5 lg:grid-cols-3">

                    {{-- Logo --}}
                    <div class="lg:col-span-1">
                        <p class="mb-1.5 block text-sm font-medium text-navy">Logo Outlet</p>

                        <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4">
                            <template x-if="logoBaru">
                                <img :src="logoBaru" alt="Pratinjau logo" class="mx-auto h-24 w-24 rounded-lg object-contain">
                            </template>

                            <template x-if="! logoBaru">
                                <div class="flex h-24 w-24 mx-auto items-center justify-center overflow-hidden rounded-lg bg-surface ring-1 ring-slate-200">
                                    @if ($outlet?->logo_path)
                                        <img src="{{ Storage::url($outlet->logo_path) }}" alt="Logo {{ $outlet->name }}" class="h-full w-full object-contain">
                                    @else
                                        <x-icon name="building-storefront" class="h-8 w-8 text-slate-300" />
                                    @endif
                                </div>
                            </template>

                            <div class="mt-3 flex flex-col items-center gap-2">
                                <label for="logo" class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-navy px-3 py-1.5 text-xs font-medium text-navy transition-colors duration-150 hover:bg-navy hover:text-white">
                                    <x-icon name="arrow-up-tray" class="h-4 w-4" />
                                    {{ $outlet?->logo_path ? 'Ganti Logo' : 'Unggah Logo' }}
                                </label>

                                <input
                                    type="file"
                                    name="logo"
                                    id="logo"
                                    accept="image/*"
                                    class="hidden"
                                    x-on:change="logoBaru = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                                >

                                @if ($outlet?->logo_path)
                                    <p class="text-center text-xs text-slate-500">
                                        Logo akan dihapus lewat tombol di samping setelah disimpan.
                                    </p>
                                @endif
                            </div>

                            @error('logo')
                                <p class="mt-2 flex items-start gap-1 text-xs text-rose-600">
                                    <x-icon name="exclamation-circle" class="mt-px h-3.5 w-3.5 flex-shrink-0" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror

                            <p class="mt-2 text-center text-xs text-slate-500">JPG, PNG, atau WebP. Maksimal 2MB.</p>
                        </div>
                    </div>

                    {{-- Identitas --}}
                    <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                        <x-input name="name" label="Nama Outlet" :value="$outlet?->name" placeholder="Contoh: Washy Washy Cabang Utama" required />

                        <x-input name="code" label="Kode Outlet" :value="$outlet?->code" placeholder="Contoh: WW-01" hint="Dipakai sebagai awalan nomor invoice." required />

                        <x-input name="phone" label="Nomor HP" :value="$outlet?->phone" placeholder="08xxxxxxxxxx" />

                        <x-input name="email" label="Email" type="email" :value="$outlet?->email" placeholder="outlet@email.com" />

                        <div class="sm:col-span-2">
                            <x-textarea name="address" label="Alamat" :value="$outlet?->address" rows="3" placeholder="Alamat lengkap outlet." />
                        </div>

                        <x-input
                            name="tax_percent"
                            label="Pajak (%)"
                            :value="$outlet?->tax_percent !== null ? (float) $outlet->tax_percent : 0"
                            placeholder="0"
                            hint="Isi 0 kalau tidak ada pajak. Nilai ini dipakai di perhitungan kasir."
                            required
                        />
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-5">
                    <x-btn type="submit" variant="primary" icon="check-circle">Simpan Profil</x-btn>
                </div>
            </x-card>
        </form>

        @if ($outlet?->logo_path)
            <div class="mt-4">
                <x-card title="Hapus Logo" subtitle="Kembalikan ke ikon bawaan aplikasi.">
                    <form method="POST" action="{{ route('settings.outlet.logo.destroy') }}">
                        @csrf
                        @method('DELETE')

                        <x-btn
                            type="submit"
                            variant="danger"
                            icon="trash"
                            onclick="return confirm('Hapus logo outlet?')"
                        >
                            Hapus Logo
                        </x-btn>
                    </form>
                </x-card>
            </div>
        @endif
    </div>

    {{-- ==================== TAB: NOTA ==================== --}}
    <div x-show="tab === 'nota'" x-cloak>
        <form method="POST" action="{{ route('settings.nota.update') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="_tab" value="nota">

            <x-card title="Tampilan Nota" subtitle="Atur isi dan bagian yang tampil di struk pelanggan.">
                <div class="space-y-4">
                    <x-textarea
                        name="receipt_footer"
                        label="Teks Penutup Nota"
                        :value="$outlet?->receipt_footer"
                        rows="4"
                        placeholder="Contoh: Terima kasih telah menggunakan layanan kami. Cucian yang sudah diambil tidak dapat diklaim kembali."
                        hint="Muncul di bagian paling bawah nota."
                    />

                    <div class="space-y-3 rounded-lg border border-slate-200 bg-slate-50/60 p-4">
                        <label class="flex cursor-pointer items-start gap-3">
                            <input
                                type="checkbox"
                                name="receipt_show_logo"
                                value="1"
                                @checked(old('receipt_show_logo', $pengaturan['receipt_show_logo']))
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
                            >
                            <span>
                                <span class="block text-sm font-medium text-navy">Tampilkan Logo di Nota</span>
                                <span class="mt-0.5 block text-xs text-slate-500">Logo outlet dicetak di bagian atas nota.</span>
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3 border-t border-slate-200 pt-3">
                            <input
                                type="checkbox"
                                name="receipt_show_cashier"
                                value="1"
                                @checked(old('receipt_show_cashier', $pengaturan['receipt_show_cashier']))
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
                            >
                            <span>
                                <span class="block text-sm font-medium text-navy">Tampilkan Nama Kasir</span>
                                <span class="mt-0.5 block text-xs text-slate-500">Nama kasir yang melayani dicetak di nota.</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-5">
                    <x-btn type="submit" variant="primary" icon="check-circle">Simpan Pengaturan Nota</x-btn>
                </div>
            </x-card>
        </form>
    </div>

    {{-- ==================== TAB: TRANSAKSI ==================== --}}
    <div x-show="tab === 'transaksi'" x-cloak>
        <form method="POST" action="{{ route('settings.transaksi.update') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="_tab" value="transaksi">

            <x-card title="Aturan Transaksi" subtitle="Format nomor invoice, pajak, dan pembayaran.">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input
                        name="invoice_prefix"
                        label="Awalan Invoice"
                        :value="$pengaturan['invoice_prefix']"
                        placeholder="WW"
                        hint="Contoh: WW menghasilkan WW-20260115-0001."
                        required
                    />

                    <x-input
                        name="invoice_format"
                        label="Format Nomor Invoice"
                        :value="$pengaturan['invoice_format']"
                        placeholder="PREFIX-YYYYMMDD-0001"
                        hint="Keterangan: PREFIX, YYYY, MM, DD, dan 0001 sebagai nomor urut."
                        required
                    />

                    <x-input
                        name="tax_percent"
                        label="Pajak (%)"
                        :value="$outlet?->tax_percent !== null ? (float) $outlet->tax_percent : 0"
                        placeholder="0"
                        hint="Sama dengan pengaturan di tab Profil Outlet."
                        required
                    />
                </div>

                <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50/60 p-4">
                    <label class="flex cursor-pointer items-start gap-3">
                        <input
                            type="checkbox"
                            name="allow_partial_payment"
                            value="1"
                            @checked(old('allow_partial_payment', $pengaturan['allow_partial_payment']))
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
                        >
                        <span>
                            <span class="block text-sm font-medium text-navy">Izinkan Pembayaran Sebagian</span>
                            <span class="mt-0.5 block text-xs text-slate-500">
                                Kasir boleh menerima uang muka; sisanya tercatat sebagai piutang pelanggan.
                            </span>
                        </span>
                    </label>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-5">
                    <x-btn type="submit" variant="primary" icon="check-circle">Simpan Pengaturan Transaksi</x-btn>
                </div>
            </x-card>
        </form>
    </div>

    {{-- ==================== TAB: LOYALITAS ==================== --}}
    <div x-show="tab === 'loyalitas'" x-cloak>
        <form method="POST" action="{{ route('settings.loyalitas.update') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="_tab" value="loyalitas">

            <x-card title="Program Loyalitas" subtitle="Beri poin ke pelanggan dari nilai belanjanya.">
                <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4">
                    <label class="flex cursor-pointer items-start gap-3">
                        <input
                            type="checkbox"
                            name="loyalty_enabled"
                            value="1"
                            @checked(old('loyalty_enabled', $pengaturan['loyalty_enabled']))
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
                        >
                        <span>
                            <span class="block text-sm font-medium text-navy">Aktifkan Program Loyalitas</span>
                            <span class="mt-0.5 block text-xs text-slate-500">
                                Poin otomatis bertambah setiap pelanggan menyelesaikan pembayaran.
                            </span>
                        </span>
                    </label>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-input
                        name="loyalty_amount_per_point"
                        label="Nilai Rupiah per Poin"
                        :value="$pengaturan['loyalty_amount_per_point']"
                        placeholder="10000"
                        hint="Contoh: 10.000 berarti setiap Rp 10.000 belanja mendapat 1 poin."
                        required
                    />

                    <x-input
                        name="loyalty_points_per_earn"
                        label="Poin per Transaksi"
                        :value="$pengaturan['loyalty_points_per_earn']"
                        placeholder="1"
                        hint="Jumlah poin yang didapat setiap kelipatan nilai di atas."
                        required
                    />
                </div>

                <div class="mt-4 rounded-lg border border-sky-200 bg-sky-50 p-4">
                    <p class="flex items-start gap-2 text-sm text-sky-800">
                        <x-icon name="information-circle" class="mt-0.5 h-4 w-4 flex-shrink-0" />
                        <span>
                            Contoh: nilai per poin Rp 10.000 dan poin per transaksi 1.
                            Belanja Rp 35.000 menghasilkan 3 poin.
                        </span>
                    </p>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-5">
                    <x-btn type="submit" variant="primary" icon="check-circle">Simpan Pengaturan Loyalitas</x-btn>
                </div>
            </x-card>
        </form>
    </div>

    {{-- ==================== TAUTAN KE GANTI PASSWORD ==================== --}}
    <x-card title="Keamanan Akun" subtitle="Pengaturan akun pribadi dipisah dari pengaturan outlet.">
        <p class="text-sm text-slate-600">
            Untuk mengganti password akun Anda sendiri, buka halaman Ganti Password.
        </p>

        <x-btn :href="route('password.edit')" variant="teal-outline" size="sm" icon="key" class="mt-3">
            Ganti Password Saya
        </x-btn>
    </x-card>
</div>
@endsection
