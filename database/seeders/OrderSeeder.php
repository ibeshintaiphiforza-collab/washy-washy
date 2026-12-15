<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\OrderStatus;
use App\Support\PaymentMethod;
use App\Support\PaymentStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi database dengan riwayat order nyata 30 hari terakhir supaya
 * dashboard dan laporan langsung ada isinya. Semua angka dihitung lewat
 * OrderService/PaymentService — jadi totalnya konsisten dengan aturan aplikasi.
 */
class OrderSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::exists()) {
            return;
        }

        $orderService = app(OrderService::class);
        $paymentService = app(PaymentService::class);

        $kasir = User::whereIn('username', ['kasir', 'kasir2'])->get();
        $pelanggan = Customer::all();
        $layanan = Service::with('serviceCategory')->where('is_active', true)->get();

        if ($kasir->isEmpty() || $pelanggan->isEmpty() || $layanan->isEmpty()) {
            return;
        }

        $catatanPelanggan = [
            'Tolong pisahkan pakaian putih.',
            'Jangan pakai pewangi yang menyengat.',
            'Ada satu kemeja yang perlu dijahit ulang.',
            null,
            null,
            'Ambil sore hari kalau sudah selesai.',
            null,
            'Boneka milik anak, mohon hati-hati.',
        ];

        // 34 order tersebar di 30 hari terakhir. Hari-hari terakhir diberi
        // porsi lebih banyak supaya papan produksi dan dashboard ada isinya.
        $offsetHari = $this->sebaranHari(totalHari: 30, jumlahOrder: 34);

        foreach ($offsetHari as $i => $hariKeBelakang) {
            // Sedikit variasi jam operasional (08:00–19:00).
            $jam = 8 + ($i * 3) % 11;
            $menit = ($i * 17) % 60;

            $tanggalOrder = today()->subDays($hariKeBelakang)->setTime($jam, $menit);

            if ($tanggalOrder->isFuture()) {
                $tanggalOrder = now()->subMinutes(($i + 1) * 7);
            }

            $this->buatSatuOrder(
                orderService: $orderService,
                paymentService: $paymentService,
                kasir: $kasir[$i % $kasir->count()],
                pelanggan: $pelanggan[$i % $pelanggan->count()],
                layanan: $layanan,
                tanggalOrder: $tanggalOrder,
                index: $i,
                catatan: $catatanPelanggan[$i % count($catatanPelanggan)],
            );
        }

        $this->perbaruiTotalPelanggan();
        $this->buatPengeluaran();
    }

    /**
     * Sebaran hari ke belakang (0 = hari ini) untuk sejumlah order.
     * Tujuh hari terakhir mendapat porsi ~50% supaya ada order aktif
     * yang bisa dikerjakan di papan produksi.
     *
     * @return array<int, int>
     */
    private function sebaranHari(int $totalHari, int $jumlahOrder): array
    {
        $orderTerbaru = max(1, (int) round($jumlahOrder * 0.5));
        $sisa = $jumlahOrder - $orderTerbaru;

        $offset = [];

        // Hari ini sampai 6 hari ke belakang.
        for ($i = 0; $i < $orderTerbaru; $i++) {
            $offset[] = $i % 7;
        }

        // Sisanya tersebar merata di hari ke-7 sampai ke-(totalHari-1).
        for ($i = 0; $i < $sisa; $i++) {
            $offset[] = $sisa > 1
                ? 7 + (int) round(($i / ($sisa - 1)) * ($totalHari - 8))
                : 7;
        }

        // Urutkan dari paling lama ke paling baru, supaya nomor invoice
        // naik seiring waktu.
        rsort($offset);

        return $offset;
    }

    private function buatSatuOrder(
        OrderService $orderService,
        PaymentService $paymentService,
        User $kasir,
        Customer $pelanggan,
        $layanan,
        Carbon $tanggalOrder,
        int $index,
        ?string $catatan,
    ): void {
        // Sebagian order ditandai express (setiap order ke-4).
        $express = $index % 4 === 0;

        // Pilih 1–3 layanan berbeda per order.
        $jumlahItem = 1 + ($index % 3);
        $dipilih = $layanan->shuffle()->take($jumlahItem);

        $items = [];

        foreach ($dipilih as $service) {
            // Layanan express hanya dipakai kalau order ditandai express.
            if ($express && ! $service->is_express_available) {
                continue;
            }

            $minQty = (float) $service->min_qty;

            if ($service->unit->value === 'kg') {
                // Qty kiloan dengan satu desimal, mis. 3.5 kg.
                $qty = $minQty + (($index % 5) * 0.5);
            } else {
                $qty = $minQty + ($index % 3);
            }

            $items[] = ['service_id' => $service->id, 'qty' => round($qty, 2)];
        }

        if ($items === []) {
            $items[] = ['service_id' => $layanan->first()->id, 'qty' => (float) $layanan->first()->min_qty];
        }

        // Diskon sesekali: 10% untuk setiap order ke-7.
        $diskonPersen = $index % 7 === 0 && $index > 0 ? 10.0 : 0.0;

        $order = $orderService->buatOrder([
            'customer_id' => $pelanggan->id,
            'items' => $items,
            'express_flag' => $express,
            'discount_percent' => $diskonPersen,
            'notes' => $catatan,
            'order_date' => $tanggalOrder,
        ], $kasir);

        // Order lama diberi tanggal sesuai riwayat, bukan waktu seeding.
        $estimasi = $orderService->hitungEstimasi(
            $order->items->map(fn ($item) => ['duration_hours' => $this->durasiItem($item->service_id, $express)])->all(),
            $tanggalOrder,
            $express,
        );

        $order->forceFill([
            'order_date' => $tanggalOrder,
            'estimated_done_at' => $estimasi,
            'created_at' => $tanggalOrder,
            'updated_at' => $tanggalOrder,
        ])->save();

        $order->items()->update(['created_at' => $tanggalOrder, 'updated_at' => $tanggalOrder]);
        $order->statusLogs()->update(['created_at' => $tanggalOrder]);

        $this->jalankanSiklusStatus($order->fresh('items'), $kasir, $tanggalOrder, $index, $express);
        $this->prosesPembayaran($paymentService, $order->fresh(), $kasir, $tanggalOrder, $index);
    }

    /**
     * Pindahkan order ke status akhir sesuai umurnya, dengan log yang
     * timestamp-nya masuk akal (berurutan setelah waktu order).
     */
    private function jalankanSiklusStatus(Order $order, User $kasir, Carbon $tanggalOrder, int $index, bool $express): void
    {
        $umurHari = $tanggalOrder->diffInDays(now());

        // Order yang dibatalkan (setiap order ke-13, kecuali yang terbaru).
        if ($index % 13 === 6 && $umurHari >= 2) {
            DB::table('order_status_logs')->insert([
                'order_id' => $order->id,
                'user_id' => $kasir->id,
                'from_status' => OrderStatus::Diterima->value,
                'to_status' => OrderStatus::Dibatalkan->value,
                'notes' => 'Pelanggan membatalkan pesanan via telepon.',
                'created_at' => $tanggalOrder->copy()->addHours(3),
            ]);

            $order->forceFill([
                'status' => OrderStatus::Dibatalkan,
                'updated_at' => $tanggalOrder->copy()->addHours(3),
            ])->save();

            return;
        }

        // Tentukan status akhir berdasarkan umur order.
        $statusAkhir = match (true) {
            $umurHari <= 1 => $index % 3 === 0 ? OrderStatus::Disetrika : OrderStatus::Dicuci,
            $umurHari <= 3 => $index % 2 === 0 ? OrderStatus::SiapDiambil : OrderStatus::Disetrika,
            $umurHari <= 6 => $index % 3 === 0 ? OrderStatus::Diambil : OrderStatus::SiapDiambil,
            default => OrderStatus::Diambil,
        };

        $alur = [OrderStatus::Diterima, OrderStatus::Dicuci, OrderStatus::Disetrika, OrderStatus::SiapDiambil, OrderStatus::Diambil];
        $jamBerjalan = $tanggalOrder->copy();

        foreach ($alur as $status) {
            if ($status === OrderStatus::Diterima) {
                continue; // sudah tercatat saat order dibuat
            }

            $jamBerjalan = $jamBerjalan->copy()->addHours($express ? 4 : 12);

            DB::table('order_status_logs')->insert([
                'order_id' => $order->id,
                'user_id' => $kasir->id,
                'from_status' => null,
                'to_status' => $status->value,
                'notes' => null,
                'created_at' => $jamBerjalan,
            ]);

            if ($status === $statusAkhir) {
                break;
            }
        }

        // Perbaiki from_status tiap baris log supaya timeline konsisten.
        $this->rapikanFromStatus($order);

        $perubahan = ['status' => $statusAkhir, 'updated_at' => $jamBerjalan];

        if ($statusAkhir === OrderStatus::Diambil) {
            $perubahan['picked_up_at'] = $jamBerjalan;
            $perubahan['completed_at'] = $jamBerjalan;
        }

        $order->forceFill($perubahan)->save();
    }

    /** Isi from_status berurutan pada log status sebuah order. */
    private function rapikanFromStatus(Order $order): void
    {
        $logs = DB::table('order_status_logs')
            ->where('order_id', $order->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $sebelumnya = null;

        foreach ($logs as $log) {
            DB::table('order_status_logs')->where('id', $log->id)->update(['from_status' => $sebelumnya]);
            $sebelumnya = $log->to_status;
        }
    }

    /**
     * Sebagian besar order lunas; sisanya dibiarkan belum bayar atau
     * bayar sebagian supaya laporan piutang punya isi.
     */
    private function prosesPembayaran(PaymentService $paymentService, Order $order, User $kasir, Carbon $tanggalOrder, int $index): void
    {
        if ($order->status === OrderStatus::Dibatalkan) {
            return;
        }

        // Order ke-5 belum bayar, order ke-9 bayar sebagian (DP).
        $belumBayar = $index % 5 === 4;
        $bayarSebagian = $index % 9 == 8 && (bool) Setting::get('allow_partial_payment', true);

        if ($belumBayar) {
            return;
        }

        $metode = match ($index % 4) {
            0 => PaymentMethod::Cash,
            1 => PaymentMethod::Transfer,
            2 => PaymentMethod::Qris,
            default => PaymentMethod::Ewallet,
        };

        $total = (float) $order->total;

        if ($bayarSebagian) {
            $nominal = round($total * 0.5, 2);
        } elseif ($metode->butuhKembalian()) {
            // Tunai dibulatkan ke atas ke kelipatan 5.000 supaya ada kembalian.
            $nominal = ceil($total / 5000) * 5000;
        } else {
            $nominal = $total;
        }

        $payment = $paymentService->proses($order, [
            'amount' => $nominal,
            'method' => $metode->value,
            'reference' => $metode->butuhReferensi() ? strtoupper($metode->value).'-'.now()->format('ymd').'-'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) : null,
            'notes' => null,
        ], $kasir);

        // Sesuaikan waktu bayar dengan tanggal order supaya laporan harian cocok.
        $waktuBayar = $tanggalOrder->copy()->addMinutes(15);

        $payment->forceFill(['paid_at' => $waktuBayar, 'created_at' => $waktuBayar, 'updated_at' => $waktuBayar])->save();
        $order->forceFill(['updated_at' => $waktuBayar])->save();
    }

    /** Samakan total_orders & total_spent pelanggan dengan order nyata. */
    private function perbaruiTotalPelanggan(): void
    {
        foreach (Customer::all() as $customer) {
            $customer->recalculateTotals();
        }
    }

    /** Pengeluaran operasional beberapa bulan terakhir untuk laporan laba rugi. */
    private function buatPengeluaran(): void
    {
        if (\App\Models\Expense::exists()) {
            return;
        }

        $outlet = \App\Models\Outlet::first();
        $admin = User::where('username', 'admin')->first();

        $pengeluaran = [
            ['Listrik', 'Tagihan listrik bulan lalu', 1250000, 25],
            ['Air', 'Tagihan PDAM bulan lalu', 480000, 24],
            ['Deterjen', 'Pembelian deterjen & pewangi 20 kg', 1650000, 20],
            ['Gaji', 'Gaji karyawan periode lalu', 6500000, 15],
            ['Perawatan', 'Servis mesin cuci unit 2', 850000, 12],
            ['Listrik', 'Tagihan listrik bulan ini', 1180000, 5],
            ['Deterjen', 'Pembelian deterjen 10 kg', 820000, 3],
            ['Air', 'Tagihan PDAM bulan ini', 450000, 2],
        ];

        foreach ($pengeluaran as [$kategori, $deskripsi, $nominal, $hariLalu]) {
            \App\Models\Expense::create([
                'outlet_id' => $outlet->id,
                'user_id' => $admin?->id,
                'category' => $kategori,
                'description' => $deskripsi,
                'amount' => $nominal,
                'expense_date' => today()->subDays($hariLalu),
            ]);
        }
    }

    /** Durasi pengerjaan layanan, dipakai untuk menghitung estimasi selesai. */
    private function durasiItem(int $serviceId, bool $express): int
    {
        $service = Service::find($serviceId);

        return $service ? $service->durationFor($express) : 48;
    }
}
