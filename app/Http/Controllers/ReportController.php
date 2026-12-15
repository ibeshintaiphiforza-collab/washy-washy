<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman laporan. Controller hanya menyaring rentang tanggal, memanggil
 * ReportService, lalu mengoper hasilnya ke view — tidak ada query agregasi
 * yang ditulis ulang di sini.
 */
class ReportController extends Controller
{
    /**
     * Warna hex untuk Chart.js. Nilainya dipetakan dari token warna
     * OrderStatus::color() supaya grafik memakai palet yang sama dengan badge.
     */
    private const WARNA_HEX = [
        'emerald' => '#10B981',
        'sky' => '#0EA5E9',
        'amber' => '#F59E0B',
        'rose' => '#F43F5E',
        'teal' => '#168C8C',
        'navy' => '#102A43',
        'slate' => '#94A3B8',
    ];

    /** Preset rentang tanggal yang ditampilkan di komponen filter. */
    private const PRESET = [
        'hari_ini' => 'Hari Ini',
        '7_hari' => '7 Hari',
        'bulan_ini' => 'Bulan Ini',
        'bulan_lalu' => 'Bulan Lalu',
        '30_hari' => '30 Hari',
    ];

    // ------------------------------------------------------- laporan penjualan

    public function penjualan(Request $request, ReportService $laporan): View
    {
        $this->authorize('reports.view');

        ['from' => $from, 'to' => $to] = $this->rentang($request, $laporan);

        return view('reports.penjualan', [
            'ringkasan' => $laporan->ringkasanPenjualan($from, $to),
            'harian' => $laporan->penjualanHarian($from, $to),
            'from' => $from,
            'to' => $to,
            'title' => 'Laporan Penjualan',
            'subtitle' => 'Rekap pendapatan harian pada periode terpilih.',
        ]);
    }

    // ---------------------------------------------------- layanan terlaris

    public function layananTerlaris(Request $request, ReportService $laporan): View
    {
        $this->authorize('reports.view');

        ['from' => $from, 'to' => $to] = $this->rentang($request, $laporan);

        $layanan = $laporan->layananTerlaris($from, $to, 20);

        return view('reports.layanan-terlaris', [
            'layanan' => $layanan,
            'totalPendapatan' => (float) $layanan->sum('total_pendapatan'),
            'from' => $from,
            'to' => $to,
            'title' => 'Layanan Terlaris',
            'subtitle' => 'Ranking layanan berdasarkan jumlah qty dan pendapatan.',
        ]);
    }

    // ------------------------------------------------- pendapatan per kasir

    public function perKasir(Request $request, ReportService $laporan): View
    {
        $this->authorize('reports.view');

        ['from' => $from, 'to' => $to] = $this->rentang($request, $laporan);

        return view('reports.per-kasir', [
            'kasir' => $laporan->pendapatanPerKasir($from, $to),
            'from' => $from,
            'to' => $to,
            'title' => 'Pendapatan per Kasir',
            'subtitle' => 'Order yang dibuat dan pembayaran yang diterima tiap kasir.',
        ]);
    }

    // ---------------------------------------------------------- laba rugi

    public function labaRugi(Request $request, ReportService $laporan): View
    {
        $this->authorize('reports.view');

        ['from' => $from, 'to' => $to] = $this->rentang($request, $laporan);

        return view('reports.laba-rugi', [
            'labaRugi' => $laporan->labaRugi($from, $to),
            'pengeluaran' => $laporan->pengeluaranPerKategori($from, $to),
            'from' => $from,
            'to' => $to,
            'title' => 'Laba Rugi',
            'subtitle' => 'Pendapatan dikurangi pengeluaran pada periode terpilih.',
        ]);
    }

    // ------------------------------------------------------- status order

    public function statusOrder(Request $request, ReportService $laporan): View
    {
        $this->authorize('reports.view');

        ['from' => $from, 'to' => $to] = $this->rentang($request, $laporan);

        $status = $laporan->statusOrder($from, $to);
        $perStatus = $status['per_status'];

        return view('reports.status-order', [
            'perStatus' => $perStatus,
            'overdue' => $status['overdue'],
            'belumLunas' => $status['belum_lunas'],
            'totalPiutang' => $status['total_piutang'],
            'grafikStatus' => [
                'labels' => $perStatus->map(fn ($baris) => $baris->status->label())->all(),
                'data' => $perStatus->map(fn ($baris) => $baris->jumlah)->all(),
                'colors' => $perStatus
                    ->map(fn ($baris) => self::WARNA_HEX[$baris->status->color()] ?? self::WARNA_HEX['slate'])
                    ->all(),
            ],
            'from' => $from,
            'to' => $to,
            'title' => 'Status Order',
            'subtitle' => 'Sebaran status order, keterlambatan, dan piutang berjalan.',
        ]);
    }

