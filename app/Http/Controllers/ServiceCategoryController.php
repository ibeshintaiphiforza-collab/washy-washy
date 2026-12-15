<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceCategoryRequest;
use App\Models\ServiceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServiceCategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('services.view');

        // withCount menghindari N+1 saat menampilkan jumlah layanan per kategori.
        $categories = ServiceCategory::query()
            ->withCount('services')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('service-categories.index', [
            'categories' => $categories,
            'totalLayanan' => $categories->sum('services_count'),
            'title' => 'Kategori Layanan',
            'subtitle' => 'Kelompokkan layanan dan atur urutannya.',
        ]);
    }

    public function store(ServiceCategoryRequest $request): RedirectResponse
    {
        $category = ServiceCategory::create([
            'name' => $request->validated('name'),
            'slug' => $this->slugUnik($request->validated('name')),
            'icon' => $request->validated('icon'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ServiceCategory::max('sort_order') + 1,
        ]);

        return back()->with('success', 'Kategori '.$category->name.' berhasil ditambahkan.');
    }

    public function update(ServiceCategoryRequest $request, ServiceCategory $serviceCategory): RedirectResponse
    {
        $nama = $request->validated('name');

        $serviceCategory->update([
            'name' => $nama,
            'slug' => $this->slugUnik($nama, $serviceCategory->id),
            'icon' => $request->validated('icon'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Kategori '.$serviceCategory->name.' berhasil diperbarui.');
    }

    /**
     * Menghapus kategori ikut menghapus layanan di dalamnya (cascade di
     * database). Konfirmasi dilakukan di UI dan menyebut jumlah layanannya.
     */
    public function destroy(ServiceCategory $serviceCategory): RedirectResponse
    {
        $this->authorize('services.manage');

        $nama = $serviceCategory->name;
        $jumlah = $serviceCategory->services()->count();

        $serviceCategory->delete();

        return back()->with('success', sprintf(
            'Kategori %s berhasil dihapus%s.',
            $nama,
            $jumlah > 0 ? ' beserta '.$jumlah.' layanan di dalamnya' : '',
        ));
    }

    /**
     * Geser urutan kategori ke atas atau ke bawah dengan menukar sort_order
     * bersama kategori tetangganya.
     */
    public function geserUrutan(Request $request, ServiceCategory $serviceCategory): RedirectResponse
    {
        $this->authorize('services.manage');

        $arah = $request->input('arah') === 'naik' ? 'naik' : 'turun';

        $dipindah = DB::transaction(function () use ($serviceCategory, $arah) {
            // Kategori lain diurutkan seperti tampilan di layar (sort_order,
            // lalu nama). Kategori yang dipindah dicari di daftar itu supaya
            // tetap benar walau ada sort_order yang kembar.
            $daftar = ServiceCategory::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->orderBy('id')
                ->get();

            $posisi = $daftar->search(fn ($item) => $item->id === $serviceCategory->id);
            $posisiTetangga = $arah === 'naik' ? $posisi - 1 : $posisi + 1;

            if ($posisi === false || $posisiTetangga < 0 || $posisiTetangga >= $daftar->count()) {
                return false;
            }

            $tetangga = $daftar[$posisiTetangga];

            // Tukar nilainya; kalau kebetulan sama, pakai posisi daftar
            // sebagai urutan baru supaya benar-benar berpindah.
            $urutanAsal = $serviceCategory->sort_order;
            $urutanTetangga = $tetangga->sort_order;

            if ($urutanAsal === $urutanTetangga) {
                $urutanAsal = $posisi + 1;
                $urutanTetangga = $posisiTetangga + 1;
            }

            $serviceCategory->update(['sort_order' => $urutanTetangga]);
            $tetangga->update(['sort_order' => $urutanAsal]);

            return true;
        });

        if (! $dipindah) {
            return back()->with('info', 'Kategori ini sudah berada di urutan paling '
                .($arah === 'naik' ? 'atas' : 'bawah').'.');
        }

        return back()->with('success', 'Urutan kategori diperbarui.');
    }

    /** Slug dari nama, dijamin unik dengan penambahan angka bila perlu. */
    private function slugUnik(string $nama, ?int $abaikanId = null): string
    {
        $dasar = Str::slug($nama) ?: 'kategori';
        $slug = $dasar;
        $nomor = 2;

        while (
            ServiceCategory::where('slug', $slug)
                ->when($abaikanId, fn ($q) => $q->where('id', '!=', $abaikanId))
                ->exists()
        ) {
            $slug = $dasar.'-'.$nomor;
            $nomor++;
        }

        return $slug;
    }
}
