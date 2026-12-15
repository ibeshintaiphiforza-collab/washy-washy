<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\OrderStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductionController extends Controller
{
    /**
     * Papan kanban produksi. Hanya menampilkan order aktif — order yang
     * sudah diambil atau dibatalkan keluar dari papan.
     */
    public function index(Request $request): View
    {
        $this->authorize('production.view');

        $order = $this->query($request)->get();

        return view('production.index', [
            'kolom' => $this->susunKolom($order),
            'filter' => $request->only(['q', 'express', 'from', 'to']),
            'jumlahAktif' => $order->count(),
            'jumlahOverdue' => $order->filter(fn (Order $o) => $o->is_overdue)->count(),
            'title' => 'Papan Produksi',
            'subtitle' => 'Papan diperbarui otomatis setiap 30 detik',
        ]);
    }

    /**
     * Endpoint JSON untuk auto-refresh papan — dipanggil setiap 30 detik
     * dari halaman, supaya layar produksi selalu menampilkan data terbaru.
     */
    public function data(Request $request): JsonResponse
    {
        $this->authorize('production.view');

        $order = $this->query($request)->get();

        return response()->json([
            'kolom' => collect($this->susunKolom($order))->map(fn ($kolom) => [
                'status' => $kolom['status']->value,
                'label' => $kolom['status']->label(),
                'jumlah' => $kolom['order']->count(),
                'order' => $kolom['order']->map(fn (Order $o) => $this->kartu($o)),
            ]),
            'jumlah_aktif' => $order->count(),
            'jumlah_overdue' => $order->filter(fn (Order $o) => $o->is_overdue)->count(),
            'diperbarui_pada' => now()->format('H:i:s'),
        ]);
    }

    /** Query dasar papan produksi, sudah menerapkan filter. */
    private function query(Request $request)
    {
        return Order::with(['customer:id,name,phone', 'items:id,order_id,qty,unit'])
            ->active()
            ->when($request->filled('q'), function ($q) use ($request) {
                $kata = trim($request->input('q'));
                $q->where(function ($sub) use ($kata) {
                    $sub->where('invoice_no', 'like', "%{$kata}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$kata}%")
                            ->orWhere('phone', 'like', "%{$kata}%"));
                });
            })
            ->when($request->input('express') === '1', fn ($q) => $q->express())
            ->betweenDates($request->input('from'), $request->input('to'))
            ->orderBy('estimated_done_at');
    }

    /**
     * Kelompokkan order ke kolom sesuai statusnya.
     *
     * @return array<int, array{status: OrderStatus, order: \Illuminate\Support\Collection}>
     */
    private function susunKolom($order): array
    {
        return collect(OrderStatus::board())
            ->map(fn (OrderStatus $status) => [
                'status' => $status,
                'order' => $order->where('status', $status)->values(),
            ])
            ->all();
    }

    /**
     * Bentuk data satu kartu order untuk endpoint JSON. Nominal uang
     * sengaja tidak disertakan — papan produksi tidak menampilkan pendapatan.
     *
     * @return array<string, mixed>
     */
    private function kartu(Order $order): array
    {
        return [
            'id' => $order->id,
            'invoice_no' => $order->invoice_no,
            'pelanggan' => $order->customer?->name ?? '-',
            'telepon' => $order->customer?->phone,
            'jumlah_item' => $order->items->count(),
            'total_qty' => (float) $order->items->sum('qty'),
            'express' => $order->express_flag,
            'overdue' => $order->is_overdue,
            'masuk' => tanggal_indo($order->order_date, withYear: false),
            'estimasi' => tanggal_indo($order->estimated_done_at, withYear: false),
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'status_color' => $order->status->color(),
            'aksi' => collect($order->status->transisiYangDiizinkan())
                ->map(fn (OrderStatus $s) => [
                    'value' => $s->value,
                    'label' => $s->label(),
                    'icon' => $s->icon(),
                ])
                ->values(),
            'detail_url' => route('orders.show', $order),
        ];
    }
}
