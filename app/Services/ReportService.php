<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Support\OrderStatus;
use App\Support\PaymentStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Semua query agregasi laporan. Perhitungan dilakukan di level database
 * (sum/count/groupBy), bukan dengan menarik seluruh baris ke PHP.
 */
class ReportService
{
    /**
     * Preset rentang tanggal yang dipakai di seluruh halaman laporan.
     *
     * @return array{from:string, to:string}
     */
    public function rentangPreset(string $preset): array
    {
        [$from, $to] = match ($preset) {
            'hari_ini' => [today(), today()],
            '7_hari' => [today()->subDays(6), today()],
            'bulan_ini' => [today()->startOfMonth(), today()->endOfMonth()],
            'bulan_lalu' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
            '30_hari' => [today()->subDays(29), today()],
            default => [today()->subDays(29), today()],
        };

        return ['from' => $from->toDateString(), 'to' => $to->toDateString()];
    }

    /** Order pada rentang tanggal, tanpa order yang dibatalkan. */
    private function orderSah(?string $from, ?string $to)
    {
        return Order::query()
            ->where('status', '!=', OrderStatus::Dibatalkan->value)
            ->betweenDates($from, $to);
    }

    // ------------------------------------------------------- laporan penjualan

    /**
     * Ringkasan penjualan: total order, pendapatan, rata-rata, diskon.
     *
     * @return array{total_order:int, total_pendapatan:float, rata_rata:float, total_diskon:float, total_pajak:float}
     */
    public function ringkasanPenjualan(?string $from, ?string $to): array
    {
        $row = $this->orderSah($from, $to)
            ->selectRaw('COUNT(*) as total_order')
            ->selectRaw('COALESCE(SUM(total), 0) as total_pendapatan')
            ->selectRaw('COALESCE(SUM(discount_amount), 0) as total_diskon')
            ->selectRaw('COALESCE(SUM(tax_amount), 0) as total_pajak')
            ->first();

        $totalOrder = (int) ($row->total_order ?? 0);
        $pendapatan = (float) ($row->total_pendapatan ?? 0);

        return [
            'total_order' => $totalOrder,
            'total_pendapatan' => $pendapatan,
            'rata_rata' => $totalOrder > 0 ? round($pendapatan / $totalOrder, 2) : 0.0,
            'total_diskon' => (float) ($row->total_diskon ?? 0),
            'total_pajak' => (float) ($row->total_pajak ?? 0),
        ];
    }

    /**
     * Pendapatan per hari dalam rentang — dipakai tabel & grafik laporan penjualan.
     */
    public function penjualanHarian(?string $from, ?string $to): Collection
    {
        return $this->orderSah($from, $to)
            ->selectRaw('DATE(order_date) as tanggal')
            ->selectRaw('COUNT(*) as jumlah_order')
            ->selectRaw('COALESCE(SUM(total), 0) as pendapatan')
            ->selectRaw('COALESCE(SUM(discount_amount), 0) as diskon')
            ->groupByRaw('DATE(order_date)')
            ->orderByRaw('DATE(order_date)')
            ->get()
            ->map(fn ($row) => (object) [
                'tanggal' => $row->tanggal,
                'jumlah_order' => (int) $row->jumlah_order,
                'pendapatan' => (float) $row->pendapatan,
                'diskon' => (float) $row->diskon,
                'rata_rata' => (int) $row->jumlah_order > 0
                    ? round((float) $row->pendapatan / (int) $row->jumlah_order, 2)
                    : 0.0,
            ]);
    }

    // ---------------------------------------------------- layanan terlaris

    /**
     * Ranking layanan berdasarkan qty terjual dan pendapatan.
     * Join ke orders untuk menyaring rentang tanggal dan mengecualikan order batal.
     */
    public function layananTerlaris(?string $from, ?string $to, int $limit = 20): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->where('orders.status', '!=', OrderStatus::Dibatalkan->value)
            ->when($from, fn ($q) => $q->whereDate('orders.order_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('orders.order_date', '<=', $to))
            ->selectRaw('order_items.service_name as nama')
            ->selectRaw('order_items.unit as satuan')
            ->selectRaw('COALESCE(SUM(order_items.qty), 0) as total_qty')
            ->selectRaw('COALESCE(SUM(order_items.subtotal), 0) as total_pendapatan')
            ->selectRaw('COUNT(DISTINCT order_items.order_id) as jumlah_order')
            ->groupBy('order_items.service_name', 'order_items.unit')
            ->orderByDesc('total_pendapatan')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => (object) [
                'nama' => $row->nama,
                'satuan' => $row->satuan,
                'total_qty' => (float) $row->total_qty,
                'total_pendapatan' => (float) $row->total_pendapatan,
                'jumlah_order' => (int) $row->jumlah_order,
            ]);
    }

    // ------------------------------------------------- pendapatan per kasir

