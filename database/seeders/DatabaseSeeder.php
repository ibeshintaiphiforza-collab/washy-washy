<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan seeding penting: role & outlet dulu, baru user, lalu
     * master data, dan terakhir riwayat order.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            OutletSeeder::class,
            UserSeeder::class,
            ServiceSeeder::class,
            CustomerSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
