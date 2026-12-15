@php
    /**
     * Matriks permission yang dikelompokkan per kolom `group`, dengan
     * checkbox "Pilih Semua" untuk tiap grup (Alpine).
     *
     * Variabel: $grupPermission, $terpilih (array id permission)
     */
    $terpilih = $terpilih ?? [];

    // Ubah jadi array id agar perbandingan di Alpine tetap sederhana.
    $grupJs = $grupPermission->map(fn ($items) => $items->pluck('id')->map(fn ($id) => (int) $id)->values()->all())->all();
@endphp

<div
    x-data="{
        dipilih: @js(array_map('intval', $terpilih)),
        grup: @js($grupJs),
        semuaTerpilih(idGrup) {
            const daftar = this.grup[idGrup] || [];
            return daftar.length > 0 && daftar.every((id) => this.dipilih.includes(id));
        },
        toggleGrup(idGrup) {
            const daftar = this.grup[idGrup] || [];
            if (this.semuaTerpilih(idGrup)) {
                this.dipilih = this.dipilih.filter((id) => ! daftar.includes(id));
            } else {
                this.dipilih = Array.from(new Set([...this.dipilih, ...daftar]));
            }
        },
        jumlahTerpilih() {
            return this.dipilih.length;
        },
    }"
    class="space-y-5"
>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-input
            name="name"
            label="Nama Role"
            :value="$role->name"
            placeholder="Contoh: Supervisor"
            required
        />

        @if ($role->is_system)
            {{-- Slug role bawaan sistem tidak boleh diubah. --}}
            <div>
                <label for="slug" class="mb-1.5 block text-sm font-medium text-navy">Slug</label>
                <input
                    type="text"
                    id="slug"
                    value="{{ $role->slug }}"
                    readonly
                    class="block w-full cursor-not-allowed rounded-lg border border-slate-300 bg-slate-50 text-sm text-slate-500 shadow-sm"
                >
                <input type="hidden" name="slug" value="{{ $role->slug }}">

                <p class="mt-1.5 flex items-start gap-1 text-xs text-amber-700">
                    <x-icon name="lock-closed" class="mt-px h-3.5 w-3.5 flex-shrink-0" />
                    <span>Slug role bawaan sistem tidak bisa diubah karena dipakai di dalam kode aplikasi.</span>
                </p>
            </div>
        @else
            <x-input
                name="slug"
                label="Slug"
                :value="$role->slug"
                placeholder="Contoh: supervisor"
                hint="Huruf kecil, angka, tanda hubung, atau garis bawah. Dipakai di dalam kode."
                required
            />
        @endif
    </div>

    <x-textarea
        name="description"
        label="Deskripsi"
        :value="$role->description"
        rows="2"
        placeholder="Penjelasan singkat tentang role ini."
    />

    {{-- ==================== MATRIKS PERMISSION ==================== --}}
    <div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-navy">Permission</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    Centang hak akses yang boleh dipakai role ini.
                    <span class="font-medium text-navy" x-text="jumlahTerpilih() + ' permission dipilih'"></span>
                </p>
            </div>

            <div class="flex items-center gap-2">
                <x-btn type="button" variant="ghost" size="sm" x-on:click="dipilih = Object.values(grup).flat()">
                    Pilih Semua
                </x-btn>

                <x-btn type="button" variant="ghost" size="sm" x-on:click="dipilih = []">
                    Kosongkan
                </x-btn>
            </div>
        </div>

        <div class="mt-4 space-y-4">
            @foreach ($grupPermission as $namaGrup => $daftarPermission)
                @php
                    $idGrup = (string) $namaGrup;
                @endphp

                <div class="overflow-hidden rounded-lg border border-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/60 px-4 py-2.5">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-semibold text-navy">{{ $namaGrup ?: 'Lainnya' }}</span>
                            <x-badge color="slate">{{ $daftarPermission->count() }}</x-badge>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-600">
                            <input
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
                                x-bind:checked="semuaTerpilih(@js($idGrup))"
                                x-on:change="toggleGrup(@js($idGrup))"
                            >
                            Pilih Semua
                        </label>
                    </div>

                    <div class="grid gap-x-4 gap-y-2.5 p-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($daftarPermission as $permission)
                            <label class="flex cursor-pointer items-start gap-2.5 rounded-lg px-2 py-1.5 transition-colors duration-150 hover:bg-slate-50">
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $permission->id }}"
                                    x-model.number="dipilih"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
                                >
                                <span class="min-w-0">
                                    <span class="block text-sm text-navy">{{ $permission->name }}</span>
                                    <span class="block truncate font-mono text-[11px] text-slate-400">{{ $permission->slug }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        @error('permissions')
            <p class="mt-2 flex items-start gap-1 text-xs text-rose-600">
                <x-icon name="exclamation-circle" class="mt-px h-3.5 w-3.5 flex-shrink-0" />
                <span>{{ $message }}</span>
            </p>
        @enderror
    </div>

    <div class="flex flex-wrap items-center gap-2 border-t border-slate-200 pt-5">
        <x-btn type="submit" variant="primary" icon="check-circle">{{ $labelSimpan }}</x-btn>
        <x-btn :href="route('roles.index')" variant="ghost">Batal</x-btn>
    </div>
</div>
