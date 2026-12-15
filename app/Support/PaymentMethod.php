<?php

namespace App\Support;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Transfer = 'transfer';
    case Qris = 'qris';
    case Ewallet = 'ewallet';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::Transfer => 'Transfer Bank',
            self::Qris => 'QRIS',
            self::Ewallet => 'E-Wallet',
        };
    }

    /** Apakah metode ini butuh input kembalian (hanya tunai). */
    public function butuhKembalian(): bool
    {
        return $this === self::Cash;
    }

    /** Apakah metode ini butuh nomor referensi. */
    public function butuhReferensi(): bool
    {
        return in_array($this, [self::Transfer, self::Qris, self::Ewallet], true);
    }
}
