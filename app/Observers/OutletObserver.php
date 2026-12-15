<?php

namespace App\Observers;

class OutletObserver extends ActivityLogObserver
{
    protected string $label = 'Outlet';

    protected array $fields = ['name', 'address', 'phone', 'email', 'tax_percent', 'receipt_footer'];
}
