<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Support\OrderStatus;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Semua logika pembuatan order: perhitungan biaya, estimasi selesai,
 * generate nomor invoice, dan penyimpanan item.
 *
 * Controller tidak boleh menghitung apa pun sendiri — panggil service ini.
 */
class OrderService
{
    /**
     * Buat order lengkap dalam satu transaksi database.
     *
     * @param  array{
     *     customer_id:int,
     *     items:array<int, array{service_id:int, qty:float|string, notes?:?string}>,
     *     express_flag?:bool,
     *     discount_amount?:float,
     *     discount_percent?:float,
     *     notes?:?string,
     *     internal_notes?:?string,
     *     order_date?:string|CarbonInterface|null,
     * }  $data
     */
    public function buatOrder(array $data, User $kasir): Order
    {
        return DB::transaction(function () use ($data, $kasir) {
            $items = $this->siapkanItems($data['items'], (bool) ($data['express_flag'] ?? false));

            if ($items === []) {
                throw ValidationException::withMessages([
                    'items' => 'Order harus berisi minimal satu layanan.',
                ]);
            }

            $orderDate = isset($data['order_date'])
                ? Carbon::parse($data['order_date'])
                : now();

            $customer = Customer::findOrFail($data['customer_id']);

            $perhitungan = $this->hitungTotal(
                items: $items,
                discountAmount: (float) ($data['discount_amount'] ?? 0),
                discountPercent: (float) ($data['discount_percent'] ?? 0),
                taxPercent: (float) ($kasir->outlet?->tax_percent ?? 0),
            );

            $order = Order::create([
                'outlet_id' => $kasir->outlet_id ?? $customer->outlet_id,
                'customer_id' => $customer->id,
                'created_by' => $kasir->id,
                'invoice_no' => $this->generateInvoiceNo(
                    $kasir->outlet_id ?? $customer->outlet_id,
                    $orderDate,
                ),
                'order_date' => $orderDate,
                'estimated_done_at' => $this->hitungEstimasi($items, $orderDate, (bool) ($data['express_flag'] ?? false)),
                'express_flag' => (bool) ($data['express_flag'] ?? false),
                'status' => OrderStatus::Diterima,
                'payment_status' => \App\Support\PaymentStatus::BelumBayar,
                'subtotal' => $perhitungan['subtotal'],
                'discount_amount' => $perhitungan['discount_amount'],
                'discount_percent' => $perhitungan['discount_percent'],
                'tax_amount' => $perhitungan['tax_amount'],
                'total' => $perhitungan['total'],
                'notes' => $data['notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
            ]);

            $order->items()->createMany($this->tanpaDurasi($items));

            // Catat status awal supaya timeline order tidak kosong.
            OrderStatusLog::create([
                'order_id' => $order->id,
                'user_id' => $kasir->id,
                'from_status' => null,
                'to_status' => OrderStatus::Diterima,
                'notes' => 'Order dibuat di kasir.',
                'created_at' => $orderDate,
            ]);

            $customer->recalculateTotals();

            return $order->load('items', 'customer', 'creator', 'outlet');
        });
    }

    /**
     * Perbarui order yang belum diproses (belum diambil/dibatalkan).
     * Nomor invoice, kasir, dan tanggal order tidak ikut berubah.
     */
    public function perbaruiOrder(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data) {
            if (! $order->bisaDiedit()) {
                throw ValidationException::withMessages([
                    'order' => 'Order yang sudah '.$order->status->label().' tidak bisa diubah lagi.',
                ]);
            }

            $express = (bool) ($data['express_flag'] ?? $order->express_flag);
            $items = $this->siapkanItems($data['items'], $express);

            if ($items === []) {
                throw ValidationException::withMessages([
                    'items' => 'Order harus berisi minimal satu layanan.',
                ]);
            }

            $perhitungan = $this->hitungTotal(
                items: $items,
                discountAmount: (float) ($data['discount_amount'] ?? 0),
                discountPercent: (float) ($data['discount_percent'] ?? 0),
                taxPercent: (float) ($order->outlet?->tax_percent ?? 0),
            );

            // Kalau total turun di bawah yang sudah dibayar, jangan biarkan
            // sisa pembayaran jadi minus.
            if ($perhitungan['total'] < (float) $order->paid_amount) {
                throw ValidationException::withMessages([
                    'total' => 'Total baru ('.rupiah($perhitungan['total']).') lebih kecil dari jumlah yang sudah dibayar ('.rupiah($order->paid_amount).').',
                ]);
            }

            $order->items()->delete();
            $order->items()->createMany($this->tanpaDurasi($items));

            $order->update([
                'customer_id' => $data['customer_id'] ?? $order->customer_id,
                'express_flag' => $express,
                'estimated_done_at' => $this->hitungEstimasi($items, $order->order_date, $express),
                'subtotal' => $perhitungan['subtotal'],
                'discount_amount' => $perhitungan['discount_amount'],
                'discount_percent' => $perhitungan['discount_percent'],
                'tax_amount' => $perhitungan['tax_amount'],
                'total' => $perhitungan['total'],
                'notes' => $data['notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
            ]);

            $this->sinkronkanStatusBayar($order->fresh());

            return $order->fresh(['items', 'customer', 'creator', 'outlet']);
        });
    }

