<?php

namespace App\Support;

enum ServiceUnit: string
{
    case Kg = 'kg';
    case Pcs = 'pcs';

    public function label(): string
    {
        return match ($this) {
            self::Kg => 'Kilogram',
            self::Pcs => 'Pcs',
        };
    }

    /** Satuan pendek untuk ditampilkan di kartu layanan & nota. */
    public function short(): string
    {
        return match ($this) {
            self::Kg => 'kg',
            self::Pcs => 'pcs',
        };
    }

    /**
     * Satuan kg boleh desimal (2.5 kg), pcs harus bulat.
     */
    public function desimalDiizinkan(): bool
    {
        return $this === self::Kg;
    }
}
