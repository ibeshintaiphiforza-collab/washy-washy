<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'outlet_id', 'code', 'name', 'phone', 'email', 'address',
        'notes', 'loyalty_points', 'total_orders', 'total_spent',
    ];

    protected function casts(): array
    {
        return [
            'loyalty_points' => 'integer',
            'total_orders' => 'integer',
            'total_spent' => 'decimal:2',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Generate kode pelanggan berikutnya ("CUS-0001").
     * Dipanggil di dalam transaksi pembuatan pelanggan.
     */
    public static function generateCode(): string
    {
        $last = static::withTrashed()->orderByDesc('id')->lockForUpdate()->first();
        $next = $last ? ((int) preg_replace('/\D/', '', $last->code)) + 1 : 1;

        return 'CUS-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /** Hitung ulang denormalisasi total_orders & total_spent dari order nyata. */
    public function recalculateTotals(): void
    {
        $agg = $this->orders()
            ->whereNotIn('status', ['dibatalkan'])
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total), 0) as belanja')
            ->first();

        $this->forceFill([
            'total_orders' => (int) ($agg->jumlah ?? 0),
            'total_spent' => (float) ($agg->belanja ?? 0),
        ])->save();
    }
}
