<?php

namespace Database\Seeders;

use App\Models\Outlet;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class OutletSeeder extends Seeder
{
    public function run(): void
    {
        $outlet = Outlet::updateOrCreate(
            ['code' => 'WW-JKT01'],
            [
                'name' => 'Washy Washy Laundry',
                'address' => 'Jl. Melati Raya No. 45, Kel. Cipete Selatan, Jakarta Selatan 12410',
                'phone' => '021-7654321',
                'email' => 'halo@washywashy.id',
                'receipt_footer' => "Terima kasih telah mempercayakan cucian Anda.\nBarang yang tidak diambil lebih dari 30 hari di luar tanggung jawab kami.",
                'tax_percent' => 0,
                'is_active' => true,
            ],
        );

        $settings = [
            ['key' => 'invoice_prefix', 'value' => 'WW', 'group' => 'transaksi'],
            ['key' => 'invoice_format', 'value' => 'PREFIX-YYYYMMDD-0001', 'group' => 'transaksi'],
            ['key' => 'allow_partial_payment', 'value' => 'true', 'group' => 'transaksi'],
            ['key' => 'receipt_show_logo', 'value' => 'true', 'group' => 'nota'],
            ['key' => 'receipt_show_cashier', 'value' => 'true', 'group' => 'nota'],
            ['key' => 'loyalty_enabled', 'value' => 'true', 'group' => 'loyalitas'],
            ['key' => 'loyalty_amount_per_point', 'value' => '10000', 'group' => 'loyalitas'],
            ['key' => 'loyalty_points_per_earn', 'value' => '1', 'group' => 'loyalitas'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['outlet_id' => $outlet->id, 'key' => $setting['key']],
                ['value' => $setting['value'], 'group' => $setting['group']],
            );
        }
    }
}
