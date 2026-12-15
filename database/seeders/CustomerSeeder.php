<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Outlet;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $outlet = Outlet::first();

        $pelanggan = [
            ['name' => 'Ibu Ani Suryani', 'phone' => '081311223344', 'address' => 'Jl. Kenanga No. 12, Cipete Selatan', 'notes' => 'Langganan mingguan, suka parfum lavender.'],
            ['name' => 'Bapak Hendra Wijaya', 'phone' => '081355667788', 'address' => 'Jl. Anggrek Blok C No. 8', 'notes' => null],
            ['name' => 'Ibu Ratna Dewi', 'phone' => '082199887766', 'address' => 'Perum Griya Asri Blok B2/15', 'notes' => 'Pisahkan pakaian putih.'],
            ['name' => 'Bapak Slamet Riyadi', 'phone' => '085712345678', 'address' => 'Jl. Mawar Raya No. 30', 'notes' => null],
            ['name' => 'Ibu Fitri Handayani', 'phone' => '081877665544', 'address' => 'Apartemen Sudirman Park Tower A/1204', 'notes' => 'Ambil sendiri, jangan diantar.'],
            ['name' => 'Bapak Agus Salim', 'phone' => '089677554433', 'address' => 'Jl. Dahlia No. 7, RT 04/RW 02', 'notes' => null],
            ['name' => 'Ibu Nurul Aini', 'phone' => '081255443322', 'address' => 'Jl. Cempaka Putih No. 21', 'notes' => 'Sering minta express.'],
            ['name' => 'Bapak Joko Santoso', 'phone' => '082133445566', 'address' => 'Ruko Sentra Niaga Blok D No. 5', 'notes' => null],
            ['name' => 'Ibu Maya Kusuma', 'phone' => '087811223399', 'address' => 'Jl. Flamboyan No. 44', 'notes' => 'Boneka anak dicuci terpisah.'],
            ['name' => 'Bapak Rudi Hartono', 'phone' => '081399887711', 'address' => 'Jl. Teratai Indah No. 3', 'notes' => null],
            ['name' => 'Ibu Sinta Permata', 'phone' => '085611223344', 'address' => 'Jl. Kamboja No. 18', 'notes' => 'Bed cover ukuran king.'],
            ['name' => 'Bapak Wahyu Nugroho', 'phone' => '081744556677', 'address' => 'Jl. Pahlawan No. 62', 'notes' => null],
            ['name' => 'Ibu Lestari Ningsih', 'phone' => '089512334455', 'address' => 'Jl. Seroja No. 9', 'notes' => 'Sudah langganan sejak 2023.'],
            ['name' => 'Bapak Bambang Sutrisno', 'phone' => '081266778899', 'address' => 'Jl. Garuda No. 101', 'notes' => null],
            ['name' => 'Ibu Dewi Anggraini', 'phone' => '082288997755', 'address' => 'Jl. Rajawali Blok E No. 22', 'notes' => 'Suka setrika wangi.'],
        ];

        foreach ($pelanggan as $data) {
            $customer = Customer::withTrashed()->firstOrNew(['phone' => $data['phone']]);

            // Lewati kalau pelanggan dengan nomor ini sudah ada.
            if ($customer->exists) {
                continue;
            }

            $customer->fill([
                'outlet_id' => $outlet->id,
                'code' => Customer::generateCode(),
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => null,
                'address' => $data['address'],
                'notes' => $data['notes'],
                'loyalty_points' => 0,
            ])->save();
        }
    }
}
