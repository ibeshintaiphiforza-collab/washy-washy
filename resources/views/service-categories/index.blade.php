@extends('layouts.app')

@section('content')
<div
    x-data="{
        modalTambah: false,
        modalUbah: false,
        modalHapus: false,
        form: { id: null, name: '', icon: '', is_active: true, jumlah: 0 },
        bukaUbah(data) {
            this.form = { ...data };
            this.modalUbah = true;
        },
        bukaHapus(data) {
            this.form = { ...data };
            this.modalHapus = true;
        },
    }"
    class="space-y-6"
>
    {{-- ==================== RINGKASAN ==================== --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Total Kategori"
            :value="number_format($categories->count(), 0, ',', '.')"
            icon="rectangle-stack"
            tone="navy"
        />

        <x-stat-card
            label="Total Layanan"
            :value="number_format($totalLayanan, 0, ',', '.')"
            icon="tag"
            tone="teal"
            hint="Tersebar di semua kategori"
        />

        <x-stat-card
            label="Kategori Nonaktif"
            :value="number_format($categories->where('is_active', false)->count(), 0, ',', '.')"
            icon="eye-slash"
            tone="amber"
            hint="Disembunyikan dari kasir"
        />
    </div>

    {{-- ==================== DAFTAR KATEGORI ==================== --}}
    <x-card title="Kategori Layanan" subtitle="Urutan di sini menentukan urutan tampil di kasir." :padding="false">
        <x-slot:actions>
            @can('services.manage')
                <x-btn type="button" variant="primary" size="sm" icon="plus" x-on:click="modalTambah = true">
                    Kategori Baru
                </x-btn>
            @endcan

            <x-btn :href="route('services.index')" variant="teal-outline" size="sm" icon="tag">
                Lihat Layanan
            </x-btn>
        </x-slot:actions>

        @if ($categories->isEmpty())
            <x-empty-state
                title="Belum ada kategori"
                message="Kategori membantu kasir menemukan layanan lebih cepat."
                icon="rectangle-stack"
                :action-label="auth()->user()->can('services.manage') ? 'Tambah Kategori' : null"
            >
                <x-slot:action>
                    @can('services.manage')
                        <x-btn type="button" variant="primary" size="sm" icon="plus" x-on:click="modalTambah = true">
                            Tambah Kategori
                        </x-btn>
                    @endcan
                </x-slot:action>
            </x-empty-state>
        @else
            {{-- Tabel untuk layar >= sm --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/60">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Urutan</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Nama Kategori</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Slug</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Jumlah Layanan</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @foreach ($categories as $category)
                        @php
                            // Data baris dipakai tombol Ubah/Hapus di tabel.
                            $dataBaris = [
                                'id' => $category->id,
                                'name' => $category->name,
                                'nama' => $category->name,
                                'icon' => $category->icon,
                                'is_active' => (bool) $category->is_active,
                                'jumlah' => $category->services_count,
                            ];
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3">
                                <div class="flex items-center gap-1">
                                    <span class="w-6 text-sm font-semibold text-navy tabular-nums">{{ $category->sort_order }}</span>

                                    @can('services.manage')
                                        <form method="POST" action="{{ route('service-categories.urut', $category) }}">
                                            @csrf
                                            <input type="hidden" name="arah" value="naik">
                                            <button
                                                type="submit"
                                                class="rounded p-0.5 text-slate-400 transition-colors duration-150 hover:text-teal disabled:cursor-not-allowed disabled:opacity-40"
                                                @disabled($loop->first)
                                                aria-label="Naikkan urutan {{ $category->name }}"
                                            >
                                                <x-icon name="chevron-down" class="h-4 w-4 rotate-180" />
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('service-categories.urut', $category) }}">
                                            @csrf
                                            <input type="hidden" name="arah" value="turun">
                                            <button
                                                type="submit"
                                                class="rounded p-0.5 text-slate-400 transition-colors duration-150 hover:text-teal disabled:cursor-not-allowed disabled:opacity-40"
                                                @disabled($loop->last)
                                                aria-label="Turunkan urutan {{ $category->name }}"
                                            >
                                                <x-icon name="chevron-down" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>

                            <td class="px-5 py-3">
                                <p class="font-medium text-navy">{{ $category->name }}</p>
                                @if ($category->icon)
                                    <p class="mt-0.5 flex items-center gap-1 text-xs text-slate-500">
                                        <x-icon :name="$category->icon" class="h-3.5 w-3.5" />
                                        {{ $category->icon }}
                                    </p>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-3">
                                <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-600">{{ $category->slug }}</code>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right text-slate-600 tabular-nums">
                                {{ number_format($category->services_count, 0, ',', '.') }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3">
                                <x-badge :color="$category->is_active ? 'emerald' : 'slate'" dot>
                                    {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                </x-badge>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @can('services.manage')
                                    <div class="flex items-center justify-end gap-1">
                                        <x-btn
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            icon="pencil"
                                            x-on:click="bukaUbah(@js($dataBaris))"
                                        >
                                            <span class="sr-only sm:not-sr-only">Ubah</span>
                                        </x-btn>

                                        <x-btn
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            icon="trash"
                                            class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                            x-on:click="bukaHapus(@js($dataBaris))"
                                        >
                                            <span class="sr-only sm:not-sr-only">Hapus</span>
                                        </x-btn>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                </table>
            </div>

            {{-- Kartu untuk layar sempit --}}
            <div class="divide-y divide-slate-100 sm:hidden">
                @foreach ($categories as $category)
                    @php
                        // Data baris dipakai tombol Ubah/Hapus di tampilan kartu.
                        $dataBaris = [
                            'id' => $category->id,
                            'name' => $category->name,
                            'nama' => $category->name,
                            'icon' => $category->icon,
                            'is_active' => (bool) $category->is_active,
                            'jumlah' => $category->services_count,
                        ];
                    @endphp

                    <div class="px-4 py-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-navy">
                                    <span class="mr-1 text-slate-400 tabular-nums">{{ $category->sort_order }}.</span>
                                    {{ $category->name }}
                                </p>
                                <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $category->slug }}</p>
                            </div>

                            <x-badge :color="$category->is_active ? 'emerald' : 'slate'" dot>
                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </div>

                        <div class="mt-2.5">
                            <x-kartu-baris label="Jumlah Layanan" :value="number_format($category->services_count, 0, ',', '.').' layanan'" />
                        </div>

                        @can('services.manage')
                            <div class="mt-3 flex gap-2">
                                <x-btn
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    class="flex-1"
                                    x-on:click="bukaUbah(@js($dataBaris))"
                                >
                                    Ubah
                                </x-btn>

                                <x-btn
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="flex-1 text-rose-600"
                                    x-on:click="bukaHapus(@js($dataBaris))"
                                >
                                    Hapus
                                </x-btn>
                            </div>

                            <div class="mt-2 flex gap-2">
                                <form method="POST" action="{{ route('service-categories.urut', $category) }}" class="flex-1">
                                    @csrf
                                    <input type="hidden" name="arah" value="naik">
                                    <x-btn type="submit" variant="ghost" size="sm" full :disabled="$loop->first" icon="arrow-up">
                                        Naik
                                    </x-btn>
                                </form>

                                <form method="POST" action="{{ route('service-categories.urut', $category) }}" class="flex-1">
                                    @csrf
                                    <input type="hidden" name="arah" value="turun">
                                    <x-btn type="submit" variant="ghost" size="sm" full :disabled="$loop->last" icon="arrow-down">
                                        Turun
                                    </x-btn>
                                </form>
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    @can('services.manage')
        {{-- ==================== MODAL TAMBAH ==================== --}}
        <div
            x-show="modalTambah"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-tambah-kategori-title"
            x-on:keydown.escape.window="modalTambah = false"
        >
            <div x-show="modalTambah" x-transition.opacity x-on:click="modalTambah = false" class="fixed inset-0 bg-navy/40 backdrop-blur-sm"></div>

            <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
                <div x-show="modalTambah" x-transition class="relative w-full max-w-lg rounded-xl bg-surface shadow-md">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                        <div>
                            <h3 id="modal-tambah-kategori-title" class="text-base font-semibold text-navy">Kategori Baru</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Slug dibuat otomatis dari nama kategori.</p>
                        </div>

                        <button type="button" x-on:click="modalTambah = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-navy" aria-label="Tutup">
                            <x-icon name="x-mark" class="h-5 w-5" />
                        </button>
                    </div>

                    <form method="POST" action="{{ route('service-categories.store') }}" class="space-y-4 px-5 py-4">
                        @csrf

                        <x-input name="name" label="Nama Kategori" placeholder="Contoh: Cuci Kering" required />

                        <x-input name="icon" label="Ikon" placeholder="Contoh: tag" hint="Opsional. Nama ikon dari koleksi Heroicons." />

                        <label class="flex cursor-pointer items-start gap-3">
                            <input type="checkbox" name="is_active" value="1" checked class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30">
                            <span>
                                <span class="block text-sm font-medium text-navy">Kategori Aktif</span>
                                <span class="mt-0.5 block text-xs text-slate-500">Kategori nonaktif disembunyikan dari kasir.</span>
                            </span>
                        </label>

                        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-4">
                            <x-btn type="button" variant="ghost" x-on:click="modalTambah = false">Batal</x-btn>
                            <x-btn type="submit" variant="primary" icon="check-circle">Simpan Kategori</x-btn>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== MODAL UBAH ==================== --}}
        <div
            x-show="modalUbah"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-ubah-kategori-title"
            x-on:keydown.escape.window="modalUbah = false"
        >
            <div x-show="modalUbah" x-transition.opacity x-on:click="modalUbah = false" class="fixed inset-0 bg-navy/40 backdrop-blur-sm"></div>

            <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
                <div x-show="modalUbah" x-transition class="relative w-full max-w-lg rounded-xl bg-surface shadow-md">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                        <div>
                            <h3 id="modal-ubah-kategori-title" class="text-base font-semibold text-navy">Ubah Kategori</h3>
                            <p class="mt-0.5 text-xs text-slate-500" x-text="form.nama"></p>
                        </div>

                        <button type="button" x-on:click="modalUbah = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-navy" aria-label="Tutup">
                            <x-icon name="x-mark" class="h-5 w-5" />
                        </button>
                    </div>

                    <form method="POST" x-bind:action="'{{ url('kategori') }}/' + form.id" class="space-y-4 px-5 py-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="ubah-name" class="mb-1.5 block text-sm font-medium text-navy">
                                Nama Kategori <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="name"
                                id="ubah-name"
                                x-model="form.name"
                                required
                                class="block w-full rounded-lg border border-slate-300 text-sm text-navy shadow-sm transition-colors duration-150 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                            >
                            @error('name')
                                <p class="mt-1.5 flex items-start gap-1 text-xs text-rose-600">
                                    <x-icon name="exclamation-circle" class="mt-px h-3.5 w-3.5 flex-shrink-0" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="ubah-icon" class="mb-1.5 block text-sm font-medium text-navy">Ikon</label>
                            <input
                                type="text"
                                name="icon"
                                id="ubah-icon"
                                x-model="form.icon"
                                placeholder="Contoh: tag"
                                class="block w-full rounded-lg border border-slate-300 text-sm text-navy shadow-sm transition-colors duration-150 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                            >
                            <p class="mt-1.5 text-xs text-slate-500">Opsional. Nama ikon dari koleksi Heroicons.</p>
                        </div>

                        <label class="flex cursor-pointer items-start gap-3">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30">
                            <span>
                                <span class="block text-sm font-medium text-navy">Kategori Aktif</span>
                                <span class="mt-0.5 block text-xs text-slate-500">Kategori nonaktif disembunyikan dari kasir.</span>
                            </span>
                        </label>

                        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-4">
                            <x-btn type="button" variant="ghost" x-on:click="modalUbah = false">Batal</x-btn>
                            <x-btn type="submit" variant="primary" icon="check-circle">Simpan Perubahan</x-btn>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== MODAL HAPUS ==================== --}}
        <div
            x-show="modalHapus"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-hapus-kategori-title"
            x-on:keydown.escape.window="modalHapus = false"
        >
            <div x-show="modalHapus" x-transition.opacity x-on:click="modalHapus = false" class="fixed inset-0 bg-navy/40 backdrop-blur-sm"></div>

            <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
                <div x-show="modalHapus" x-transition class="relative w-full max-w-lg rounded-xl bg-surface shadow-md">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h3 id="modal-hapus-kategori-title" class="text-base font-semibold text-navy">Hapus Kategori</h3>
                    </div>

                    <div class="space-y-3 px-5 py-4">
                        <p class="text-sm text-slate-600">
                            Kategori <span class="font-medium text-navy" x-text="form.nama"></span> akan dihapus.
                        </p>

                        <template x-if="form.jumlah > 0">
                            <div class="rounded-lg border border-rose-200 bg-rose-50 p-3.5">
                                <p class="flex items-start gap-2 text-sm text-rose-800">
                                    <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 flex-shrink-0" />
                                    <span>
                                        <span class="font-semibold" x-text="form.jumlah"></span> layanan di dalam kategori ini
                                        <span class="font-semibold">ikut terhapus</span>.
                                        Riwayat order lama tetap aman karena item order menyimpan nama dan harga saat transaksi.
                                    </span>
                                </p>
                            </div>
                        </template>

                        <template x-if="form.jumlah === 0">
                            <p class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-sm text-slate-600">
                                Kategori ini tidak punya layanan, jadi aman untuk dihapus.
                            </p>
                        </template>

                        <form method="POST" x-bind:action="'{{ url('kategori') }}/' + form.id" class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-4">
                            @csrf
                            @method('DELETE')

                            <x-btn type="button" variant="ghost" x-on:click="modalHapus = false">Batal</x-btn>
                            <x-btn type="submit" variant="danger" icon="trash">Hapus Kategori</x-btn>
                        </form>
                    </div>
                </div>
            </div>
        </div>
</div>
@endcan
@endsection
