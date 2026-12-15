@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <x-card title="Log Aktivitas" subtitle="Rekam jejak perubahan data dan aktivitas pengguna." :padding="false">
        <form method="GET" action="{{ route('activity-logs.index') }}" class="border-b border-slate-200 bg-slate-50/60 px-5 py-4">
            <div class="grid gap-3 sm:grid-cols-12">
                <div class="sm:col-span-4">
                    <x-input
                        name="q"
                        :value="$filters['q']"
                        placeholder="Cari keterangan…"
                        icon="magnifying-glass"
                        aria-label="Cari keterangan log"
                    />
                </div>

                <div class="sm:col-span-3">
                    <x-select
                        name="user"
                        :value="$filters['user']"
                        :options="$pengguna->pluck('name', 'id')->all()"
                        with-empty
                        empty-label="Semua Pengguna"
                        aria-label="Filter pengguna"
                    />
                </div>

                <div class="sm:col-span-2">
                    <x-select
                        name="aksi"
                        :value="$filters['aksi']"
                        :options="$daftarAksi"
                        with-empty
                        empty-label="Semua Aksi"
                        aria-label="Filter aksi"
                    />
                </div>

                <div class="sm:col-span-3">
                    <div class="grid grid-cols-2 gap-2">
                        <x-input name="dari" type="date" :value="$filters['dari']" aria-label="Tanggal mulai" />
                        <x-input name="sampai" type="date" :value="$filters['sampai']" aria-label="Tanggal akhir" />
                    </div>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-btn type="submit" variant="secondary" size="sm" icon="funnel">Terapkan Filter</x-btn>

                @if ($filters['q'] !== '' || $filters['user'] || $filters['aksi'] || $filters['dari'] || $filters['sampai'])
                    <x-btn :href="route('activity-logs.index')" variant="ghost" size="sm">Reset</x-btn>
                @endif

                <span class="ml-auto text-xs text-slate-500">
                    Menampilkan {{ number_format($logs->count(), 0, ',', '.') }} dari
                    {{ number_format($logs->total(), 0, ',', '.') }} catatan
                </span>
            </div>
        </form>

        @if ($logs->isEmpty())
            <x-empty-state
                title="Belum ada aktivitas"
                message="Perubahan data pelanggan, layanan, pengguna, dan order akan tercatat di sini."
                icon="list-bullet"
            />
        @else
            {{-- Tabel untuk layar >= sm --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/60">
                    <tr>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Waktu</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Pengguna</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Keterangan</th>
                        <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">IP</th>
                        <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Detail</th>
                    </tr>
                </thead>

                {{-- rincian: { [id log]: true } — state dibagi lewat satu tbody
                     supaya baris detail (tr terpisah) bisa ikut membuka. --}}
                <tbody x-data="{ rincian: {} }" class="divide-y divide-slate-100">
                    @foreach ($logs as $log)
                        <tr class="align-top transition-colors duration-150 hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">
                                {{ tanggal_indo($log->created_at) }}
                            </td>

                            <td class="px-5 py-3">
                                @if ($log->user)
                                    <p class="text-sm font-medium text-navy">{{ $log->user->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $log->user->role?->name ?? 'Tanpa role' }}</p>
                                @else
                                    <span class="text-sm text-slate-400">Sistem</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-3">
                                <x-badge :color="$log->actionColor()">{{ $log->actionLabel() }}</x-badge>
                            </td>

                            <td class="px-5 py-3 text-sm text-slate-600">{{ $log->description }}</td>

                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="font-mono text-xs text-slate-500">{{ $log->ip_address ?: '—' }}</span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @if ($log->properties)
                                    <button
                                        type="button"
                                        x-on:click="rincian[{{ $log->id }}] = ! rincian[{{ $log->id }}]"
                                        class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-teal transition-colors duration-150 hover:bg-teal-50"
                                        x-bind:aria-expanded="rincian[{{ $log->id }}] ? 'true' : 'false'"
                                    >
                                        <x-icon
                                            name="chevron-down"
                                            class="h-3.5 w-3.5 transition-transform duration-150"
                                            x-bind:class="rincian[{{ $log->id }}] ? 'rotate-180' : ''"
                                        />
                                        <span x-text="rincian[{{ $log->id }}] ? 'Tutup' : 'Lihat'"></span>
                                    </button>
                                @else
                                    <span class="text-xs text-slate-300">—</span>
                                @endif
                            </td>
                        </tr>

                        @if ($log->properties)
                            <tr x-show="rincian[{{ $log->id }}]" x-cloak class="bg-slate-50/70">
                                <td colspan="6" class="px-5 py-4">
                                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Rincian Perubahan
                                    </p>

                                    @if (isset($log->properties['sebelum']) || isset($log->properties['sesudah']))
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <div class="rounded-lg border border-rose-200 bg-rose-50/70 p-3">
                                                <p class="mb-1.5 text-xs font-semibold text-rose-700">Sebelum</p>
                                                <dl class="space-y-1">
                                                    @foreach (($log->properties['sebelum'] ?? []) as $kolom => $nilai)
                                                        <div class="flex items-start justify-between gap-3 text-xs">
                                                            <dt class="font-mono text-rose-700">{{ $kolom }}</dt>
                                                            <dd class="text-right text-slate-600">{{ is_scalar($nilai) || $nilai === null ? ($nilai ?? '—') : json_encode($nilai) }}</dd>
                                                        </div>
                                                    @endforeach
                                                </dl>
                                            </div>

                                            <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-3">
                                                <p class="mb-1.5 text-xs font-semibold text-emerald-700">Sesudah</p>
                                                <dl class="space-y-1">
                                                    @foreach (($log->properties['sesudah'] ?? []) as $kolom => $nilai)
                                                        <div class="flex items-start justify-between gap-3 text-xs">
                                                            <dt class="font-mono text-emerald-700">{{ $kolom }}</dt>
                                                            <dd class="text-right text-slate-600">{{ is_scalar($nilai) || $nilai === null ? ($nilai ?? '—') : json_encode($nilai) }}</dd>
                                                        </div>
                                                    @endforeach
                                                </dl>
                                            </div>
                                        </div>
                                    @else
                                        <dl class="space-y-1">
                                            @foreach ($log->properties as $kunci => $nilai)
                                                <div class="flex items-start justify-between gap-3 text-xs">
                                                    <dt class="font-mono text-slate-500">{{ $kunci }}</dt>
                                                    <dd class="text-right text-slate-600">{{ is_scalar($nilai) || $nilai === null ? ($nilai ?? '—') : json_encode($nilai) }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
                </table>
            </div>

            {{-- Kartu untuk layar sempit --}}
            <div class="divide-y divide-slate-100 sm:hidden">
                @foreach ($logs as $log)
                    <div x-data="{ rinci: false }" class="px-4 py-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm text-navy">{{ $log->description }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $log->user?->name ?? 'Sistem' }}
                                    &middot; {{ tanggal_indo($log->created_at) }}
                                </p>
                            </div>

                            <x-badge :color="$log->actionColor()">{{ $log->actionLabel() }}</x-badge>
                        </div>

                        <div class="mt-2 flex items-center justify-between gap-3">
                            <span class="font-mono text-xs text-slate-400">{{ $log->ip_address ?: 'IP tidak tercatat' }}</span>

                            @if ($log->properties)
                                <button
                                    type="button"
                                    x-on:click="rinci = ! rinci"
                                    class="text-xs font-medium text-teal"
                                >
                                    <span x-text="rinci ? 'Tutup detail' : 'Lihat detail'"></span>
                                </button>
                            @endif
                        </div>

                        @if ($log->properties)
                            <div x-show="rinci" x-cloak class="mt-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                @if (isset($log->properties['sebelum']) || isset($log->properties['sesudah']))
                                    <p class="text-xs font-semibold text-rose-700">Sebelum</p>
                                    <dl class="mt-1 space-y-0.5">
                                        @foreach (($log->properties['sebelum'] ?? []) as $kolom => $nilai)
                                            <div class="flex justify-between gap-3 text-xs">
                                                <dt class="font-mono text-slate-500">{{ $kolom }}</dt>
                                                <dd class="text-right text-slate-600">{{ is_scalar($nilai) || $nilai === null ? ($nilai ?? '—') : json_encode($nilai) }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>

                                    <p class="mt-2 text-xs font-semibold text-emerald-700">Sesudah</p>
                                    <dl class="mt-1 space-y-0.5">
                                        @foreach (($log->properties['sesudah'] ?? []) as $kolom => $nilai)
                                            <div class="flex justify-between gap-3 text-xs">
                                                <dt class="font-mono text-slate-500">{{ $kolom }}</dt>
                                                <dd class="text-right text-slate-600">{{ is_scalar($nilai) || $nilai === null ? ($nilai ?? '—') : json_encode($nilai) }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @else
                                    <dl class="space-y-0.5">
                                        @foreach ($log->properties as $kunci => $nilai)
                                            <div class="flex justify-between gap-3 text-xs">
                                                <dt class="font-mono text-slate-500">{{ $kunci }}</dt>
                                                <dd class="text-right text-slate-600">{{ is_scalar($nilai) || $nilai === null ? ($nilai ?? '—') : json_encode($nilai) }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <x-pagination :paginator="$logs" />
        @endif
    </x-card>
</div>
@endsection
