<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Support\OrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu untuk memindahkan status order. Menjaga aturan
 * transisi, mencatat log, dan mengisi timestamp picked_up/completed.
 */
class OrderStatusService
{
    /**
     * Pindahkan order ke status baru.
     *
     * @throws ValidationException kalau transisi tidak diizinkan.
     */
    public function ubahStatus(Order $order, OrderStatus $tujuan, ?User $user, ?string $catatan = null): Order
    {
        return DB::transaction(function () use ($order, $tujuan, $user, $catatan) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $asal = $order->status;

            if ($asal === $tujuan) {
                throw ValidationException::withMessages([
                    'status' => 'Order sudah berstatus '.$tujuan->label().'.',
                ]);
            }

            if (! $asal->bisaTransisiKe($tujuan)) {
                throw ValidationException::withMessages([
                    'status' => 'Status tidak bisa langsung dipindah dari '.$asal->label().' ke '.$tujuan->label().'.',
                ]);
            }

            // Pembatalan wajib menyertakan alasan supaya bisa diaudit.
            if ($tujuan === OrderStatus::Dibatalkan && blank($catatan)) {
                throw ValidationException::withMessages([
                    'notes' => 'Alasan pembatalan wajib diisi.',
                ]);
            }

            $perubahan = ['status' => $tujuan];

            if ($tujuan === OrderStatus::Diambil) {
                $perubahan['picked_up_at'] = now();
                $perubahan['completed_at'] = now();
            }

            // Order yang dibatalkan dan belum dibayar tidak menyisakan piutang.
            if ($tujuan === OrderStatus::Dibatalkan && (float) $order->paid_amount <= 0) {
                $perubahan['payment_status'] = \App\Support\PaymentStatus::BelumBayar;
            }

            $order->update($perubahan);

            OrderStatusLog::create([
                'order_id' => $order->id,
                'user_id' => $user?->id,
                'from_status' => $asal,
                'to_status' => $tujuan,
                'notes' => $catatan,
                'created_at' => now(),
            ]);

            return $order->fresh(['items', 'customer', 'creator']);
        });
    }

    /**
     * Status tujuan yang tersedia untuk sebuah order — dipakai untuk
     * merender tombol aksi di papan produksi dan halaman detail.
     *
     * @return array<int, OrderStatus>
     */
    public function opsiBerikutnya(Order $order): array
    {
        return $order->status->transisiYangDiizinkan();
    }
}
