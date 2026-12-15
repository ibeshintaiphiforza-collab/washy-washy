<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory;

    /** Kategori pengeluaran yang tersedia di form. */
    public const CATEGORIES = ['Listrik', 'Air', 'Gaji', 'Deterjen', 'Sewa', 'Perawatan', 'Lainnya'];

    protected $fillable = [
        'outlet_id', 'user_id', 'category', 'description',
        'amount', 'expense_date', 'receipt_path',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function formattedAmount(): Attribute
    {
        return Attribute::get(fn () => rupiah($this->amount));
    }
}
