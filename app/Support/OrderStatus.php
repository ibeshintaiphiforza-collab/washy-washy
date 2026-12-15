<?php

namespace App\Support;

/**
 * Status perjalanan cucian dari diterima sampai diambil pelanggan.
 */
enum OrderStatus: string
{
    case Diterima = 'diterima';
    case Dicuci = 'dicuci';
    case Disetrika = 'disetrika';
    case SiapDiambil = 'siap_diambil';
    case Diambil = 'diambil';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Diterima => 'Diterima',
            self::Dicuci => 'Dicuci',
            self::Disetrika => 'Disetrika',
            self::SiapDiambil => 'Siap Diambil',
            self::Diambil => 'Diambil',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Warna badge semantik sesuai Bagian 2 design system. */
    public function color(): string
    {
        return match ($this) {
            self::Diterima => 'amber',
            self::Dicuci, self::Disetrika => 'sky',
            self::SiapDiambil => 'teal',
            self::Diambil => 'emerald',
            self::Dibatalkan => 'rose',
        };
    }

    /** Ikon heroicon (nama outline) untuk kartu & papan produksi. */
    public function icon(): string
    {
        return match ($this) {
            self::Diterima => 'inbox-arrow-down',
            self::Dicuci => 'sparkles',
            self::Disetrika => 'fire',
            self::SiapDiambil => 'check-badge',
            self::Diambil => 'check-circle',
            self::Dibatalkan => 'x-circle',
        };
    }

    /**
     * Urutan kolom di papan produksi. Dibatalkan tidak punya kolom —
     * order batal keluar dari papan.
     *
     * @return array<int, self>
     */
    public static function board(): array
    {
        return [self::Diterima, self::Dicuci, self::Disetrika, self::SiapDiambil, self::Diambil];
    }

    /** Status yang masih dianggap "sedang dikerjakan" (belum selesai/batal). */
    public static function aktif(): array
    {
        return [self::Diterima, self::Dicuci, self::Disetrika];
    }

    /**
     * Transisi status yang diizinkan. Dipakai OrderStatusService untuk
     * menolak lompatan status yang tidak masuk akal (mis. diterima → diambil).
     *
     * @return array<int, self>
     */
    public function transisiYangDiizinkan(): array
    {
        return match ($this) {
            self::Diterima => [self::Dicuci, self::Dibatalkan],
            self::Dicuci => [self::Disetrika, self::SiapDiambil, self::Dibatalkan],
            self::Disetrika => [self::SiapDiambil, self::Dibatalkan],
            self::SiapDiambil => [self::Diambil, self::Disetrika, self::Dibatalkan],
            // Order yang sudah diambil bersifat final.
            self::Diambil => [],
            self::Dibatalkan => [],
        };
    }

    public function bisaTransisiKe(self $tujuan): bool
    {
        return in_array($tujuan, $this->transisiYangDiizinkan(), true);
    }

    /** Order dianggap selesai kalau sudah diambil. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Diambil, self::Dibatalkan], true);
    }
}
