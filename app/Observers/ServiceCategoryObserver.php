<?php

namespace App\Observers;

class ServiceCategoryObserver extends ActivityLogObserver
{
    protected string $label = 'Kategori layanan';

    protected array $fields = ['name', 'sort_order', 'is_active'];
}
