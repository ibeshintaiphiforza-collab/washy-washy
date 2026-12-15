<?php

namespace App\Observers;

class ServiceObserver extends ActivityLogObserver
{
    protected string $label = 'Layanan';

    protected array $fields = ['name', 'price', 'express_price', 'is_active', 'min_qty', 'duration_hours'];
}
