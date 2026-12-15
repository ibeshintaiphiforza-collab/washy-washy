@extends('layouts.app')

@php
    $diriSendiri = fn ($user) => $user->id === auth()->id();
@endphp

@section('content')
<div class="space-y-6">

    {{-- ==================== RINGKASAN ==================== --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Total Pengguna"
            :value="number_format($users->total(), 0, ',', '.')"
            icon="users"
            tone="navy"
            hint="Sesuai filter yang aktif"
        />

        <x-stat-card
            label="Akun Aktif"
            :value="number_format($jumlahAktif, 0, ',', '.')"
            icon="check-badge"
            tone="teal"
            hint="Bisa masuk ke aplikasi"
        />

        <x-stat-card
            label="Akun Nonaktif"
            :value="number_format($jumlahNonaktif, 0, ',', '.')"
            icon="lock-closed"
            tone="amber"
            hint="Akses masuk dicabut"
        />
    </div>

    {{-- ==================== DAFTAR PENGGUNA ==================== --}}
    <x-card title="Daftar Pengguna" subtitle="Akun yang bisa masuk ke aplikasi." :padding="false">
        <x-slot:actions>
            @can('users.manage')
                <x-btn :href="route('users.create')" variant="primary" size="sm" icon="plus">Pengguna Baru</x-btn>
            @endcan
        </x-slot:actions>

        <form method="GET" action="{{ route('users.index') }}" class="border-b border-slate-200 bg-slate-50/60 px-5 py-4">
            <div class="grid gap-3 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <x-input
                        name="q"
                        :value="$filters['q']"
                        placeholder="Cari nama, username, atau email…"
                        icon="magnifying-glass"
                        aria-label="Cari pengguna"
                    />
                </div>

                <div class="sm:col-span-3">
                    <x-select
                        name="role"
                        :value="$filters['role']"
                        :options="$roles->pluck('name', 'id')->all()"
                        with-empty
                        empty-label="Semua Role"
                        aria-label="Filter role"
                    />
                </div>

                <div class="sm:col-span-2">
                    <x-select
                        name="status"
                        :value="$filters['status']"
                        :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']"
                        with-empty
                        empty-label="Semua Status"
                        aria-label="Filter status"
                    />
                </div>

                <div class="flex items-center gap-2 sm:col-span-2">
                    <x-btn type="submit" variant="secondary" size="md" icon="funnel" class="w-full">Terapkan</x-btn>

                    @if ($filters['q'] !== '' || $filters['role'] || $filters['status'])
                        <x-btn :href="route('users.index')" variant="ghost" size="md" class="flex-shrink-0">Reset</x-btn>
                    @endif
                </div>
            </div>
        </form>

        @if ($users->isEmpty())
            <x-empty-state
                title="Belum ada pengguna"
                message="Tambahkan akun untuk kasir atau operator produksi."
                icon="users"
                :action-label="auth()->user()->can('users.manage') ? 'Tambah Pengguna' : null"
                :action-href="auth()->user()->can('users.manage') ? route('users.create') : null"
            />
        @else
            {{-- Tabel untuk layar >= sm --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/60">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Pengguna</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Username</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Role</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Outlet</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Login Terakhir</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $user)
                        <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($user->avatar_path)
                                        <img
                                            src="{{ Storage::url($user->avatar_path) }}"
                                            alt="{{ $user->name }}"
                                            class="h-9 w-9 flex-shrink-0 rounded-full object-cover"
                                        >
                                    @else
                                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-navy text-xs font-semibold text-white">
                                            {{ $user->initials() }}
                                        </span>
                                    @endif

                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-navy">{{ $user->name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $user->email ?: 'Tanpa email' }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="font-mono text-xs text-slate-600">{{ '@'.$user->username }}</span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3">
                                <x-badge :color="$user->role?->isAdmin() ? 'navy' : 'teal'">
                                    {{ $user->role?->name ?? 'Tanpa role' }}
                                </x-badge>
                            </td>

                            <td class="max-w-[180px] truncate px-5 py-3 text-slate-600">
                                {{ $user->outlet?->name ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3">
                                <x-badge :color="$user->is_active ? 'emerald' : 'rose'" dot>
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </x-badge>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">
                                {{ $user->last_login_at ? tanggal_indo($user->last_login_at) : 'Belum pernah masuk' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @can('users.manage')
                                    <div class="flex items-center justify-end gap-1">
                                        @if (! $diriSendiri($user))
                                            <form method="POST" action="{{ route('users.toggle', $user) }}">
                                                @csrf
                                                @method('PATCH')

                                                <x-btn
                                                    type="submit"
                                                    variant="ghost"
                                                    size="sm"
                                                    :icon="$user->is_active ? 'lock-closed' : 'check-circle'"
                                                    :title="$user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun'"
                                                >
                                                    <span class="sr-only sm:not-sr-only">
                                                        {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </span>
                                                </x-btn>
                                            </form>
                                        @else
                                            <x-badge color="slate">Akun Anda</x-badge>
                                        @endif

                                        <x-btn :href="route('users.edit', $user)" variant="ghost" size="sm" icon="pencil">
                                            <span class="sr-only sm:not-sr-only">Ubah</span>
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
                @foreach ($users as $user)
                    <div class="px-4 py-3.5">
                        <div class="flex items-start gap-3">
                            @if ($user->avatar_path)
                                <img src="{{ Storage::url($user->avatar_path) }}" alt="{{ $user->name }}" class="h-10 w-10 flex-shrink-0 rounded-full object-cover">
                            @else
                                <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-navy text-xs font-semibold text-white">
                                    {{ $user->initials() }}
                                </span>
                            @endif

                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-navy">{{ $user->name }}</p>
                                        <p class="truncate font-mono text-xs text-slate-500">{{ '@'.$user->username }}</p>
                                    </div>

                                    <x-badge :color="$user->is_active ? 'emerald' : 'rose'" dot>
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </div>

                                <div class="mt-2 space-y-0.5">
                                    <x-kartu-baris label="Role" :value="$user->role?->name ?? 'Tanpa role'" />
                                    <x-kartu-baris label="Outlet" :value="$user->outlet?->name ?? '—'" />
                                    <x-kartu-baris
                                        label="Login terakhir"
                                        :value="$user->last_login_at ? tanggal_indo($user->last_login_at, withTime: false) : 'Belum pernah'"
                                    />
                                </div>
                            </div>
                        </div>

                        @can('users.manage')
                            <div class="mt-3 flex gap-2">
                                <x-btn :href="route('users.edit', $user)" variant="secondary" size="sm" class="flex-1">Ubah</x-btn>

                                @if (! $diriSendiri($user))
                                    <form method="POST" action="{{ route('users.toggle', $user) }}" class="flex-1">
                                        @csrf
                                        @method('PATCH')

                                        <x-btn type="submit" variant="ghost" size="sm" full>
                                            {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </x-btn>
                                    </form>
                                @endif
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>

            <x-pagination :paginator="$users" />
        @endif
    </x-card>
</div>
@endsection
