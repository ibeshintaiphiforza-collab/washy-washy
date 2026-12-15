@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <x-card title="Ubah Role" :subtitle="$role->name">
        @if ($role->is_system)
            <div class="mb-5 rounded-lg border border-slate-200 bg-slate-50 p-4">
                <p class="flex items-start gap-2 text-sm text-slate-600">
                    <x-icon name="shield-check" class="mt-0.5 h-4 w-4 flex-shrink-0 text-navy" />
                    <span>
                        Ini <span class="font-semibold text-navy">role bawaan sistem</span>.
                        Nama dan permission-nya masih bisa diubah, tapi slug-nya dikunci dan role ini tidak bisa dihapus.
                    </span>
                </p>
            </div>
        @endif

        <form method="POST" action="{{ route('roles.update', $role) }}">
            @csrf
            @method('PUT')

            @include('roles._form', [
                'role' => $role,
                'grupPermission' => $grupPermission,
                'terpilih' => $terpilih,
                'labelSimpan' => 'Simpan Perubahan',
            ])
        </form>
    </x-card>

    {{-- ==================== ZONA HAPUS ==================== --}}
    <x-card title="Hapus Role" subtitle="Role hanya bisa dihapus kalau tidak dipakai pengguna mana pun.">
        @if ($role->is_system)
            <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                Role bawaan sistem tidak bisa dihapus.
            </p>
        @elseif ($role->users()->exists())
            <p class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Role ini masih dipakai oleh <span class="font-semibold">{{ number_format($role->users()->count(), 0, ',', '.') }}</span>
                pengguna. Pindahkan mereka ke role lain sebelum menghapus.
            </p>
        @else
            <p class="text-sm text-slate-600">
                Role ini tidak dipakai pengguna mana pun, jadi aman untuk dihapus.
            </p>

            <form method="POST" action="{{ route('roles.destroy', $role) }}" class="mt-4">
                @csrf
                @method('DELETE')

                <x-btn
                    type="submit"
                    variant="danger"
                    icon="trash"
                    onclick="return confirm('Hapus role {{ $role->name }}? Tindakan ini tidak bisa dibatalkan.')"
                >
                    Hapus Role
                </x-btn>
            </form>
        @endif
    </x-card>
</div>
@endsection
