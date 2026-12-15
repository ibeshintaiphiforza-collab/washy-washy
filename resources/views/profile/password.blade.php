@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-xl">
    <x-card title="Ganti Password" subtitle="Gunakan password yang kuat dan mudah Anda ingat.">
        <form method="POST" action="{{ route('password.ubah') }}" class="space-y-4" x-data="{ lihat: false }">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="mb-1.5 block text-sm font-medium text-navy">
                    Password Saat Ini <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <x-icon name="lock-closed" class="h-4 w-4" />
                    </span>
                    <input
                        :type="lihat ? 'text' : 'password'"
                        type="password"
                        name="current_password"
                        id="current_password"
                        required
                        autocomplete="current-password"
                        class="block w-full rounded-lg border border-slate-300 py-2 pl-10 pr-10 text-sm text-navy shadow-sm transition-colors duration-150 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0 @error('current_password') border-rose-400 @enderror"
                    >
                    <button type="button" x-on:click="lihat = !lihat" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-navy" aria-label="Tampilkan password">
                        <x-icon name="eye" x-show="!lihat" class="h-4 w-4" />
                        <x-icon name="eye-slash" x-show="lihat" x-cloak class="h-4 w-4" />
                    </button>
                </div>
                @error('current_password')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <x-input name="password" label="Password Baru" type="password" required hint="Minimal 8 karakter." autocomplete="new-password" />
            <x-input name="password_confirmation" label="Konfirmasi Password Baru" type="password" required autocomplete="new-password" />

            <div class="flex items-center gap-2 pt-1">
                <x-btn type="submit" variant="primary">Perbarui Password</x-btn>
                <x-btn :href="route('dashboard')" variant="ghost">Batal</x-btn>
            </div>
        </form>
    </x-card>
</div>
@endsection
