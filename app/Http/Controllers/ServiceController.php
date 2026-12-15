<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceRequest;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('services.view');

        $filters = [
            'q' => trim((string) $request->input('q')),
            'kategori' => $request->input('kategori'),
            'status' => $request->input('status'),
        ];

        // Eager load kategori supaya tabel tidak N+1.
        $services = Service::query()
            ->with('serviceCategory:id,name,is_active')
            ->when($filters['q'] !== '', fn (Builder $q) => $q->where('name', 'like', '%'.$filters['q'].'%'))
            ->when($filters['kategori'], fn (Builder $q) => $q->where('service_category_id', $filters['kategori']))
            ->when($filters['status'] === 'aktif', fn (Builder $q) => $q->where('is_active', true))
            ->when($filters['status'] === 'nonaktif', fn (Builder $q) => $q->where('is_active', false))
            ->orderBy('service_category_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('services.index', [
            'services' => $services,
            'filters' => $filters,
            'categories' => ServiceCategory::orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'jumlahAktif' => Service::where('is_active', true)->count(),
            'jumlahNonaktif' => Service::where('is_active', false)->count(),
            'title' => 'Layanan',
            'subtitle' => 'Daftar layanan, harga, dan estimasi pengerjaan.',
        ]);
    }

    public function create(): View
    {
        $this->authorize('services.manage');

        return view('services.create', [
            'service' => new Service([
                'unit' => 'kg',
                'duration_hours' => 48,
                'min_qty' => 1,
                'is_active' => true,
            ]),
            'categories' => ServiceCategory::orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'title' => 'Layanan Baru',
            'subtitle' => 'Layanan aktif langsung muncul di halaman kasir.',
        ]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $service = Service::create($request->validated());

        return redirect()
            ->route('services.index')
            ->with('success', 'Layanan '.$service->name.' berhasil ditambahkan.');
    }

    public function edit(Service $service): View
    {
        $this->authorize('services.manage');

        return view('services.edit', [
            'service' => $service,
            'categories' => ServiceCategory::orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'jumlahOrderItem' => $service->orderItems()->count(),
            'title' => 'Ubah Layanan',
            'subtitle' => $service->name,
        ]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated());

        return redirect()
            ->route('services.index')
            ->with('success', 'Layanan '.$service->name.' berhasil diperbarui.');
    }

    /**
     * Hapus layanan. Ditolak kalau sudah pernah dipakai di order mana pun,
     * karena order_items memakai restrictOnDelete (riwayat nota harus utuh).
     */
    public function destroy(Service $service): RedirectResponse
    {
        $this->authorize('services.manage');

        if ($service->orderItems()->exists()) {
            return back()->with(
                'error',
                'Layanan '.$service->name.' tidak bisa dihapus karena sudah dipakai pada order yang ada. '
                .'Nonaktifkan saja layanan ini supaya tidak muncul lagi di kasir.',
            );
        }

        $nama = $service->name;
        $service->delete();

        return redirect()
            ->route('services.index')
            ->with('success', 'Layanan '.$nama.' berhasil dihapus.');
    }

    /** Aktif/nonaktifkan layanan tanpa mengubah data lain. */
    public function toggleAktif(Service $service): RedirectResponse
    {
        $this->authorize('services.manage');

        $service->update(['is_active' => ! $service->is_active]);

        return back()->with('success', sprintf(
            'Layanan %s sekarang %s.',
            $service->name,
            $service->is_active ? 'aktif' : 'nonaktif',
        ));
    }
}