    /**
     * Kinerja per kasir: order yang dibuat dan pembayaran yang diterima.
     */
    public function pendapatanPerKasir(?string $from, ?string $to): Collection
    {
        // Order yang dibuat per kasir.
        $orderPerKasir = $this->orderSah($from, $to)
            ->selectRaw('created_by')
            ->selectRaw('COUNT(*) as jumlah_order')
            ->selectRaw('COALESCE(SUM(total), 0) as total_order')
            ->groupBy('created_by')
            ->get()
            ->keyBy('created_by');

        // Pembayaran yang diterima per kasir (dihitung dari paid_at).
        $bayarPerKasir = Payment::query()
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->whereNull('orders.deleted_at')
            ->when($from, fn ($q) => $q->whereDate('payments.paid_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payments.paid_at', '<=', $to))
            ->selectRaw('payments.user_id as user_id')
            ->selectRaw('COUNT(*) as jumlah_transaksi')
            ->selectRaw('COALESCE(SUM(payments.amount), 0) as total_bayar')
            ->groupBy('payments.user_id')
            ->get()
            ->keyBy('user_id');

        $userIds = $orderPerKasir->keys()->merge($bayarPerKasir->keys())->unique()->filter()->values();

        $users = User::with('role')->whereIn('id', $userIds)->get()->keyBy('id');

        return $userIds->map(function ($id) use ($orderPerKasir, $bayarPerKasir, $users) {
            $order = $orderPerKasir->get($id);
            $bayar = $bayarPerKasir->get($id);
            $user = $users->get($id);

            return (object) [
                'user_id' => $id,
                'nama' => $user?->name ?? 'Pengguna dihapus',
                'role' => $user?->role?->name ?? '-',
                'jumlah_order' => (int) ($order->jumlah_order ?? 0),
                'total_order' => (float) ($order->total_order ?? 0),
                'jumlah_transaksi' => (int) ($bayar->jumlah_transaksi ?? 0),
                'total_bayar' => (float) ($bayar->total_bayar ?? 0),
            ];
        })->sortByDesc('total_order')->values();
    }

    // ------------------------------------------------------- pengeluaran

