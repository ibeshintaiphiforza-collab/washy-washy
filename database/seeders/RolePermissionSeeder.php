<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Daftar permission sesuai Bagian 6 dokumen spesifikasi.
     * Kunci = slug, nilai = [nama tampilan, grup].
     */
    public const PERMISSIONS = [
        'dashboard.view' => ['Lihat Dashboard', 'Dashboard'],
        'pos.access' => ['Akses Kasir / POS', 'Transaksi'],
        'orders.view' => ['Lihat Order', 'Transaksi'],
        'orders.create' => ['Buat Order', 'Transaksi'],
        'orders.update' => ['Ubah Order', 'Transaksi'],
        'orders.delete' => ['Hapus Order', 'Transaksi'],
        'orders.change_status' => ['Ubah Status Cucian', 'Transaksi'],
        'orders.print' => ['Cetak Nota', 'Transaksi'],
        'payments.process' => ['Proses Pembayaran', 'Transaksi'],
        'production.view' => ['Lihat Papan Produksi', 'Produksi'],
        'customers.view' => ['Lihat Pelanggan', 'Pelanggan'],
        'customers.manage' => ['Kelola Pelanggan', 'Pelanggan'],
        'services.view' => ['Lihat Layanan', 'Layanan'],
        'services.manage' => ['Kelola Layanan & Harga', 'Layanan'],
        'reports.view' => ['Lihat Laporan', 'Laporan'],
        'reports.export' => ['Export Laporan', 'Laporan'],
        'expenses.manage' => ['Kelola Pengeluaran', 'Laporan'],
        'users.manage' => ['Kelola User', 'Pengaturan'],
        'roles.manage' => ['Kelola Role & Permission', 'Pengaturan'],
        'outlets.manage' => ['Kelola Outlet', 'Pengaturan'],
        'settings.manage' => ['Pengaturan Sistem', 'Pengaturan'],
        'activity_logs.view' => ['Lihat Log Aktivitas', 'Pengaturan'],
    ];

    /** Permission untuk role kasir — tanpa laporan keuangan & master data. */
    public const KASIR = [
        'dashboard.view', 'pos.access', 'orders.view', 'orders.create', 'orders.update',
        'orders.change_status', 'orders.print', 'payments.process', 'production.view',
        'customers.view', 'customers.manage', 'services.view',
    ];

    /** Permission untuk operator produksi — hanya papan produksi. */
    public const OPERATOR = [
        'dashboard.view', 'production.view', 'orders.view', 'orders.change_status', 'services.view',
    ];

    public function run(): void
    {
        // Permission
        foreach (self::PERMISSIONS as $slug => [$name, $group]) {
            Permission::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'group' => $group],
            );
        }

        // Role bawaan
        $admin = Role::updateOrCreate(
            ['slug' => Role::ADMIN],
            ['name' => 'Admin', 'description' => 'Akses penuh ke seluruh modul.', 'is_system' => true],
        );

        $kasir = Role::updateOrCreate(
            ['slug' => Role::KASIR],
            ['name' => 'Kasir', 'description' => 'Melayani transaksi, pembayaran, dan cetak nota.', 'is_system' => true],
        );

        $operator = Role::updateOrCreate(
            ['slug' => Role::OPERATOR],
            ['name' => 'Operator Produksi', 'description' => 'Menjalankan dan memindahkan status cucian.', 'is_system' => true],
        );

        // Admin memegang semua permission (Gate::before juga sudah meloloskannya).
        $admin->permissions()->sync(Permission::pluck('id'));
        $kasir->permissions()->sync(Permission::whereIn('slug', self::KASIR)->pluck('id'));
        $operator->permissions()->sync(Permission::whereIn('slug', self::OPERATOR)->pluck('id'));
    }
}
