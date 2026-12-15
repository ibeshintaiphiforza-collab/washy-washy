@extends('layouts.app')

@php
    $diriSendiri = $user->id === auth()->id();
@endphp

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <x-card title="Ubah Pengguna" :subtitle="$user->name.' · @'.$user->username">
        <form method="POST" action="{{ route('users.update', $user) }}">
            @csrf
            @method('PUT')

            @include('users._form', [
                'user' => $user,
                'roles' => $roles,
                'outlets' => $outlets,
                'adminTerakhir' => $adminTerakhir,
                'labelSimpan' => 'Simpan Perubahan',
            ])
        </form>
    </x-card>

    {{-- ==================== ZONA BERBAHAYA ==================== --}}
    <x-card title="Hapus Pengguna" subtitle="Riwayat order yang pernah dibuat tetap tersimpan.">
        @if ($diriSendiri)
            <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                Ini akun Anda sendiri. Akun yang sedang dipakai tidak bisa dihapus dari halaman ini.
            </p>
        @elseif ($adminTerakhir)
            <p class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                {{ $user->name }} adalah satu-satunya admin yang tersisa, jadi akun ini tidak bisa dihapus.
            </p>
        @else
            <p class="text-sm text-slate-600">
                Menghapus akun akan mencabut akses masuk pengguna ini. Order dan pembayaran yang pernah
                ditanganinya tetap tercatat, hanya tanpa nama kasir.
            </p>

            <form method="POST" action="{{ route('users.destroy', $user) }}" class="mt-4">
                @csrf
                @method('DELETE')

                <x-btn
                    type="submit"
                    variant="danger"
                    icon="trash"
                    onclick="return confirm('Hapus pengguna {{ $user->name }}? Tindakan ini tidak bisa dibatalkan.')"
                >
                    Hapus Pengguna
                </x-btn>
            </form>
        @endif
    </x-card>
</div>
@endsection
