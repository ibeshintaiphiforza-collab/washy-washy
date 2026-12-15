@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- ==================== RINGKASAN ==================== --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card
            label="Total Role"
            :value="number_format($roles->count(), 0, ',', '.')"
            icon="shield-check"
            tone="navy"
        />

        <x-stat-card
            label="Role Bawaan Sistem"
            :value="number_format($roles->where('is_system', true)->count(), 0, ',', '.')"
            icon="lock-closed"
            tone="amber"
            hint="Tidak bisa dihapus"
        />

        <x-stat-card
            label="Total Permission"
            :value="number_format($totalPermission, 0, ',', '.')"
            icon="key"
            tone="teal"
            hint="Hak akses yang tersedia"
        />
    </div>

    {{-- ==================== DAFTAR ROLE ==================== --}}
    <x-card title="Role & Permission" subtitle="Atur hak akses tiap jenis pengguna." :padding="false">
        <x-slot:actions>
            @can('roles.manage')
                <x-btn :href="route('roles.create')" variant="primary" size="sm" icon="plus">Role Baru</x-btn>
            @endcan
        </x-slot:actions>

        @if ($roles->isEmpty())
            <x-empty-state
                title="Belum ada role"
                message="Role menentukan modul apa saja yang bisa dibuka pengguna."
                icon="shield-check"
                :action-label="auth()->user()->can('roles.manage') ? 'Tambah Role' : null"
                :action-href="auth()->user()->can('roles.manage') ? route('roles.create') : null"
            />
        @else
            {{-- Tabel untuk layar >= sm --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/60">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Role</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Slug</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Pengguna</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Permission</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @foreach ($roles as $role)
                        <tr class="transition-colors duration-150 hover:bg-slate-50/70">
                            <td class="max-w-[260px] px-5 py-3">
                                <p class="truncate font-medium text-navy">{{ $role->name }}</p>
                                @if ($role->description)
                                    <p class="mt-0.5 truncate text-xs text-slate-500">{{ $role->description }}</p>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-3">
                                <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-600">{{ $role->slug }}</code>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right text-slate-600 tabular-nums">
                                {{ number_format($role->users_count, 0, ',', '.') }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right text-slate-600 tabular-nums">
                                {{ number_format($role->permissions_count, 0, ',', '.') }} / {{ number_format($totalPermission, 0, ',', '.') }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3">
                                @if ($role->is_system)
                                    <x-badge color="navy" icon="lock-closed">Sistem</x-badge>
                                @else
                                    <x-badge color="slate">Kustom</x-badge>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @can('roles.manage')
                                    <div class="flex items-center justify-end gap-1">
                                        <x-btn :href="route('roles.edit', $role)" variant="ghost" size="sm" icon="pencil">
                                            <span class="sr-only sm:not-sr-only">Ubah</span>
                                        </x-btn>

                                        @if (! $role->is_system && $role->users_count === 0)
                                            <form method="POST" action="{{ route('roles.destroy', $role) }}">
                                                @csrf
                                                @method('DELETE')

                                                <x-btn
                                                    type="submit"
                                                    variant="ghost"
                                                    size="sm"
                                                    icon="trash"
                                                    class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                                    onclick="return confirm('Hapus role {{ $role->name }}? Tindakan ini tidak bisa dibatalkan.')"
                                                >
                                                    <span class="sr-only sm:not-sr-only">Hapus</span>
                                                </x-btn>
                                            </form>
                                        @endif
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
                @foreach ($roles as $role)
                    <div class="px-4 py-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-navy">{{ $role->name }}</p>
                                <p class="mt-0.5 truncate font-mono text-xs text-slate-500">{{ $role->slug }}</p>
                            </div>

                            @if ($role->is_system)
                                <x-badge color="navy">Sistem</x-badge>
                            @else
                                <x-badge color="slate">Kustom</x-badge>
                            @endif
                        </div>

                        @if ($role->description)
                            <p class="mt-2 line-clamp-2 text-xs text-slate-500">{{ $role->description }}</p>
                        @endif

                        <div class="mt-2.5 space-y-0.5">
                            <x-kartu-baris label="Pengguna" :value="number_format($role->users_count, 0, ',', '.').' orang'" />
                            <x-kartu-baris label="Permission" :value="number_format($role->permissions_count, 0, ',', '.').' dari '.number_format($totalPermission, 0, ',', '.')" />
                        </div>

                        @can('roles.manage')
                            <div class="mt-3 flex gap-2">
                                <x-btn :href="route('roles.edit', $role)" variant="secondary" size="sm" class="flex-1">Ubah</x-btn>

                                @if (! $role->is_system && $role->users_count === 0)
                                    <form method="POST" action="{{ route('roles.destroy', $role) }}" class="flex-1">
                                        @csrf
                                        @method('DELETE')

                                        <x-btn
                                            type="submit"
                                            variant="ghost"
                                            size="sm"
                                            full
                                            class="text-rose-600"
                                            onclick="return confirm('Hapus role {{ $role->name }}?')"
                                        >
                                            Hapus
                                        </x-btn>
                                    </form>
                                @endif
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>
</div>
@endsection
