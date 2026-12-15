@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">

    <x-card title="Profil Saya" subtitle="Perbarui data diri dan foto profil Anda.">
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PATCH')

            {{-- Foto profil --}}
            <div class="flex items-center gap-4" x-data="{ pratinjau: null }">
                <template x-if="pratinjau">
                    <img :src="pratinjau" alt="Pratinjau foto" class="h-16 w-16 flex-shrink-0 rounded-full object-cover ring-2 ring-teal/20">
                </template>

                <template x-if="!pratinjau">
                    <span class="flex h-16 w-16 flex-shrink-0 items-center justify-center overflow-hidden rounded-full bg-navy text-lg font-semibold text-white">
                        @if ($user->avatar_path)
                            <img src="{{ Storage::url($user->avatar_path) }}" alt="{{ $user->name }}" class="h-full w-full object-cover">
                        @else
                            {{ $user->initials() }}
                        @endif
                    </span>
                </template>

                <div class="min-w-0">
                    <label for="avatar" class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-navy px-3 py-1.5 text-xs font-medium text-navy transition-colors duration-150 hover:bg-navy hover:text-white">
                        <x-icon name="arrow-up-tray" class="h-4 w-4" />
                        Ganti Foto
                    </label>
                    <input
                        type="file"
                        name="avatar"
                        id="avatar"
                        accept="image/*"
                        class="hidden"
                        x-on:change="pratinjau = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                    >
                    <p class="mt-1.5 text-xs text-slate-500">JPG, PNG, atau WebP. Maksimal 2MB.</p>

                    @error('avatar')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="name" label="Nama Lengkap" :value="$user->name" required />
                <x-input name="username" label="Username" :value="$user->username" required />
                <x-input name="email" label="Email" type="email" :value="$user->email" hint="Opsional." />
                <x-input name="phone" label="Nomor HP" :value="$user->phone" placeholder="08xxxxxxxxxx" />
            </div>

            {{-- Info yang tidak bisa diubah sendiri --}}
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Role</dt>
                        <dd class="mt-0.5 font-medium text-navy">{{ $user->role?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Outlet</dt>
                        <dd class="mt-0.5 font-medium text-navy">{{ $user->outlet?->name ?? '-' }}</dd>
                    </div>
                </dl>
                <p class="mt-3 text-xs text-slate-500">
                    Role dan outlet hanya bisa diubah oleh admin lewat menu Pengguna.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <x-btn type="submit" variant="primary">Simpan Perubahan</x-btn>
            </div>
        </form>
    </x-card>

    <x-card title="Informasi Akun">
        <dl class="grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-slate-500">Login terakhir</dt>
                <dd class="mt-0.5 text-navy">
                    {{ $user->last_login_at ? tanggal_indo($user->last_login_at) : 'Belum pernah masuk' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Status akun</dt>
                <dd class="mt-0.5">
                    <x-badge :color="$user->is_active ? 'emerald' : 'rose'" dot>
                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                    </x-badge>
                </dd>
            </div>
        </dl>
    </x-card>
</div>
@endsection
