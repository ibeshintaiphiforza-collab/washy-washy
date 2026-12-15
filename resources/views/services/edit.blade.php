@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <x-card title="Ubah Layanan" :subtitle="$service->name">
        <form method="POST" action="{{ route('services.update', $service) }}">
            @csrf
            @method('PUT')

            @include('services._form', [
                'service' => $service,
                'categories' => $categories,
                'labelSimpan' => 'Simpan Perubahan',
            ])
        </form>
    </x-card>

    {{-- ==================== ZONA HAPUS ==================== --}}
    <x-card title="Hapus Layanan" subtitle="Hanya bisa dihapus kalau belum pernah dipakai di order.">
        @if ($jumlahOrderItem > 0)
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                <p class="flex items-start gap-2 text-sm text-amber-800">
                    <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 flex-shrink-0" />
                    <span>
                        Layanan ini sudah dipakai pada <span class="font-semibold">{{ number_format($jumlahOrderItem, 0, ',', '.') }}</span>
                        item order, jadi tidak bisa dihapus. Nonaktifkan saja supaya tidak muncul lagi di kasir —
                        riwayat nota lama tetap utuh.
                    </span>
                </p>
            </div>

            @can('services.manage')
                @if ($service->is_active)
                    <form method="POST" action="{{ route('services.toggle', $service) }}" class="mt-4">
                        @csrf
                        @method('PATCH')
                        <x-btn type="submit" variant="secondary" icon="eye-slash">Nonaktifkan Layanan</x-btn>
                    </form>
                @endif
            @endcan
        @else
            <p class="text-sm text-slate-600">
                Layanan ini belum pernah dipakai di order mana pun, jadi aman untuk dihapus permanen.
            </p>

            <form method="POST" action="{{ route('services.destroy', $service) }}" class="mt-4">
                @csrf
                @method('DELETE')

                <x-btn
                    type="submit"
                    variant="danger"
                    icon="trash"
                    onclick="return confirm('Hapus layanan {{ $service->name }}? Tindakan ini tidak bisa dibatalkan.')"
                >
                    Hapus Layanan
                </x-btn>
            </form>
        @endif
    </x-card>
</div>
@endsection
