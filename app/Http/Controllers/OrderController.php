<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeOrderStatusRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use App\Support\OrderStatus;
use App\Support\PaymentMethod;
use App\Support\PaymentStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly PaymentService $paymentService,
        private readonly OrderStatusService $statusService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('orders.view');

        // Eager load relasi yang dirender supaya tidak N+1.
        $query = Order::with(['customer:id,name,phone,code', 'creator:id,name'])
            ->latest('order_date');

        $this->terapkanFilter($query, $request);

        $order = $query->paginate(15)->withQueryString();

        return view('orders.index', [
            'order' => $order,
            'filter' => $request->only(['q', 'status', 'payment_status', 'customer_id', 'created_by', 'express', 'from', 'to']),
            'daftarStatus' => collect(OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]),
            'daftarPembayaran' => collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]),
            'daftarKasir' => User::orderBy('name')->pluck('name', 'id'),
            'title' => 'Manajemen Order',
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorize('orders.view');

        $order->load([
            'customer',
            'creator.role',
            'outlet',
            'items.service',
            'payments.user',
            'statusLogs.user',
        ]);

        return view('orders.show', [
            'order' => $order,
            'opsiStatus' => $this->statusService->opsiBerikutnya($order),
            'metodePembayaran' => collect(PaymentMethod::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()]),
            'bolehLihatNominal' => auth()->user()->can('reports.view'),
            'title' => 'Detail Order',
            'subtitle' => $order->invoice_no,
        ]);
    }

    public function edit(Order $order): View
    {
        $this->authorize('orders.update');

        if (! $order->bisaDiedit()) {
            return redirect()
                ->route('orders.show', $order)
                ->with('warning', 'Order yang sudah '.$order->status->label().' tidak bisa diubah lagi.');
        }

        $order->load('items.service');

        return view('orders.edit', [
            'order' => $order,
            'kategori' => ServiceCategory::with(['activeServices' => fn ($q) => $q->orderBy('name')])
                ->orderBy('sort_order')
                ->get(),
            // Data layanan diratakan untuk filter pencarian di sisi klien.
            'semuaLayanan' => Service::query()
                ->active()
                ->get()
                ->map(fn (Service $s) => [
                    'id' => $s->id,
                    'nama' => $s->name,
                    'satuan' => $s->unit->short(),
                    'harga' => (float) $s->price,
                    'harga_express' => $s->express_price !== null ? (float) $s->express_price : null,
                    'express' => (bool) $s->is_express_available,
                    'min_qty' => (float) $s->min_qty,
                    'desimal' => $s->unit->desimalDiizinkan(),
                    'durasi' => (int) $s->duration_hours,
                ])
                ->values(),
            'pelanggan' => Customer::orderBy('name')->get(['id', 'name', 'phone', 'code']),
            'title' => 'Ubah Order',
            'subtitle' => $order->invoice_no,
        ]);
    }

    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        $this->orderService->perbaruiOrder($order, $request->validated());

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Order '.$order->invoice_no.' berhasil diperbarui.');
    }

    /** Pindahkan status order — dipakai dari halaman detail maupun papan produksi. */
    public function ubahStatus(ChangeOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();

        $this->statusService->ubahStatus(
            $order,
            OrderStatus::from($data['status']),
            $request->user(),
            $data['notes'] ?? null,
        );

        return back()->with('success', 'Status order '.$order->invoice_no.' berhasil diubah.');
    }

    public function simpanPembayaran(StorePaymentRequest $request, Order $order): RedirectResponse
    {
        $this->paymentService->proses($order, $request->validated(), $request->user());

        return back()->with('success', 'Pembayaran untuk '.$order->invoice_no.' berhasil dicatat.');
    }

    /** Batalkan order — wajib menyertakan alasan. */
    public function batalkan(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('orders.delete');

        $data = $request->validate([
            'notes' => ['required', 'string', 'max:300'],
        ], [
            'notes.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        $this->statusService->ubahStatus(
            $order,
            OrderStatus::Dibatalkan,
            $request->user(),
            $data['notes'],
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Order '.$order->invoice_no.' telah dibatalkan.');
    }

    /** Halaman nota siap cetak (thermal 80mm). */
    public function nota(Request $request, Order $order): View
    {
        $this->authorize('orders.print');

        $order->load(['customer', 'creator', 'outlet', 'items', 'payments']);

        return view('orders.nota', [
            'order' => $order,
            'outlet' => $order->outlet,
            'tampilkanLogo' => (bool) \App\Models\Setting::get('receipt_show_logo', true, $order->outlet_id),
            'tampilkanKasir' => (bool) \App\Models\Setting::get('receipt_show_cashier', true, $order->outlet_id),
            'title' => 'Nota '.$order->invoice_no,
        ]);    }

    /** Alias lama dari nota — dipakai tombol "Cetak Ulang". */
    public function cetak(Request $request, Order $order): View
    {
        return $this->nota($request, $order);
    }

    /** Terapkan semua filter daftar order ke query builder. */
    private function terapkanFilter($query, Request $request): void
    {
        $query
            ->when($request->filled('q'), function ($q) use ($request) {
                $kata = trim($request->input('q'));
                $q->where(function ($sub) use ($kata) {
                    $sub->where('invoice_no', 'like', "%{$kata}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$kata}%")
                            ->orWhere('phone', 'like', "%{$kata}%"));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->byStatus($request->input('status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->input('payment_status')))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->input('customer_id')))
            ->when($request->filled('created_by'), fn ($q) => $q->where('created_by', $request->input('created_by')))
            ->when($request->input('express') === '1', fn ($q) => $q->express())
            ->betweenDates($request->input('from'), $request->input('to'));
    }
}