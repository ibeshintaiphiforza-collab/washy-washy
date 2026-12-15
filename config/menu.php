<?php

/**
 * Struktur menu sidebar. Setiap item punya `can` (slug permission) supaya
 * menu yang tidak boleh diakses tidak pernah dirender — bukan hanya diblokir
 * di route.
 */
return [
    [
        'group' => null,
        'items' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => 'home',
                'can' => 'dashboard.view',
            ],
        ],
    ],
    [
        'group' => 'Transaksi',
        'items' => [
            [
                'label' => 'Kasir / POS',
                'route' => 'pos.index',
                'icon' => 'shopping-cart',
                'can' => 'pos.access',
            ],
            [
                'label' => 'Order',
                'route' => 'orders.index',
                'icon' => 'clipboard-document-list',
                'can' => 'orders.view',
            ],
            [
                'label' => 'Pelanggan',
                'route' => 'customers.index',
                'icon' => 'user-group',
                'can' => 'customers.view',
            ],
        ],
    ],
    [
        'group' => 'Produksi',
        'items' => [
            [
                'label' => 'Papan Produksi',
                'route' => 'production.index',
                'icon' => 'squares-2x2',
                'can' => 'production.view',
            ],
        ],
    ],
    [
        'group' => 'Layanan',
        'items' => [
            [
                'label' => 'Layanan',
                'route' => 'services.index',
                'icon' => 'tag',
                'can' => 'services.view',
            ],
            [
                'label' => 'Kategori',
                'route' => 'service-categories.index',
                'icon' => 'rectangle-stack',
                'can' => 'services.view',
            ],
        ],
    ],
    [
        'group' => 'Laporan',
        'items' => [
            [
                'label' => 'Penjualan',
                'route' => 'reports.sales',
                'icon' => 'presentation-chart-line',
                'can' => 'reports.view',
            ],
            [
                'label' => 'Layanan Terlaris',
                'route' => 'reports.services',
                'icon' => 'trophy',
                'can' => 'reports.view',
            ],
            [
                'label' => 'Pendapatan Kasir',
                'route' => 'reports.cashiers',
                'icon' => 'users',
                'can' => 'reports.view',
            ],
            [
                'label' => 'Pengeluaran',
                'route' => 'expenses.index',
                'icon' => 'banknotes',
                'can' => 'expenses.manage',
            ],
            [
                'label' => 'Laba Rugi',
                'route' => 'reports.profit',
                'icon' => 'scale',
                'can' => 'reports.view',
            ],
            [
                'label' => 'Status Order',
                'route' => 'reports.status',
                'icon' => 'chart-pie',
                'can' => 'reports.view',
            ],
        ],
    ],
    [
        'group' => 'Pengaturan',
        'items' => [
            [
                'label' => 'Pengguna',
                'route' => 'users.index',
                'icon' => 'user',
                'can' => 'users.manage',
            ],
            [
                'label' => 'Role & Permission',
                'route' => 'roles.index',
                'icon' => 'shield-check',
                'can' => 'roles.manage',
            ],
            [
                'label' => 'Outlet',
                'route' => 'settings.outlet',
                'icon' => 'building-storefront',
                'can' => 'settings.manage',
            ],
            [
                'label' => 'Log Aktivitas',
                'route' => 'activity-logs.index',
                'icon' => 'list-bullet',
                'can' => 'activity_logs.view',
            ],
        ],
    ],
];
