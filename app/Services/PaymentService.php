<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\PaymentMethod;
use App\Support\PaymentStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Proses pembayaran order: validasi nominal, hitung kembalian,
 * catat ke tabel payments, dan perbarui status bayar order.
 */
class PaymentService
{
    public function __construct(private readonly OrderService $orderService) {}

    /**
     * Catat pembayaran baru untuk sebuah order.
     *
     * @param  array{amount:float|string, method:string, reference?:?string, notes?:?string, paid_at?:?string}  $data
     *
     * @throws ValidationException
     */
    public function proses(Order $order, array $data, User $kasir): Payment
    {
        return DB::transaction(function () use ($order, $data, $kasir) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status === \App\Support\OrderStatus::Dibatalkan) {
                throw ValidationException::withMessages([
                    'amount' => 'Order yang sudah dibatalkan tidak bisa menerima pembayaran.',
                ]);
            }

            $sisa = (float) $order->total - (float) $order->paid_amount;

            if ($sisa <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Order ini sudah lunas.',
                ]);
            }

            $nominal = round((float) ($data['amount'] ?? 0), 2);

            if ($nominal <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran harus lebih dari 0.',
                ]);
            }

            $metode = PaymentMethod::from($data['method']);
            $allowPartial = (bool) \App\Models\Setting::get('allow_partial_payment', true, $order->outlet_id);

            // Tanpa izin DP, nominal harus menutup seluruh sisa tagihan.
            if (! $allowPartial && $nominal + 0.01 < $sisa) {
                throw ValidationException::withMessages([
                    'amount' => 'Pembayaran sebagian tidak diizinkan. Nominal harus minimal '.rupiah($sisa).'.',
                ]);
            }

            // Tunai boleh lebih (kembalian). Non-tunai harus pas, karena
            // transfer/QRIS tidak mengenal kembalian.
            if ($nominal > $sisa + 0.01 && $metode->butuhKembalian() === false) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran melebihi sisa tagihan ('.rupiah($sisa).').',
                ]);
            }

            if ($metode->butuhReferensi() && blank($data['reference'] ?? null)) {
                throw ValidationException::withMessages([
                    'reference' => 'Nomor referensi wajib diisi untuk metode '.$metode->label().'.',
                ]);
            }

            $payment = Payment::create([
                'order_id' => $order->id,
                'user_id' => $kasir->id,
                'amount' => $nominal,
                'method' => $metode,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'paid_at' => isset($data['paid_at']) && $data['paid_at']
                    ? \Illuminate\Support\Carbon::parse($data['paid_at'])
                    : now(),
            ]);

            $this->perbaruiStatusOrder($order, $nominal);

            return $payment;
        });
    }

    /**
     * Kembalian dihitung dari nominal yang dibayarkan dikurangi sisa tagihan.
     * Hanya berlaku untuk pembayaran tunai.
     */
    public function hitungKembalian(Order $order, float|string $nominalDibayar, PaymentMethod|string $metode): float
    {
        $metode = $metode instanceof PaymentMethod ? $metode : PaymentMethod::from($metode);

        if (! $metode->butuhKembalian()) {
            return 0.0;
        }

        $sisa = (float) $order->total - (float) $order->paid_amount;

        return max(0, round((float) $nominalDibayar - $sisa, 2));
    }

    /**
     * Perbarui paid_amount, change_amount, dan payment_status order
     * berdasarkan total pembayaran yang tercatat.
     */
    private function perbaruiStatusOrder(Order $order, float $nominalTerakhir): void
    {
        $total = (float) $order->total;
        $totalDibayar = (float) $order->payments()->sum('amount');

        // Sisa tagihan sesaat sebelum pembayaran terakhir dicatat —
        // itulah dasar perhitungan kembalian.
        $sisaSebelumnya = max(0, round($total - ($totalDibayar - $nominalTerakhir), 2));

        $status = match (true) {
            $totalDibayar <= 0 => PaymentStatus::BelumBayar,
            $totalDibayar + 0.01 < $total => PaymentStatus::Sebagian,
            default => PaymentStatus::Lunas,
        };

        // Kembalian hanya muncul saat pelunasan, dan hanya untuk tunai
        // (transfer/QRIS tidak pernah memberi kembalian).
        // Catatan: `method` di-cast ke enum, jadi dibandingkan sebagai enum.
        $metodeTerakhir = $order->payments()->latest('id')->first()?->method;
        $kembalian = $status === PaymentStatus::Lunas
            && $metodeTerakhir === PaymentMethod::Cash
            ? max(0, round($nominalTerakhir - $sisaSebelumnya, 2))
            : 0;

        $order->forceFill([
            'paid_amount' => min($totalDibayar, $total),
            'change_amount' => $kembalian,
            'payment_status' => $status,
        ])->save();
    }
}