    /** Rekap pengeluaran per kategori dalam rentang tanggal. */
    public function pengeluaranPerKategori(?string $from, ?string $to): Collection
    {
        return Expense::query()
            ->when($from, fn ($q) => $q->whereDate('expense_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('expense_date', '<=', $to))
            ->selectRaw('category')
            ->selectRaw('COUNT(*) as jumlah')
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => (object) [
                'category' => $row->category,
                'jumlah' => (int) $row->jumlah,
                'total' => (float) $row->total,
            ]);
    }

    public function totalPengeluaran(?string $from, ?string $to): float
    {
        return (float) Expense::query()
            ->when($from, fn ($q) => $q->whereDate('expense_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('expense_date', '<=', $to))
            ->sum('amount');
    }

    // ---------------------------------------------------------- laba rugi

    /**
     * Laba rugi sederhana: pendapatan − pengeluaran.
     *
     * @return array{pendapatan:float, pengeluaran:float, laba:float, margin:float}
     */
    public function labaRugi(?string $from, ?string $to): array
    {
        $pendapatan = (float) $this->orderSah($from, $to)->sum('total');
        $pengeluaran = $this->totalPengeluaran($from, $to);

        return [
            'pendapatan' => $pendapatan,
            'pengeluaran' => $pengeluaran,
            'laba' => round($pendapatan - $pengeluaran, 2),
            'margin' => $pendapatan > 0 ? round((($pendapatan - $pengeluaran) / $pendapatan) * 100, 2) : 0.0,
        ];
    }

    // ------------------------------------------------------- status order

    /**
     * Sebaran order per status + jumlah overdue + piutang.
     *
     * @return array{
     *     per_status:Collection,
     *     overdue:int,
     *     belum_lunas:int,
     *     total_piutang:float
     * }
     */
    public function statusOrder(?string $from, ?string $to): array
    {
        // Kolom di-alias supaya tidak terkena cast enum `status` pada model —
        // di sini kita butuh nilai mentahnya untuk di-group dan di-cast sendiri.
        $perStatus = Order::query()
            ->whereNull('deleted_at')
            ->betweenDates($from, $to)
            ->selectRaw('status as status_value')
            ->selectRaw('COUNT(*) as jumlah')
            ->selectRaw('COALESCE(SUM(total), 0) as total')
            ->groupBy('status')
            ->get()
            ->map(fn ($row) => (object) [
                'status' => OrderStatus::from($row->status_value),
                'jumlah' => (int) $row->jumlah,
                'total' => (float) $row->total,
            ])
            ->sortBy(function ($row) {
                // Urutkan sesuai alur produksi; Dibatalkan selalu di akhir.
                $urutan = array_search($row->status, OrderStatus::board(), true);

                return $urutan === false ? 99 : $urutan;
            })
            ->values();

        $overdue = Order::query()->overdue()->betweenDates($from, $to)->count();

        $piutangRow = Order::query()
            ->unpaid()
            ->where('status', '!=', OrderStatus::Dibatalkan->value)
            ->betweenDates($from, $to)
            ->selectRaw('COUNT(*) as jumlah')
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as piutang')
            ->first();

        return [
            'per_status' => $perStatus,
            'overdue' => $overdue,
            'belum_lunas' => (int) ($piutangRow->jumlah ?? 0),
            'total_piutang' => (float) ($piutangRow->piutang ?? 0),
        ];
    }

    // -------------------------------------------------------- dashboard

    /**
     * Statistik ringkas dashboard: hari ini vs kemarin, order aktif, siap diambil.
     *
     * @return array<string, mixed>
     */
    public function statistikDashboard(): array
    {
        $hariIni = Order::query()->whereDate('order_date', today());
        $kemarin = Order::query()->whereDate('order_date', today()->subDay());

        $orderHariIni = (clone $hariIni)->where('status', '!=', OrderStatus::Dibatalkan->value)->count();
        $orderKemarin = (clone $kemarin)->where('status', '!=', OrderStatus::Dibatalkan->value)->count();

        $pendapatanHariIni = (float) (clone $hariIni)->where('status', '!=', OrderStatus::Dibatalkan->value)->sum('total');
        $pendapatanKemarin = (float) (clone $kemarin)->where('status', '!=', OrderStatus::Dibatalkan->value)->sum('total');

        return [
            'order_hari_ini' => $orderHariIni,
            'order_kemarin' => $orderKemarin,
            'perubahan_order' => $this->persentasePerubahan($orderHariIni, $orderKemarin),
            'pendapatan_hari_ini' => $pendapatanHariIni,
            'pendapatan_kemarin' => $pendapatanKemarin,
            'perubahan_pendapatan' => $this->persentasePerubahan($pendapatanHariIni, $pendapatanKemarin),
            'sedang_diproses' => Order::query()->byStatus(OrderStatus::Diterima)->count()
                + Order::query()->byStatus(OrderStatus::Dicuci)->count()
                + Order::query()->byStatus(OrderStatus::Disetrika)->count(),
            'siap_diambil' => Order::query()->byStatus(OrderStatus::SiapDiambil)->count(),
        ];
    }

    /**
     * Pendapatan N hari terakhir untuk grafik garis dashboard.
     *
     * @return array{labels:array<int, string>, data:array<int, float>}
     */
    public function pendapatanHarian(int $hari = 7): array
    {
        $mulai = today()->subDays($hari - 1);

        $rows = Order::query()
            ->where('status', '!=', OrderStatus::Dibatalkan->value)
            ->whereDate('order_date', '>=', $mulai)
            ->selectRaw('DATE(order_date) as tanggal')
            ->selectRaw('COALESCE(SUM(total), 0) as pendapatan')
            ->groupByRaw('DATE(order_date)')
            ->pluck('pendapatan', 'tanggal');

        $labels = [];
        $data = [];

        for ($i = 0; $i < $hari; $i++) {
            $tanggal = $mulai->copy()->addDays($i)->toDateString();
            $labels[] = tanggal_indo($tanggal, withTime: false, withYear: false);
            $data[] = (float) ($rows[$tanggal] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * Distribusi order per status untuk grafik donut dashboard.
     *
     * @return array{labels:array<int, string>, data:array<int, int>, colors:array<int, string>}
     */
    public function distribusiStatus(): array
    {
        // Alias kolom supaya tidak terkena cast enum pada model — kita butuh
        // nilai mentah sebagai key array.
        $rows = Order::query()
            ->whereNull('deleted_at')
            ->selectRaw('status as status_value, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status_value');

        $labels = [];
        $data = [];
        $colors = [];

        foreach (OrderStatus::cases() as $status) {
            $jumlah = (int) ($rows[$status->value] ?? 0);

            if ($jumlah === 0) {
                continue;
            }

            $labels[] = $status->label();
            $data[] = $jumlah;
            $colors[] = $this->warnaHex($status->color());
        }

        return ['labels' => $labels, 'data' => $data, 'colors' => $colors];
    }

    /** Piutang berjalan — dipakai kartu ringkasan di dashboard admin. */
    public function totalPiutang(): float
    {
        return (float) Order::query()
            ->unpaid()
            ->where('status', '!=', OrderStatus::Dibatalkan->value)
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as piutang')
            ->value('piutang');
    }

    /** Persentase perubahan antar dua periode (null kalau pembanding nol). */
    private function persentasePerubahan(float|int $sekarang, float|int $sebelumnya): ?float
    {
        if ((float) $sebelumnya === 0.0) {
            return (float) $sekarang > 0 ? 100.0 : null;
        }

        return round((($sekarang - $sebelumnya) / $sebelumnya) * 100, 1);
    }

    /** Warna hex untuk Chart.js — satu-satunya tempat hex ditulis di PHP. */
    private function warnaHex(string $nama): string
    {
        return match ($nama) {
            'emerald' => '#10B981',
            'sky' => '#0EA5E9',
            'amber' => '#F59E0B',
            'rose' => '#F43F5E',
            'teal' => '#168C8C',
            default => '#94A3B8',
        };
    }
}