    /**
     * Hitung seluruh komponen biaya dari daftar item.
     *
     * subtotal + pajak − diskon = total, dengan diskon dihitung lebih dulu
     * supaya pajak dikenakan pada nilai setelah diskon.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{subtotal:float, discount_amount:float, discount_percent:float, tax_amount:float, total:float}
     */
    public function hitungTotal(array $items, float $discountAmount, float $discountPercent, float $taxPercent): array
    {
        $subtotal = round(array_sum(array_column($items, 'subtotal')), 2);

        // Diskon hanya salah satu: persen ATAU nominal, tidak dua-duanya.
        if ($discountPercent > 0) {
            $discountAmount = round($subtotal * ($discountPercent / 100), 2);
        } else {
            $discountPercent = 0.0;
            $discountAmount = round($discountAmount, 2);
        }

        // Diskon tidak boleh melebihi subtotal.
        $discountAmount = min($discountAmount, $subtotal);

        $setelahDiskon = round($subtotal - $discountAmount, 2);
        $taxAmount = round($setelahDiskon * ($taxPercent / 100), 2);
        $total = round($setelahDiskon + $taxAmount, 2);

        return [
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'discount_percent' => round($discountPercent, 2),
            'tax_amount' => $taxAmount,
            'total' => $total,
        ];
    }

    /**
     * Estimasi selesai = waktu order + durasi layanan terlama
     * (durasi express dipakai kalau order ditandai express).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function hitungEstimasi(array $items, CarbonInterface $orderDate, bool $express): Carbon
    {
        $durasiTerlama = max(array_column($items, 'duration_hours') ?: [48]);

        return Carbon::parse($orderDate)->addHours((int) $durasiTerlama);
    }

    /**
     * Generate nomor invoice "WW-YYYYMMDD-0001".
     *
     * Dilakukan di dalam transaksi dengan lock supaya dua kasir yang
     * menyimpan bersamaan tidak mendapat nomor yang sama.
     */
    public function generateInvoiceNo(?int $outletId, CarbonInterface $date): string
    {
        $prefix = \App\Models\Setting::get('invoice_prefix', 'WW', $outletId);
        $tanggal = Carbon::parse($date)->format('Ymd');
        $pola = $prefix.'-'.$tanggal.'-';

        $terakhir = Order::withTrashed()
            ->where('invoice_no', 'like', $pola.'%')
            ->orderByDesc('invoice_no')
            ->lockForUpdate()
            ->value('invoice_no');

        $urutan = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $pola.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Ubah input mentah dari POS menjadi baris order_items siap simpan,
     * lengkap dengan snapshot nama/harga/satuan layanan.
     *
     * @param  array<int, array{service_id:int, qty:float|string, notes?:?string}>  $items
     * @return array<int, array<string, mixed>>
     */
    private function siapkanItems(array $items, bool $express): array
    {
        $serviceIds = collect($items)->pluck('service_id')->filter()->unique()->all();

        $services = \App\Models\Service::with('serviceCategory')
            ->whereIn('id', $serviceIds)
            ->get()
            ->keyBy('id');

        $hasil = [];

        foreach ($items as $index => $item) {
            $service = $services->get((int) ($item['service_id'] ?? 0));

            if (! $service) {
                throw ValidationException::withMessages([
                    "items.{$index}.service_id" => 'Layanan yang dipilih tidak ditemukan.',
                ]);
            }

            $qty = (float) ($item['qty'] ?? 0);

            if ($qty <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.qty" => "Jumlah untuk {$service->name} harus lebih dari 0.",
                ]);
            }

            if ($qty < (float) $service->min_qty) {
                throw ValidationException::withMessages([
                    "items.{$index}.qty" => "Minimal {$service->name} adalah ".format_qty($service->min_qty)." {$service->unit->short()}.",
                ]);
            }

            // Satuan pcs harus bulat; kg boleh desimal.
            if (! $service->unit->desimalDiizinkan() && fmod($qty, 1.0) !== 0.0) {
                throw ValidationException::withMessages([
                    "items.{$index}.qty" => "Jumlah {$service->name} harus bilangan bulat.",
                ]);
            }

            $harga = $service->priceFor($express);

            $hasil[] = [
                'service_id' => $service->id,
                // Snapshot: nama, satuan, dan harga saat transaksi.
                'service_name' => $service->name,
                'unit' => $service->unit->value,
                'price' => $harga,
                'qty' => $qty,
                'subtotal' => round($harga * $qty, 2),
                'duration_hours' => $service->durationFor($express),
                'notes' => $item['notes'] ?? null,
            ];
        }

        return $hasil;
    }

    /**
     * Buang kunci bantu `duration_hours` sebelum baris disimpan ke
     * order_items — kolom itu hanya dipakai untuk menghitung estimasi.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function tanpaDurasi(array $items): array
    {
        return array_map(function (array $item) {
            unset($item['duration_hours']);

            return $item;
        }, $items);
    }

    /**
     * Selaraskan status bayar order dengan total pembayaran yang tercatat.
     * Dipakai setelah order diedit atau pembayaran dihapus.
     */
    public function sinkronkanStatusBayar(Order $order): void
    {
        $dibayar = (float) $order->payments()->sum('amount');
        $total = (float) $order->total;

        $status = match (true) {
            $dibayar <= 0 => \App\Support\PaymentStatus::BelumBayar,
            $dibayar + 0.01 < $total => \App\Support\PaymentStatus::Sebagian,
            default => \App\Support\PaymentStatus::Lunas,
        };

        $order->forceFill([
            'paid_amount' => min($dibayar, $total),
            'payment_status' => $status,
        ])->save();
    }
}
