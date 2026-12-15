<?php

namespace App\Observers;

class CustomerObserver extends ActivityLogObserver
{
    protected string $label = 'Pelanggan';

    protected array $fields = ['name', 'phone', 'address', 'loyalty_points'];
}