    // -------------------------------------------------------------- export

    public function exportPenjualan(Request $request, ReportService $laporan): StreamedResponse
    {
        $this->authorize('reports.export');

        ['from' => $from, 'to' => $to] = $this->rentang($request, $laporan);

        $ringkasan = $laporan->ringkasanPenjualan($from, $to);
        $harian = $laporan->penjualanHarian($from, $to);

        return $this->unduhCsv($this->namaBerkas('penjualan', $from, $to), function ($keluaran) use ($ringkasan, $harian) {
            fputcsv($keluaran, ['Ringkasan Penjualan'], ';');
            fputcsv($keluaran, ['Total Order', 'Total Pendapatan (Rp)', 'Rata-rata per Order (Rp)', 'Total Diskon (Rp)'], ';');
            fputcsv($keluaran, [
                $ringkasan['total_order'],
                $this->angka($ringkasan['total_pendapatan']),
                $this->angka($ringkasan['rata_rata']),
                $this->angka($ringkasan['total_diskon']),
            ], ';');

            fputcsv($keluaran, [], ';');
            fputcsv($keluaran, ['Rincian per Hari'], ';');
            fputcsv($keluaran, ['Tanggal', 'Jumlah Order', 'Pendapatan (Rp)', 'Diskon (Rp)', 'Rata-rata per Order (Rp)'], ';');

            foreach ($harian as $baris) {
                fputcsv($keluaran, [
                    tanggal_indo($baris->tanggal, withTime: false),
                    $baris->jumlah_order,
                    $this->angka($baris->pendapatan),
                    $this->angka($baris->diskon),
                    $this->angka($baris->rata_rata),
                ], ';');
            }
        });
    }

    public function exportLayanan(Request $request, ReportService $laporan): StreamedResponse
    {
        $this->authorize('reports.export');

        ['from' => $from, 'to' => $to] = $this->rentang($request, $laporan);

        $layanan = $laporan->layananTerlaris($from, $to, 1000);
        $total = (float) $layanan->sum('total_pendapatan');

        return $this->unduhCsv($this->namaBerkas('layanan-terlaris', $from, $to), function ($keluaran) use ($layanan, $total) {
            fputcsv($keluaran, ['Peringkat', 'Layanan', 'Satuan', 'Qty Terjual', 'Jumlah Order', 'Pendapatan (Rp)', 'Kontribusi (%)'], ';');

            foreach ($layanan as $urutan => $baris) {
                fputcsv($keluaran, [
                    $urutan + 1,
                    $baris->nama,
                    $baris->satuan,
                    $this->angka($baris->total_qty),
                    $baris->jumlah_order,
                    $this->angka($baris->total_pendapatan),
                    $total > 0 ? round(($baris->total_pendapatan / $total) * 100, 2) : 0,
                ], ';');
            }
        });
    }

    public function exportKasir(Request $request, ReportService $laporan): StreamedResponse
    {
        $this->authorize('reports.export');

        ['from' => $from, 'to' => $to] = $this->rentang($request, $laporan);

        $kasir = $laporan->pendapatanPerKasir($from, $to);

        return $this->unduhCsv($this->namaBerkas('pendapatan-kasir', $from, $to), function ($keluaran) use ($kasir) {
            fputcsv($keluaran, ['Kasir', 'Role', 'Jumlah Order', 'Nilai Order (Rp)', 'Jumlah Transaksi', 'Pembayaran Diterima (Rp)'], ';');

            foreach ($kasir as $baris) {
                fputcsv($keluaran, [
                    $baris->nama,
                    $baris->role,
                    $baris->jumlah_order,
                    $this->angka($baris->total_order),
                    $baris->jumlah_transaksi,
                    $this->angka($baris->total_bayar),
                ], ';');
            }
        });
    }

