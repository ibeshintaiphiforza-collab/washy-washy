<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $order->invoice_no }} — {{ $outlet?->name ?? 'Washy Washy' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Latar abu di layar saja; saat print jadi putih bersih. */
        @media screen {
            body { background: #F5F7FA; }
        }
    </style>
</head>
<body class="min-h-full font-sans">

{{-- Panel aksi: tidak ikut tercetak (kelas no-print dihilangkan oleh CSS print). --}}
<div class="no-print sticky top-0 z-10 border-b border-slate-200 bg-surface px-4 py-3">
    <div class="mx-auto flex max-w-md flex-wrap items-center justify-between gap-2">
        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-navy">{{ $order->invoice_no }}</p>
            <p class="truncate text-xs text-slate-500">{{ $order->customer?->name ?? '-' }}</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <x-btn type="button" variant="ghost" size="sm" onclick="window.close()" icon="x-mark">Tutup</x-btn>
            <x-btn type="button" variant="primary" size="sm" onclick="window.print()" icon="printer">Cetak</x-btn>
        </div>
    </div>
</div>

{{-- ===================== NOTA ===================== --}}
<div class="mx-auto max-w-md px-4 py-6">
    <div class="struk print-area mx-auto bg-surface p-5 shadow-soft print:shadow-none">

        {{-- Kepala nota --}}
        <div class="text-center">
            @if ($tampilkanLogo && $outlet?->logo_path)
                <img src="{{ Storage::url($outlet->logo_path) }}" alt="{{ $outlet->name }}" class="mx-auto mb-2 h-14 w-auto object-contain">
            @endif

            <h1 class="text-base font-bold uppercase tracking-wide text-navy">{{ $outlet?->name ?? 'Washy Washy' }}</h1>

            @if ($outlet?->address)
                <p class="mt-1 text-[11px] leading-snug text-slate-600">{{ $outlet->address }}</p>
            @endif

            @if ($outlet?->phone)
                <p class="text-[11px] text-slate-600">Telp. {{ $outlet->phone }}</p>
            @endif
        </div>

        <div class="my-3 border-t border-dashed border-slate-300"></div>

        {{-- Info order --}}
        <table class="struk-tabel w-full text-[11px]">
            <tr>
                <td class="py-0.5 text-slate-600">No. Nota</td>
                <td class="py-0.5 text-right font-semibold text-navy">{{ $order->invoice_no }}</td>
            </tr>
            <tr>
                <td class="py-0.5 text-slate-600">Tanggal</td>
                <td class="py-0.5 text-right text-navy">{{ tanggal_indo($order->order_date) }}</td>
            </tr>
            @if ($tampilkanKasir)
                <tr>
                    <td class="py-0.5 text-slate-600">Kasir</td>
                    <td class="py-0.5 text-right text-navy">{{ $order->creator?->name ?? '-' }}</td>
                </tr>
            @endif
            <tr>
                <td class="py-0.5 text-slate-600">Pelanggan</td>
                <td class="py-0.5 text-right text-navy">{{ $order->customer?->name ?? '-' }}</td>
            </tr>
            @if ($order->customer?->phone)
                <tr>
                    <td class="py-0.5 text-slate-600">No. HP</td>
                    <td class="py-0.5 text-right text-navy">{{ $order->customer->phone }}</td>
                </tr>
            @endif
        </table>

        <div class="my-3 border-t border-dashed border-slate-300"></div>

        {{-- Item --}}
        <table class="struk-tabel w-full text-[11px]">
            <thead>
                <tr class="border-b border-slate-300">
                    <th class="py-1 text-left font-semibold text-navy">Layanan</th>
                    <th class="py-1 text-right font-semibold text-navy">Qty</th>
                    <th class="py-1 text-right font-semibold text-navy">Harga</th>
                    <th class="py-1 text-right font-semibold text-navy">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr class="border-b border-dotted border-slate-200 align-top">
                        <td class="py-1 pr-1 text-navy">{{ $item->service_name }}</td>
                        <td class="whitespace-nowrap py-1 text-right tabular-nums text-slate-700">{{ format_qty($item->qty) }} {{ $item->unit }}</td>
                        <td class="whitespace-nowrap py-1 text-right tabular-nums text-slate-700">{{ rupiah($item->price, withPrefix: false) }}</td>
                        <td class="whitespace-nowrap py-1 text-right font-medium tabular-nums text-navy">{{ rupiah($item->subtotal, withPrefix: false) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="my-3 border-t border-dashed border-slate-300"></div>

        {{-- Rincian biaya --}}
        <table class="struk-tabel w-full text-[11px]">
            <tr>
                <td class="py-0.5 text-slate-600">Subtotal</td>
                <td class="py-0.5 text-right tabular-nums text-navy">{{ rupiah($order->subtotal, withPrefix: false) }}</td>
            </tr>

            @if ((float) $order->discount_amount > 0)
                <tr>
                    <td class="py-0.5 text-slate-600">
                        Diskon
                        @if ((float) $order->discount_percent > 0)
                            ({{ rtrim(rtrim(number_format($order->discount_percent, 2, ',', '.'), '0'), ',') }}%)
                        @endif
                    </td>
                    <td class="py-0.5 text-right tabular-nums text-navy">-{{ rupiah($order->discount_amount, withPrefix: false) }}</td>
                </tr>
            @endif

            @if ((float) $order->tax_amount > 0)
                <tr>
                    <td class="py-0.5 text-slate-600">Pajak</td>
                    <td class="py-0.5 text-right tabular-nums text-navy">{{ rupiah($order->tax_amount, withPrefix: false) }}</td>
                </tr>
            @endif

            <tr class="border-t border-slate-300">
                <td class="pt-1.5 text-sm font-bold text-navy">TOTAL</td>
                <td class="pt-1.5 text-right text-sm font-bold tabular-nums text-navy">{{ rupiah($order->total, withPrefix: false) }}</td>
            </tr>

            @foreach ($order->payments as $bayar)
                <tr>
                    <td class="py-0.5 text-slate-600">{{ $bayar->method->label() }}</td>
                    <td class="py-0.5 text-right tabular-nums text-navy">{{ rupiah($bayar->amount, withPrefix: false) }}</td>
                </tr>
            @endforeach

            @if ((float) $order->change_amount > 0)
                <tr>
                    <td class="py-0.5 text-slate-600">Kembalian</td>
                    <td class="py-0.5 text-right tabular-nums text-navy">{{ rupiah($order->change_amount, withPrefix: false) }}</td>
                </tr>
            @endif

            @if ($order->remaining_amount > 0)
                <tr class="border-t border-slate-300">
                    <td class="pt-1 text-[11px] font-semibold text-navy">SISA TAGIHAN</td>
                    <td class="pt-1 text-right text-[11px] font-semibold tabular-nums text-navy">{{ rupiah($order->remaining_amount, withPrefix: false) }}</td>
                </tr>
            @endif
        </table>

        <div class="my-3 border-t border-dashed border-slate-300"></div>

        {{-- Estimasi & status --}}
        <table class="struk-tabel w-full text-[11px]">
            <tr>
                <td class="py-0.5 text-slate-600">Estimasi Selesai</td>
                <td class="py-0.5 text-right font-semibold text-navy">{{ tanggal_indo($order->estimated_done_at) }}</td>
            </tr>
            <tr>
                <td class="py-0.5 text-slate-600">Status</td>
                <td class="py-0.5 text-right text-navy">{{ $order->status->label() }}</td>
            </tr>
            @if ($order->express_flag)
                <tr>
                    <td class="py-0.5 text-slate-600">Mode</td>
                    <td class="py-0.5 text-right font-semibold text-navy">EXPRESS</td>
                </tr>
            @endif
        </table>

        @if ($order->notes)
            <div class="mt-3 border-t border-dashed border-slate-300 pt-2.5">
                <p class="text-[11px] text-slate-600">Catatan: {{ $order->notes }}</p>
            </div>
        @endif

        {{-- Kaki nota --}}
        @if ($outlet?->receipt_footer)
            <div class="mt-3 border-t border-dashed border-slate-300 pt-2.5">
                <p class="whitespace-pre-line text-center text-[10px] leading-snug text-slate-600">{{ $outlet->receipt_footer }}</p>
            </div>
        @endif

        <p class="mt-3 text-center text-[10px] text-slate-400">
            Dicetak {{ tanggal_indo(now()) }}
        </p>
    </div>
</div>

<script>
    // Fokuskan jendela nota supaya Ctrl+P langsung mencetak nota ini.
    window.addEventListener('load', function () {
        window.focus();
    });
</script>
</body>
</html>
