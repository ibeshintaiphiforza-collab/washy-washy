<?php

namespace App\Observers;

class UserObserver extends ActivityLogObserver
{
    protected string $label = 'Pengguna';

    protected array $fields = ['name', 'username', 'role_id', 'outlet_id', 'is_active'];
}
