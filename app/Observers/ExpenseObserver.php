<?php

namespace App\Observers;

class ExpenseObserver extends ActivityLogObserver
{
    protected string $label = 'Pengeluaran';

    protected array $fields = ['category', 'description', 'amount', 'expense_date'];
}
