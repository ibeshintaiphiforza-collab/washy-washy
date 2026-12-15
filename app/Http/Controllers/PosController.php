<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\StorePosCustomerRequest;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly PaymentService $paymentService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('pos.access');

        // Kategori + layanan aktif, diurutkan sesuai sort_order kategori.
        $kategori = ServiceCategory::query()
            ->where('is_active', true)
            ->with(['activeServices' => fn ($q) => $q->orderBy('name')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $outlet = $request->user()->outlet ?? \App\Models\Outlet::default();

        // Data layanan diratakan jadi satu array supaya Alpine bisa memfilter
        // kategori & pencarian tanpa request tambahan ke server.
        $semuaLayanan = $kategori->flatMap(fn (ServiceCategory $kat) => $kat->activeServices->map(fn (Service $s) => [
            'id' => $s->id,
            'nama' => $s->name,
            'kategori_id' => $kat->id,
            'kategori' => $kat->name,
            'satuan' => $s->unit->short(),
            'harga' => (float) $s->price,
            'harga_express' => $s->express_price !== null ? (float) $s->express_price : null,
            'express' => (bool) $s->is_express_available,
            'min_qty' => (float) $s->min_qty,
            'desimal' => $s->unit->desimalDiizinkan(),
            'durasi' => (int) $s->duration_hours,
        ]))->values();

        return view('pos.index', [
            'kategori' => $kategori,
            'semuaLayanan' => $semuaLayanan,
            'outlet' => $outlet,
            'taxPercent' => (float) ($outlet?->tax_percent ?? 0),
            'allowPartial' => (bool) \App\Models\Setting::get('allow_partial_payment', true, $outlet?->id),
            'title' => 'Kasir / POS',
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Buat order + item + log status dalam satu transaksi (di OrderService).
        $order = $this->orderService->buatOrder($data, $request->user());

        // Kalau kasir menekan "Simpan & Bayar", sekalian catat pembayarannya.
        if (! empty($data['payment']['amount'])) {
            $this->paymentService->proses($order, $data['payment'], $request->user());
            $order->refresh();
        }

        $pesan = $order->payment_status === \App\Support\PaymentStatus::Lunas
            ? 'Order '.$order->invoice_no.' berhasil disimpan dan sudah lunas.'
            : 'Order '.$order->invoice_no.' berhasil disimpan.';

        return redirect()
            ->route('orders.show', $order)
            ->with('success', $pesan);
    }

    /**
     * Autocomplete pelanggan di POS: cari berdasarkan nama, nomor HP, atau kode.
     */
    public function cariPelanggan(Request $request): JsonResponse
    {
        $this->authorize('pos.access');

        $kata = trim((string) $request->query('q', ''));

        if (mb_strlen($kata) < 2) {
            return response()->json(['data' => []]);
        }

        $hasil = Customer::query()
            ->where(function ($q) use ($kata) {
                $q->where('name', 'like', "%{$kata}%")
                    ->orWhere('phone', 'like', "%{$kata}%")
                    ->orWhere('code', 'like', "%{$kata}%");
            })
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'code', 'name', 'phone', 'total_orders', 'loyalty_points']);

        return response()->json([
            'data' => $hasil->map(fn (Customer $c) => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'phone' => $c->phone,
                'total_orders' => $c->total_orders,
                'loyalty_points' => $c->loyalty_points,
            ]),
        ]);
    }

    /**
     * Pelanggan baru yang dibuat cepat dari dalam POS.
     */
    public function simpanPelanggan(StorePosCustomerRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Tolak nomor HP yang sudah terdaftar — arahkan kasir memilih
        // pelanggan yang sudah ada daripada membuat data ganda.
        $sudahAda = Customer::where('phone', $data['phone'])->first();

        if ($sudahAda) {
            return response()->json([
                'message' => 'Nomor HP ini sudah terdaftar atas nama '.$sudahAda->name.'.',
                'customer' => [
                    'id' => $sudahAda->id,
                    'code' => $sudahAda->code,
                    'name' => $sudahAda->name,
                    'phone' => $sudahAda->phone,
                    'total_orders' => $sudahAda->total_orders,
                    'loyalty_points' => $sudahAda->loyalty_points,
                ],
            ], 422);
        }

        $customer = DB::transaction(function () use ($data, $request) {
            return Customer::create([
                'outlet_id' => $request->user()->outlet_id ?? \App\Models\Outlet::default()?->id,
                'code' => Customer::generateCode(),
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return response()->json([
            'message' => 'Pelanggan '.$customer->name.' berhasil ditambahkan.',
            'customer' => [
                'id' => $customer->id,
                'code' => $customer->code,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'total_orders' => 0,
                'loyalty_points' => 0,
            ],
        ], 201);
    }
}
