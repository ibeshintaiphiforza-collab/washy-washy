<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerPointRequest;
use App\Http\Requests\CustomerRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Outlet;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    /**
     * Pilihan pengurutan daftar pelanggan: kunci => [label, kolom, arah].
     */
    private const URUTAN = [
        'terbaru' => ['label' => 'Terbaru', 'kolom' => 'created_at', 'arah' => 'desc'],
        'nama' => ['label' => 'Nama A-Z', 'kolom' => 'name', 'arah' => 'asc'],
        'order' => ['label' => 'Order Terbanyak', 'kolom' => 'total_orders', 'arah' => 'desc'],
        'belanja' => ['label' => 'Belanja Terbesar', 'kolom' => 'total_spent', 'arah' => 'desc'],
        'poin' => ['label' => 'Poin Terbanyak', 'kolom' => 'loyalty_points', 'arah' => 'desc'],
    ];

    /**
     * Daftar pelanggan beserta pencarian dan pengurutan.
     * Kolom total_orders/total_spent sudah didenormalisasi, jadi tidak perlu
     * menghitung ulang lewat relasi.
     */
    public function index(Request $request): View
    {
        $this->authorize('customers.view');

        $filters = [
            'q' => trim((string) $request->input('q')),
            'sort' => $this->kunciUrutan($request->input('sort')),
        ];

        $customers = $this->query($filters)
            ->paginate(15)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'filters' => $filters,
            'pilihanUrutan' => collect(self::URUTAN)->map(fn ($item) => $item['label'])->all(),
            'totalPelanggan' => Customer::count(),
            'pelangganBaru' => Customer::where('created_at', '>=', now()->startOfMonth())->count(),
            'title' => 'Pelanggan',
            'subtitle' => 'Data pelanggan, riwayat order, dan poin loyalitas.',
        ]);
    }

    public function create(): View
    {
        $this->authorize('customers.manage');

        return view('customers.create', [
            'customer' => new Customer(['loyalty_points' => 0]),
            'title' => 'Pelanggan Baru',
            'subtitle' => 'Kode pelanggan dibuat otomatis oleh sistem.',
        ]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = DB::transaction(function () use ($request) {
            return Customer::create([
                ...$request->validated(),
                'code' => Customer::generateCode(),
                'outlet_id' => $request->user()?->outlet_id ?? Outlet::default()?->id,
                'loyalty_points' => 0,
            ]);
        });

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Pelanggan '.$customer->name.' berhasil ditambahkan dengan kode '.$customer->code.'.');
    }

    public function show(Customer $customer): View
    {
        $this->authorize('customers.view');

        $customer->load('outlet:id,name');

        // Riwayat order di-eager-load beserta itemnya supaya tabel tidak N+1.
        $orders = $customer->orders()
            ->with(['items', 'creator:id,name'])
            ->latest('order_date')
            ->paginate(10, ['*'], 'halaman')
            ->withQueryString();

        $ringkasan = $customer->orders()
            ->whereNotIn('status', ['dibatalkan'])
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total), 0) as belanja, COALESCE(AVG(total), 0) as rata_rata, MAX(order_date) as terakhir')
            ->first();

        return view('customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'ringkasan' => $ringkasan,
            'title' => $customer->name,
            'subtitle' => 'Profil pelanggan '.$customer->code,
        ]);
    }

    public function edit(Customer $customer): View
    {
        $this->authorize('customers.manage');

        return view('customers.edit', [
            'customer' => $customer,
            'title' => 'Ubah Pelanggan',
            'subtitle' => $customer->name.' · '.$customer->code,
        ]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Data pelanggan '.$customer->name.' berhasil diperbarui.');
    }

    /**
     * Soft delete — order lama tetap tersimpan dan tetap menunjuk pelanggan ini.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('customers.manage');

        $nama = $customer->name;
        $jumlahOrder = $customer->orders()->count();

        $customer->delete();

        $pesan = 'Pelanggan '.$nama.' berhasil dihapus.';

        if ($jumlahOrder > 0) {
            $pesan .= ' Riwayat '.$jumlahOrder.' order-nya tetap tersimpan.';
        }

        return redirect()->route('customers.index')->with('success', $pesan);
    }

    /**
     * Export CSV sesuai filter yang sedang aktif.
     * BOM UTF-8 ditambahkan supaya Excel membaca karakter Indonesia dengan benar.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('customers.view');

        $filters = [
            'q' => trim((string) $request->input('q')),
            'sort' => $this->kunciUrutan($request->input('sort')),
        ];

        $customers = $this->query($filters)->limit(10000)->get();

        $namaBerkas = 'pelanggan-'.now()->format('Ymd-His').'.csv';

        $callback = function () use ($customers) {
            $keluaran = fopen('php://output', 'w');

            // BOM UTF-8 agar Excel tidak merusak karakter beraksen.
            fwrite($keluaran, "\xEF\xBB\xBF");

            fputcsv($keluaran, [
                'Kode', 'Nama', 'Nomor HP', 'Email', 'Alamat',
                'Total Order', 'Total Belanja', 'Poin', 'Terdaftar',
            ], ';');

            foreach ($customers as $customer) {
                fputcsv($keluaran, [
                    $customer->code,
                    $customer->name,
                    $customer->phone,
                    $customer->email ?? '',
                    str_replace(["\r", "\n"], ' ', (string) $customer->address),
                    $customer->total_orders,
                    (float) $customer->total_spent,
                    $customer->loyalty_points,
                    tanggal_indo($customer->created_at, withTime: false),
                ], ';');
            }

            fclose($keluaran);
        };

        return response()->streamDownload($callback, $namaBerkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$namaBerkas.'"',
        ]);
    }

    /**
     * Tambah/kurangi poin loyalitas. Bukan update kolom biasa, jadi
     * log aktivitasnya ditulis manual di sini.
     */
    public function tambahPoin(CustomerPointRequest $request, Customer $customer): RedirectResponse
    {
        $poin = (int) $request->validated('points');
        $sebelum = $customer->loyalty_points;

        $customer->forceFill(['loyalty_points' => $sebelum + $poin])->save();

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'updated',
            'model_type' => Customer::class,
            'model_id' => $customer->id,
            'description' => sprintf(
                'Poin pelanggan %s %s %s poin (%s menjadi %s).',
                $customer->name,
                $poin >= 0 ? 'ditambah' : 'dikurangi',
                number_format(abs($poin), 0, ',', '.'),
                number_format($sebelum, 0, ',', '.'),
                number_format($customer->loyalty_points, 0, ',', '.'),
            ),
            'properties' => [
                'nama' => $customer->name,
                'sebelum' => ['loyalty_points' => $sebelum],
                'sesudah' => ['loyalty_points' => $customer->loyalty_points],
                'keterangan' => $request->validated('note'),
            ],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', sprintf(
            'Poin %s berhasil %s %s. Total poin sekarang %s.',
            $customer->name,
            $poin >= 0 ? 'ditambah' : 'dikurangi',
            number_format(abs($poin), 0, ',', '.'),
            number_format($customer->loyalty_points, 0, ',', '.'),
        ));
    }

    /** Query dasar daftar pelanggan: filter pencarian + pengurutan. */
    private function query(array $filters): Builder
    {
        $urut = self::URUTAN[$filters['sort']];

        return Customer::query()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters) {
                $kata = '%'.$filters['q'].'%';

                $query->where(function (Builder $sub) use ($kata) {
                    $sub->where('name', 'like', $kata)
                        ->orWhere('phone', 'like', $kata)
                        ->orWhere('code', 'like', $kata);
                });
            })
            ->orderBy($urut['kolom'], $urut['arah'])
            ->orderBy('id', 'desc');
    }

    /** Pastikan kunci pengurutan yang dipakai selalu salah satu dari daftar. */
    private function kunciUrutan(mixed $sort): string
    {
        return is_string($sort) && array_key_exists($sort, self::URUTAN) ? $sort : 'terbaru';
    }
}
