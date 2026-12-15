<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoyaltySettingRequest;
use App\Http\Requests\OutletSettingRequest;
use App\Http\Requests\ReceiptSettingRequest;
use App\Http\Requests\TransactionSettingRequest;
use App\Models\Outlet;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function outlet(): View
    {
        $this->authorize('settings.manage');

        $outlet = Outlet::default();

        return view('settings.outlet', [
            'outlet' => $outlet,
            'pengaturan' => [
                // Grup nota
                'receipt_show_logo' => (bool) Setting::get('receipt_show_logo', true),
                'receipt_show_cashier' => (bool) Setting::get('receipt_show_cashier', true),
                // Grup transaksi
                'invoice_prefix' => (string) Setting::get('invoice_prefix', 'WW'),
                'invoice_format' => (string) Setting::get('invoice_format', 'PREFIX-YYYYMMDD-0001'),
                'allow_partial_payment' => (bool) Setting::get('allow_partial_payment', true),
                // Grup loyalitas
                'loyalty_enabled' => (bool) Setting::get('loyalty_enabled', false),
                'loyalty_amount_per_point' => (int) Setting::get('loyalty_amount_per_point', 10000),
                'loyalty_points_per_earn' => (int) Setting::get('loyalty_points_per_earn', 1),
            ],
            'title' => 'Pengaturan Outlet',
            'subtitle' => 'Profil outlet, tampilan nota, aturan transaksi, dan loyalitas.',
        ]);
    }

    /** Tab Profil Outlet: kolom-kolom di tabel outlets + upload logo. */
    public function perbaruiOutlet(OutletSettingRequest $request): RedirectResponse
    {
        $outlet = $this->outletWajib();

        $data = $request->safe()->only(['name', 'code', 'address', 'phone', 'email', 'tax_percent']);

        if ($request->hasFile('logo')) {
            if ($outlet->logo_path) {
                Storage::disk('public')->delete($outlet->logo_path);
            }

            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        $outlet->update($data);

        return back()->with('success', 'Profil outlet berhasil disimpan.');
    }

    /** Tab Nota: footer nota di kolom outlet, sisanya di tabel settings. */
    public function perbaruiNota(ReceiptSettingRequest $request): RedirectResponse
    {
        $outlet = $this->outletWajib();

        $outlet->update(['receipt_footer' => $request->validated('receipt_footer')]);

        Setting::put('receipt_show_logo', $request->boolean('receipt_show_logo'), 'nota', $outlet->id);
        Setting::put('receipt_show_cashier', $request->boolean('receipt_show_cashier'), 'nota', $outlet->id);

        return back()->with('success', 'Pengaturan nota berhasil disimpan.');
    }

    /** Tab Transaksi: format invoice & pembayaran sebagian. */
    public function perbaruiTransaksi(TransactionSettingRequest $request): RedirectResponse
    {
        $outlet = $this->outletWajib();

        Setting::put('invoice_prefix', $request->validated('invoice_prefix'), 'transaksi', $outlet->id);
        Setting::put('invoice_format', $request->validated('invoice_format'), 'transaksi', $outlet->id);
        Setting::put('allow_partial_payment', $request->boolean('allow_partial_payment'), 'transaksi', $outlet->id);

        // Pajak tinggal di kolom outlet, tapi diatur dari tab ini.
        $outlet->update(['tax_percent' => $request->validated('tax_percent')]);

        return back()->with('success', 'Pengaturan transaksi berhasil disimpan.');
    }

    /** Tab Loyalitas: aktif/tidak, rupiah per poin, poin per transaksi. */
    public function perbaruiLoyalitas(LoyaltySettingRequest $request): RedirectResponse
    {
        $outlet = $this->outletWajib();

        Setting::put('loyalty_enabled', $request->boolean('loyalty_enabled'), 'loyalitas', $outlet->id);
        Setting::put('loyalty_amount_per_point', (int) $request->validated('loyalty_amount_per_point'), 'loyalitas', $outlet->id);
        Setting::put('loyalty_points_per_earn', (int) $request->validated('loyalty_points_per_earn'), 'loyalitas', $outlet->id);

        return back()->with('success', 'Pengaturan loyalitas berhasil disimpan.');
    }

    /** Hapus logo outlet dari disk dan kosongkan kolomnya. */
    public function hapusLogo(): RedirectResponse
    {
        $this->authorize('settings.manage');

        $outlet = $this->outletWajib();

        if ($outlet->logo_path) {
            Storage::disk('public')->delete($outlet->logo_path);
            $outlet->update(['logo_path' => null]);
        }

        return back()->with('success', 'Logo outlet berhasil dihapus.');
    }

    /** Outlet yang dipakai aplikasi; dibuat kalau belum ada sama sekali. */
    private function outletWajib(): Outlet
    {
        return Outlet::default() ?? Outlet::create([
            'name' => 'Washy Washy',
            'code' => 'WW-01',
            'is_active' => true,
        ]);
    }
}
