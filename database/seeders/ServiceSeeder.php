<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [
            [
                'name' => 'Cuci Kering',
                'icon' => 'sparkles',
                'services' => [
                    ['name' => 'Cuci Kering Reguler', 'unit' => 'kg', 'price' => 7000, 'express_price' => 12000, 'duration_hours' => 48, 'express_duration_hours' => 24, 'min_qty' => 3, 'is_express_available' => true, 'description' => 'Cuci bersih tanpa setrika, minimal 3 kg.'],
                    ['name' => 'Cuci Kering Kiloan Hemat', 'unit' => 'kg', 'price' => 6000, 'duration_hours' => 72, 'min_qty' => 5, 'description' => 'Paket hemat minimal 5 kg, selesai 3 hari.'],
                ],
            ],
            [
                'name' => 'Cuci Setrika',
                'icon' => 'fire',
                'services' => [
                    ['name' => 'Cuci Setrika Reguler', 'unit' => 'kg', 'price' => 9000, 'express_price' => 15000, 'duration_hours' => 48, 'express_duration_hours' => 24, 'min_qty' => 3, 'is_express_available' => true, 'description' => 'Paket lengkap cuci + setrika, minimal 3 kg.'],
                    ['name' => 'Cuci Setrika Express 12 Jam', 'unit' => 'kg', 'price' => 18000, 'duration_hours' => 12, 'min_qty' => 2, 'description' => 'Selesai dalam 12 jam, minimal 2 kg.'],
                ],
            ],
            [
                'name' => 'Setrika Saja',
                'icon' => 'bolt',
                'services' => [
                    ['name' => 'Setrika Saja Reguler', 'unit' => 'kg', 'price' => 5500, 'duration_hours' => 24, 'min_qty' => 2, 'description' => 'Untuk cucian yang sudah bersih, tinggal disetrika.'],
                ],
            ],
            [
                'name' => 'Dry Clean',
                'icon' => 'briefcase',
                'services' => [
                    ['name' => 'Dry Clean Jas', 'unit' => 'pcs', 'price' => 45000, 'express_price' => 70000, 'duration_hours' => 72, 'express_duration_hours' => 48, 'min_qty' => 1, 'is_express_available' => true, 'description' => 'Pembersihan kering untuk jas dan blazer.'],
                    ['name' => 'Dry Clean Gaun / Dress', 'unit' => 'pcs', 'price' => 55000, 'express_price' => 85000, 'duration_hours' => 72, 'express_duration_hours' => 48, 'min_qty' => 1, 'is_express_available' => true, 'description' => 'Untuk gaun, dress, dan pakaian pesta.'],
                    ['name' => 'Dry Clean Kemeja', 'unit' => 'pcs', 'price' => 25000, 'duration_hours' => 48, 'min_qty' => 1, 'description' => 'Kemeja formal dengan penanganan khusus.'],
                ],
            ],
            [
                'name' => 'Lainnya',
                'icon' => 'squares-plus',
                'services' => [
                    ['name' => 'Cuci Bed Cover', 'unit' => 'pcs', 'price' => 40000, 'express_price' => 60000, 'duration_hours' => 72, 'express_duration_hours' => 48, 'min_qty' => 1, 'is_express_available' => true, 'description' => 'Bed cover ukuran hingga king size.'],
                    ['name' => 'Cuci Selimut', 'unit' => 'pcs', 'price' => 30000, 'duration_hours' => 48, 'min_qty' => 1, 'description' => 'Selimut tebal maupun tipis.'],
                    ['name' => 'Cuci Sepatu', 'unit' => 'pcs', 'price' => 35000, 'express_price' => 50000, 'duration_hours' => 72, 'express_duration_hours' => 48, 'min_qty' => 1, 'is_express_available' => true, 'description' => 'Deep clean sepatu sneakers maupun kulit.'],
                    ['name' => 'Cuci Boneka', 'unit' => 'pcs', 'price' => 20000, 'duration_hours' => 48, 'min_qty' => 1, 'description' => 'Boneka berbagai ukuran, dicuci lembut.'],
                ],
            ],
        ];

        $sortKategori = 0;

        foreach ($kategori as $data) {
            $sortKategori += 10;

            $category = ServiceCategory::updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'name' => $data['name'],
                    'icon' => $data['icon'],
                    'sort_order' => $sortKategori,
                    'is_active' => true,
                ],
            );

            foreach ($data['services'] as $service) {
                Service::updateOrCreate(
                    ['service_category_id' => $category->id, 'name' => $service['name']],
                    [
                        'unit' => $service['unit'],
                        'price' => $service['price'],
                        'express_price' => $service['express_price'] ?? null,
                        'duration_hours' => $service['duration_hours'],
                        'express_duration_hours' => $service['express_duration_hours'] ?? null,
                        'is_express_available' => $service['is_express_available'] ?? false,
                        'min_qty' => $service['min_qty'] ?? 1,
                        'description' => $service['description'] ?? null,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
