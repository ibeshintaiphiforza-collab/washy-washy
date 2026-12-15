<?php

namespace App\Support;

enum PaymentStatus: string
{
    case BelumBayar = 'belum_bayar';
    case Sebagian = 'sebagian';
    case Lunas = 'lunas';

    public function label(): string
    {
        return match ($this) {
            self::BelumBayar => 'Belum Bayar',
            self::Sebagian => 'Bayar Sebagian',
            self::Lunas => 'Lunas',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::BelumBayar => 'rose',
            self::Sebagian => 'amber',
            self::Lunas => 'emerald',
        };
    }
}
