<?php

use Carbon\CarbonInterface;

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi rupiah: 125000 → "Rp 125.000".
     * Angka desimal dihilangkan kalau bulat, supaya kolom tabel tetap rapi.
     */
    function rupiah(float|int|string|null $amount, bool $withPrefix = true): string
    {
        $amount = (float) ($amount ?? 0);

        $desimal = fmod($amount, 1.0) === 0.0 ? 0 : 2;
        $formatted = number_format($amount, $desimal, ',', '.');

        return $withPrefix ? 'Rp '.$formatted : $formatted;
    }
}

if (! function_exists('format_qty')) {
    /**
     * Format qty tanpa nol desimal yang tidak perlu: 3.0 → "3", 2.5 → "2,5".
     */
    function format_qty(float|int|string|null $qty): string
    {
        $qty = (float) ($qty ?? 0);

        return fmod($qty, 1.0) === 0.0
            ? number_format($qty, 0, ',', '.')
            : number_format($qty, 2, ',', '.');
    }
}

if (! function_exists('tanggal_indo')) {
    /**
     * Format tanggal Indonesia: "15 Des 2026, 14:30".
     * Kalau $withTime false, hanya tanggalnya: "15 Des 2026".
     */
    function tanggal_indo(CarbonInterface|string|null $date, bool $withTime = true, bool $withYear = true): string
    {
        if ($date === null) {
            return '-';
        }

        $carbon = $date instanceof CarbonInterface ? $date : \Illuminate\Support\Carbon::parse($date);

        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $hasil = $carbon->day.' '.$bulan[(int) $carbon->month];

        if ($withYear) {
            $hasil .= ' '.$carbon->year;
        }

        if ($withTime) {
            $hasil .= ', '.$carbon->format('H:i');
        }

        return $hasil;
    }
}

if (! function_exists('tanggal_indo_panjang')) {
    /** Versi panjang untuk header laporan: "15 Desember 2026". */
    function tanggal_indo_panjang(CarbonInterface|string|null $date): string
    {
        if ($date === null) {
            return '-';
        }

        $carbon = $date instanceof CarbonInterface ? $date : \Illuminate\Support\Carbon::parse($date);

        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $carbon->day.' '.$bulan[(int) $carbon->month].' '.$carbon->year;
    }
}

if (! function_exists('nomor_hp_indo')) {
    /**
     * Normalisasi nomor HP Indonesia ke format 08xxxxxxxxxx.
     * "+62 812-3456-7890" → "08123456789 0" (tanpa spasi).
     */
    function nomor_hp_indo(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }
}
