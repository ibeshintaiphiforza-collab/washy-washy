@php
    /**
     * Form bersama untuk tambah & ubah pengguna.
     * Variabel: $user, $roles, $outlets, $labelSimpan, $modeUbah
     */
    $modeUbah = $user->exists;
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <x-input
        name="name"
        label="Nama Lengkap"
        :value="$user->name"
        placeholder="Contoh: Budi Santoso"
        required
    />

    <x-input
        name="username"
        label="Username"
        :value="$user->username"
        placeholder="Contoh: budi"
        hint="Dipakai untuk masuk. Huruf, angka, tanda hubung, dan garis bawah."
        required
    />

    <x-input
        name="email"
        label="Email"
        type="email"
        :value="$user->email"
        placeholder="nama@email.com"
        hint="Opsional."
    />

    <x-input
        name="phone"
        label="Nomor HP"
        :value="$user->phone"
        placeholder="08xxxxxxxxxx"
        hint="Opsional."
    />

    <x-select
        name="role_id"
        label="Role"
        :value="$user->role_id"
        :options="$roles->pluck('name', 'id')->all()"
        placeholder="— Pilih role —"
        required
    />

    <x-select
        name="outlet_id"
        label="Outlet"
        :value="$user->outlet_id"
        :options="$outlets->pluck('name', 'id')->all()"
        with-empty
        empty-label="— Tanpa outlet —"
        hint="Opsional. Menentukan outlet default saat bekerja."
    />

    <x-input
        name="password"
        label="Password"
        type="password"
        :required="! $modeUbah"
        :hint="$modeUbah ? 'Kosongkan kalau tidak ingin mengubah password.' : 'Minimal 8 karakter.'"
    />

    <x-input
        name="password_confirmation"
        label="Konfirmasi Password"
        type="password"
        :required="! $modeUbah"
        hint="Ulangi password di atas."
    />
</div>

<div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
    <label class="flex cursor-pointer items-start gap-3">
        <input
            type="checkbox"
            name="is_active"
            value="1"
            @checked(old('is_active', $user->is_active ?? true))
            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal focus:ring-teal/30"
        >
        <span>
            <span class="block text-sm font-medium text-navy">Akun Aktif</span>
            <span class="mt-0.5 block text-xs text-slate-500">
                Akun nonaktif tidak bisa masuk ke aplikasi, tapi seluruh riwayat kerjanya tetap tersimpan.
            </span>
        </span>
    </label>
</div>

@if ($modeUbah && isset($adminTerakhir) && $adminTerakhir)
    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
        <p class="flex items-start gap-2 text-sm text-amber-800">
            <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 flex-shrink-0" />
            <span>
                {{ $user->name }} adalah <span class="font-semibold">satu-satunya admin</span> yang tersisa.
                Role-nya tidak bisa diubah, dan akun ini tidak bisa dinonaktifkan atau dihapus.
            </span>
        </p>
    </div>
@endif

<div class="mt-6 flex flex-wrap items-center gap-2">
    <x-btn type="submit" variant="primary" icon="check-circle">{{ $labelSimpan }}</x-btn>
    <x-btn :href="route('users.index')" variant="ghost">Batal</x-btn>
</div>