    public function exportLabaRugi(Request $request, ReportService $laporan): StreamedResponse
    {
        $this->authorize('reports.export');

        ['from' => $from, 'to' => $to] = $this->rentang($request, $laporan);

        $labaRugi = $laporan->labaRugi($from, $to);
        $pengeluaran = $laporan->pengeluaranPerKategori($from, $to);

        return $this->unduhCsv($this->namaBerkas('laba-rugi', $from, $to), function ($keluaran) use ($labaRugi, $pengeluaran) {
            fputcsv($keluaran, ['Ringkasan Laba Rugi'], ';');
            fputcsv($keluaran, ['Pendapatan (Rp)', 'Pengeluaran (Rp)', 'Laba Bersih (Rp)', 'Margin (%)'], ';');
            fputcsv($keluaran, [
                $this->angka($labaRugi['pendapatan']),
                $this->angka($labaRugi['pengeluaran']),
                $this->angka($labaRugi['laba']),
                $labaRugi['margin'],
            ], ';');

            fputcsv($keluaran, [], ';');
            fputcsv($keluaran, ['Pengeluaran per Kategori'], ';');
            fputcsv($keluaran, ['Kategori', 'Jumlah Transaksi', 'Total (Rp)'], ';');

            foreach ($pengeluaran as $baris) {
                fputcsv($keluaran, [
                    $baris->category,
                    $baris->jumlah,
                    $this->angka($baris->total),
                ], ';');
            }
        });
    }

    public function exportStatus(Request $request, ReportService $laporan): StreamedResponse
    {
        $this->authorize('reports.export');

        ['from' => $from, 'to' => $to] = $this->rentang($request, $laporan);

        $status = $laporan->statusOrder($from, $to);

        return $this->unduhCsv($this->namaBerkas('status-order', $from, $to), function ($keluaran) use ($status) {
            fputcsv($keluaran, ['Ringkasan Status Order'], ';');
            fputcsv($keluaran, ['Order Terlambat', 'Order Belum Lunas', 'Total Piutang (Rp)'], ';');
            fputcsv($keluaran, [
                $status['overdue'],
                $status['belum_lunas'],
                $this->angka($status['total_piutang']),
            ], ';');

            fputcsv($keluaran, [], ';');
            fputcsv($keluaran, ['Sebaran per Status'], ';');
            fputcsv($keluaran, ['Status', 'Jumlah Order', 'Nilai Order (Rp)'], ';');

            foreach ($status['per_status'] as $baris) {
                fputcsv($keluaran, [
                    $baris->status->label(),
                    $baris->jumlah,
                    $this->angka($baris->total),
                ], ';');
            }
        });
    }

    // --------------------------------------------------------------- bantuan

    /**
     * Rentang tanggal dari query string. Kalau `from`/`to` tidak diisi,
     * jatuh ke preset (default 30 hari terakhir).
     *
     * @return array{from:?string, to:?string}
     */
    private function rentang(Request $request, ReportService $laporan): array
    {
        $from = $this->tanggal($request->query('from'));
        $to = $this->tanggal($request->query('to'));

        if ($from === null && $to === null) {
            $preset = (string) $request->query('preset', '30_hari');

            return $laporan->rentangPreset(
                array_key_exists($preset, self::PRESET) ? $preset : '30_hari',
            );
        }

        return ['from' => $from, 'to' => $to];
    }

    /** Normalisasi input tanggal; nilai tidak valid dianggap kosong. */
    private function tanggal(mixed $nilai): ?string
    {
        if (! is_string($nilai) || trim($nilai) === '') {
            return null;
        }

        try {
            return Carbon::parse($nilai)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /** Angka polos tanpa pemisah ribuan supaya bisa dijumlahkan di spreadsheet. */
    private function angka(float|int|string|null $nilai): float|int
    {
        $angka = (float) ($nilai ?? 0);

        return fmod($angka, 1.0) === 0.0 ? (int) $angka : round($angka, 2);
    }

    private function namaBerkas(string $jenis, ?string $from, ?string $to): string
    {
        return 'laporan-'.$jenis.'-'.($from ?? 'awal').'_sd_'.($to ?? 'akhir').'.csv';
    }

    /**
     * Unduh CSV bertahap: BOM UTF-8 di depan supaya Excel membaca karakter
     * Indonesia dengan benar, ditulis langsung ke php://output.
     */
    private function unduhCsv(string $namaBerkas, callable $isi): StreamedResponse
    {
        return response()->streamDownload(function () use ($isi) {
            $keluaran = fopen('php://output', 'w');

            fwrite($keluaran, "\xEF\xBB\xBF");

            $isi($keluaran);

            fclose($keluaran);
        }, $namaBerkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
