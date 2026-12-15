<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $laporan): View
    {
        $user = $request->user();

        $statistik = $laporan->statistikDashboard();

        // Grafik pendapatan hanya untuk yang boleh melihat laporan keuangan.
        $punyaLaporan = $user->can('reports.view');

        // Order terbaru — eager load supaya tidak N+1 saat render tabel.
        $orderTerbaru = Order::with(['customer:id,name,phone', 'creator:id,name'])
            ->latest('order_date')
            ->limit(8)
            ->get();

        // Perlu perhatian: overdue dan belum lunas.
        $overdue = Order::with(['customer:id,name,phone'])
            ->overdue()
            ->orderBy('estimated_done_at')
            ->limit(5)
            ->get();

        $belumLunas = Order::with(['customer:id,name,phone'])
            ->unpaid()
            ->where('status', '!=', \App\Support\OrderStatus::Dibatalkan->value)
            ->orderBy('order_date')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'statistik' => $statistik,
            'orderTerbaru' => $orderTerbaru,
            'overdue' => $overdue,
            'belumLunas' => $belumLunas,
            'punyaLaporan' => $punyaLaporan,
            'grafikPendapatan' => $punyaLaporan ? $laporan->pendapatanHarian(7) : null,
            'grafikStatus' => $laporan->distribusiStatus(),
            'totalPiutang' => $punyaLaporan ? $laporan->totalPiutang() : null,
            'kasirAktif' => User::where('is_active', true)->count(),
            'title' => 'Dashboard',
        ]);
    }
}
