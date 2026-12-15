<?php

namespace App\Observers;

class RoleObserver extends ActivityLogObserver
{
    protected string $label = 'Role';

    protected array $fields = ['name', 'description'];
}
