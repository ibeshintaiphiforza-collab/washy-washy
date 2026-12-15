@extends('layouts.app')

@section('content')
<div class="space-y-5" x-data="{ modalBayar: false, modalBatal: false, modalStatus: false }">

    {{-- ===================== HEADER AKSI ===================== --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <x-badge :color="$order->status->color()" class="text-sm">
                {{ $order->status->label() }}
            </x-badge>

            <x-badge :color="$order->payment_status->color()">
                {{ $order->payment_status->label() }}
            </x-badge>

            @if ($order->express_flag)
                <x-badge color="amber" icon="bolt">Express</x-badge>
            @endif

            @if ($order->is_overdue)
                <x-badge color="rose" icon="exclamation-triangle">Terlambat</x-badge>
            @endif
        </div>

        <div class="flex flex-wrap gap-2">
            @can('orders.print')
                <x-btn :href="route('orders.nota', $order)" target="_blank" variant="secondary" size="sm" icon="printer">
                    Cetak Nota
                </x-btn>
            @endcan

            @can('orders.update')
                @if ($order->bisaDiedit())
                    <x-btn :href="route('orders.edit', $order)" variant="secondary" size="sm" icon="pencil">
                        Ubah Order
                    </x-btn>
                @endif
            @endcan

            @can('payments.process')
                @if ($order->payment_status !== \App\Support\PaymentStatus::Lunas && $order->status !== \App\Support\OrderStatus::Dibatalkan)
                    <x-btn type="button" variant="primary" size="sm" icon="banknotes" x-on:click="modalBayar = true">
                        Tambah Pembayaran
                    </x-btn>
                @endif
            @endcan

            @can('orders.delete')
                @if (! $order->status->isFinal())
                    <x-btn type="button" variant="danger" size="sm" icon="x-circle" x-on:click="modalBatal = true">
                        Batalkan
                    </x-btn>
                @endif
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        {{-- ===================== KOLOM KIRI ===================== --}}
        <div class="space-y-5 lg:col-span-2">

            {{-- Info order --}}
            <x-card title="Informasi Order">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Nomor Invoice</dt>
                        <dd class="mt-0.5 font-mono text-sm font-medium text-navy">{{ $order->invoice_no }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Outlet</dt>
                        <dd class="mt-0.5 text-sm text-navy">{{ $order->outlet?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Tanggal Order</dt>
                        <dd class="mt-0.5 text-sm text-navy">{{ tanggal_indo($order->order_date) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Estimasi Selesai</dt>
                        <dd class="mt-0.5 text-sm {{ $order->is_overdue ? 'font-medium text-rose-600' : 'text-navy' }}">
                            {{ tanggal_indo($order->estimated_done_at) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Kasir</dt>
                        <dd class="mt-0.5 text-sm text-navy">{{ $order->creator?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Diambil Pada</dt>
                        <dd class="mt-0.5 text-sm text-navy">
                            {{ $order->picked_up_at ? tanggal_indo($order->picked_up_at) : 'Belum diambil' }}
                        </dd>
                    </div>
                </dl>

                @if ($order->notes)
                    <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                        <p class="text-xs font-medium text-slate-500">Catatan Order</p>
                        <p class="mt-1 text-sm text-slate-700">{{ $order->notes }}</p>
                    </div>
                @endif

                @if ($order->internal_notes)
                    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3.5">
                        <p class="text-xs font-medium text-amber-700">Catatan Internal</p>
                        <p class="mt-1 text-sm text-amber-800">{{ $order->internal_notes }}</p>
                    </div>
                @endif
            </x-card>

            {{-- Daftar item --}}
            <x-card title="Rincian Layanan" :padding="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50/60">
                            <tr>
                                <th class="px-5 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Layanan</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Qty</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Harga</th>
                                <th class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-5 py-3">
                                        <span class="font-medium text-navy">{{ $item->service_name }}</span>
                                        @if ($item->notes)
                                            <span class="mt-0.5 block text-xs text-slate-500">{{ $item->notes }}</span>
                                        @endif
                                        {{-- Snapshot harga: harga layanan bisa berubah, nota lama tidak --}}
                                        <span class="mt-0.5 block text-[11px] text-slate-400">Harga saat transaksi</span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ $item->qty_label }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ rupiah($item->price) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums text-navy">{{ rupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Ringkasan biaya --}}
                <div class="border-t border-slate-200 bg-slate-50/60 px-5 py-4">
                    <dl class="ml-auto max-w-xs space-y-1.5 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-600">Subtotal</dt>
                            <dd class="tabular-nums text-navy">{{ rupiah($order->subtotal) }}</dd>
                        </div>

                        @if ((float) $order->discount_amount > 0)
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-600">
                                    Diskon
                                    @if ((float) $order->discount_percent > 0)
                                        ({{ rtrim(rtrim(number_format($order->discount_percent, 2, ',', '.'), '0'), ',') }}%)
                                    @endif
                                </dt>
                                <dd class="tabular-nums text-rose-600">− {{ rupiah($order->discount_amount) }}</dd>
                            </div>
                        @endif

                        @if ((float) $order->tax_amount > 0)
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-600">Pajak</dt>
                                <dd class="tabular-nums text-navy">{{ rupiah($order->tax_amount) }}</dd>
                            </div>
                        @endif

                        <div class="flex justify-between gap-4 border-t border-slate-200 pt-2">
                            <dt class="text-base font-semibold text-navy">Total</dt>
                            <dd class="text-base font-semibold tabular-nums text-teal">{{ rupiah($order->total) }}</dd>
                        </div>

                        @if ($bolehLihatNominal)
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-600">Sudah Dibayar</dt>
                                <dd class="tabular-nums text-navy">{{ rupiah($order->paid_amount) }}</dd>
                            </div>

                            @if ((float) $order->change_amount > 0)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-slate-600">Kembalian</dt>
                                    <dd class="tabular-nums text-emerald-600">{{ rupiah($order->change_amount) }}</dd>
                                </div>
                            @endif

                            @if ($order->remaining_amount > 0)
                                <div class="flex justify-between gap-4">
                                    <dt class="font-medium text-rose-600">Sisa Tagihan</dt>
                                    <dd class="font-medium tabular-nums text-rose-600">{{ rupiah($order->remaining_amount) }}</dd>
                                </div>
                            @endif
                        @endif
                    </dl>
                </div>
            </x-card>

            {{-- Riwayat pembayaran --}}
            @if ($bolehLihatNominal)
                <x-card title="Riwayat Pembayaran" :padding="false">
                    @if ($order->payments->isEmpty())
                        <x-empty-state title="Belum ada pembayaran" message="Pembayaran yang dicatat akan muncul di sini." icon="banknotes" />
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach ($order->payments->sortByDesc('paid_at') as $bayar)
                                <div class="flex items-start justify-between gap-4 px-5 py-3.5">
                                    <div class="flex items-start gap-3">
                                        <span class="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                            <x-icon name="banknotes" class="h-4 w-4" />
                                        </span>
                                        <div>
                                            <p class="text-sm font-medium text-navy">{{ $bayar->method->label() }}</p>
                                            <p class="text-xs text-slate-500">
                                                {{ tanggal_indo($bayar->paid_at) }}
                                                &middot; oleh {{ $bayar->user?->name ?? 'Pengguna dihapus' }}
                                            </p>
                                            @if ($bayar->reference)
                                                <p class="mt-0.5 font-mono text-xs text-slate-500">Ref: {{ $bayar->reference }}</p>
                                            @endif
                                            @if ($bayar->notes)
                                                <p class="mt-0.5 text-xs text-slate-500">{{ $bayar->notes }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    <span class="whitespace-nowrap text-sm font-semibold tabular-nums text-emerald-600">
                                        + {{ rupiah($bayar->amount) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            @endif
        </div>

        {{-- ===================== KOLOM KANAN ===================== --}}
        <div class="space-y-5">

            {{-- Data pelanggan --}}
            <x-card title="Pelanggan">
                @if ($order->customer)
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-full bg-navy text-sm font-semibold text-white">
                            {{ strtoupper(mb_substr($order->customer->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-navy">{{ $order->customer->name }}</p>
                            <p class="truncate font-mono text-xs text-slate-500">{{ $order->customer->code }}</p>
                        </div>
                    </div>

                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex items-start gap-2.5">
                            <x-icon name="phone" class="mt-0.5 h-4 w-4 flex-shrink-0 text-slate-400" />
                            <span class="text-slate-700">{{ $order->customer->phone }}</span>
                        </div>

                        @if ($order->customer->address)
                            <div class="flex items-start gap-2.5">
                                <x-icon name="map-pin" class="mt-0.5 h-4 w-4 flex-shrink-0 text-slate-400" />
                                <span class="text-slate-700">{{ $order->customer->address }}</span>
                            </div>
                        @endif

                        @if ($order->customer->notes)
                            <div class="flex items-start gap-2.5">
                                <x-icon name="information-circle" class="mt-0.5 h-4 w-4 flex-shrink-0 text-slate-400" />
                                <span class="text-xs text-slate-600">{{ $order->customer->notes }}</span>
                            </div>
                        @endif
                    </dl>

                    @can('customers.view')
                        <x-btn :href="route('customers.show', $order->customer)" variant="ghost" size="sm" class="mt-3" icon="arrow-right">
                            Lihat Riwayat Pelanggan
                        </x-btn>
                    @endcan
                @else
                    <p class="text-sm text-slate-500">Data pelanggan tidak tersedia.</p>
                @endif
            </x-card>

            {{-- Ubah status --}}
            @can('orders.change_status')
                @if ($opsiStatus !== [])
                    <x-card title="Ubah Status">
                        <p class="text-xs text-slate-500">Status saat ini: <span class="font-medium text-navy">{{ $order->status->label() }}</span></p>

                        <form method="POST" action="{{ route('orders.status', $order) }}" class="mt-3 space-y-3">
                            @csrf

                            <div class="space-y-2">
                                @foreach ($opsiStatus as $status)
                                    <button
                                        type="submit"
                                        name="status"
                                        value="{{ $status->value }}"
                                        class="flex w-full items-center justify-between gap-3 rounded-lg border border-slate-300 px-3.5 py-2.5 text-left text-sm transition-colors duration-150 hover:border-teal hover:bg-teal-50"
                                        @if ($status === \App\Support\OrderStatus::Dibatalkan)
                                            onclick="return confirm('Batalkan order ini? Tindakan ini tidak bisa dibatalkan.')"
                                        @endif
                                    >
                                        <span class="flex items-center gap-2.5">
                                            <x-icon :name="$status->icon()" class="h-4 w-4 text-slate-400" />
                                            <span class="font-medium text-navy">{{ $status->label() }}</span>
                                        </span>
                                        <x-icon name="chevron-right" class="h-4 w-4 text-slate-300" />
                                    </button>
                                @endforeach
                            </div>

                            @if (in_array(\App\Support\OrderStatus::Dibatalkan, $opsiStatus, true))
                                <div>
                                    <label for="notes" class="mb-1.5 block text-xs font-medium text-slate-600">
                                        Alasan (wajib untuk pembatalan)
                                    </label>
                                    <input
                                        type="text"
                                        name="notes"
                                        id="notes"
                                        placeholder="mis. pelanggan membatalkan via telepon"
                                        class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-navy placeholder:text-slate-400 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                                    >
                                </div>
                            @endif
                        </form>
                    </x-card>
                @endif
            @endcan

            {{-- Timeline status --}}
            <x-card title="Riwayat Status" :padding="false">
                @if ($order->statusLogs->isEmpty())
                    <x-empty-state title="Belum ada riwayat" message="Perubahan status akan tercatat di sini." icon="clock" />
                @else
                    <ol class="space-y-0 px-5 py-4">
                        @foreach ($order->statusLogs as $index => $log)
                            <li class="relative flex gap-3 pb-5 last:pb-0">
                                {{-- Garis penghubung --}}
                                @if (! $loop->last)
                                    <span class="absolute left-[15px] top-8 h-full w-px bg-slate-200"></span>
                                @endif

                                <span class="relative z-10 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-teal-50 text-teal">
                                    <x-icon :name="$log->to_status->icon()" class="h-4 w-4" />
                                </span>

                                <div class="min-w-0 flex-1 pt-1">
                                    <p class="text-sm font-medium text-navy">
                                        {{ $log->to_status->label() }}
                                        @if ($log->from_status)
                                            <span class="font-normal text-slate-400">dari {{ $log->from_status->label() }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ tanggal_indo($log->created_at) }}
                                        @if ($log->user)
                                            &middot; {{ $log->user->name }}
                                        @endif
                                    </p>
                                    @if ($log->notes)
                                        <p class="mt-1 rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs text-slate-600">{{ $log->notes }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-card>
        </div>
    </div>

    {{-- ===================== MODAL: TAMBAH PEMBAYARAN ===================== --}}
    @can('payments.process')
        @if ($order->payment_status !== \App\Support\PaymentStatus::Lunas && $order->status !== \App\Support\OrderStatus::Dibatalkan)
            <div x-show="modalBayar" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
                <div x-show="modalBayar" x-transition.opacity x-on:click="modalBayar = false" class="fixed inset-0 bg-navy/40 backdrop-blur-sm"></div>

                <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
                    <div x-show="modalBayar" x-transition class="relative w-full max-w-lg rounded-xl bg-surface shadow-md">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                            <div>
                                <h3 class="text-base font-semibold text-navy">Tambah Pembayaran</h3>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    Sisa tagihan: <span class="font-medium text-rose-600">{{ rupiah($order->remaining_amount) }}</span>
                                </p>
                            </div>
                            <button type="button" x-on:click="modalBayar = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-navy" aria-label="Tutup">
                                <x-icon name="x-mark" class="h-5 w-5" />
                            </button>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('orders.pembayaran', $order) }}"
                            class="space-y-4 px-5 py-4"
                            x-data="{
                                metode: 'cash',
                                nominal: {{ (float) $order->remaining_amount }},
                                sisa: {{ (float) $order->remaining_amount }},
                                get kembalian() { return this.metode === 'cash' ? Math.round(this.nominal - this.sisa) : 0 },
                            }"
                        >
                            @csrf

                            <div>
                                <label class="mb-2 block text-sm font-medium text-navy">Metode Pembayaran</label>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ($metodePembayaran as $nilai => $label)
                                        <button
                                            type="button"
                                            x-on:click="metode = '{{ $nilai }}'"
                                            :class="metode === '{{ $nilai }}' ? 'border-teal bg-teal-50 text-teal' : 'border-slate-300 bg-surface text-slate-600 hover:border-slate-400'"
                                            class="rounded-lg border px-3.5 py-2.5 text-sm font-medium transition-colors duration-150"
                                        >
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>
                                <input type="hidden" name="method" :value="metode">
                            </div>

                            <div>
                                <label for="amount" class="mb-1.5 block text-sm font-medium text-navy">Nominal Diterima</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">Rp</span>
                                    <input
                                        type="number"
                                        name="amount"
                                        id="amount"
                                        min="1"
                                        step="any"
                                        x-model.number="nominal"
                                        required
                                        class="block w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-3 text-right text-lg font-semibold tabular-nums text-navy focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                                    >
                                </div>

                                <div x-show="metode === 'cash'" class="mt-2 flex items-center justify-between rounded-lg bg-slate-50 px-3.5 py-2.5">
                                    <span class="text-sm text-slate-600">Kembalian</span>
                                    <span class="text-base font-semibold tabular-nums" :class="kembalian < 0 ? 'text-rose-600' : 'text-emerald-600'">
                                        Rp <span x-text="Math.max(0, kembalian).toLocaleString('id-ID')"></span>
                                    </span>
                                </div>
                            </div>

                            <div x-show="metode !== 'cash'">
                                <label for="reference" class="mb-1.5 block text-sm font-medium text-navy">
                                    Nomor Referensi <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    name="reference"
                                    id="reference"
                                    placeholder="mis. TRF-20261215-001"
                                    class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-navy placeholder:text-slate-400 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                                >
                            </div>

                            <div>
                                <label for="catatan-bayar" class="mb-1.5 block text-sm font-medium text-navy">Catatan</label>
                                <input
                                    type="text"
                                    name="notes"
                                    id="catatan-bayar"
                                    placeholder="Opsional"
                                    class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-navy placeholder:text-slate-400 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                                >
                            </div>

                            <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 pt-4">
                                <x-btn type="button" variant="ghost" x-on:click="modalBayar = false">Batal</x-btn>
                                <x-btn type="submit" variant="primary" icon="check-circle">Simpan Pembayaran</x-btn>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endcan

    {{-- ===================== MODAL: BATALKAN ORDER ===================== --}}
    @can('orders.delete')
        @if (! $order->status->isFinal())
            <div x-show="modalBatal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
                <div x-show="modalBatal" x-transition.opacity x-on:click="modalBatal = false" class="fixed inset-0 bg-navy/40 backdrop-blur-sm"></div>

                <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
                    <div x-show="modalBatal" x-transition class="relative w-full max-w-lg rounded-xl bg-surface shadow-md">
                        <div class="border-b border-slate-200 px-5 py-4">
                            <h3 class="text-base font-semibold text-navy">Batalkan Order</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Order {{ $order->invoice_no }} akan ditandai dibatalkan.</p>
                        </div>

                        <form method="POST" action="{{ route('orders.batalkan', $order) }}" class="space-y-4 px-5 py-4">
                            @csrf

                            <div class="flex items-start gap-2.5 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-3">
                                <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 flex-shrink-0 text-rose-600" />
                                <p class="text-xs text-rose-800">
                                    Tindakan ini tidak bisa dibatalkan. Order yang sudah dibatalkan tidak dapat diubah atau menerima pembayaran.
                                </p>
                            </div>

                            <div>
                                <label for="alasan-batal" class="mb-1.5 block text-sm font-medium text-navy">
                                    Alasan Pembatalan <span class="text-rose-500">*</span>
                                </label>
                                <textarea
                                    name="notes"
                                    id="alasan-batal"
                                    rows="3"
                                    required
                                    placeholder="mis. pelanggan membatalkan pesanan via telepon"
                                    class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-navy placeholder:text-slate-400 focus:border-teal focus:ring-2 focus:ring-teal/20 focus:ring-offset-0"
                                ></textarea>
                            </div>

                            <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 pt-4">
                                <x-btn type="button" variant="ghost" x-on:click="modalBatal = false">Kembali</x-btn>
                                <x-btn type="submit" variant="danger" icon="x-circle">Ya, Batalkan Order</x-btn>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endcan
</div>
@endsection
