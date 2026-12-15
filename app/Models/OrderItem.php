<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'service_id', 'service_name', 'unit',
        'price', 'qty', 'subtotal', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'qty' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    protected function formattedSubtotal(): Attribute
    {
        return Attribute::get(fn () => rupiah($this->subtotal));
    }

    /** "3.5 kg" — qty tanpa nol desimal yang tidak perlu. */
    protected function qtyLabel(): Attribute
    {
        return Attribute::get(fn () => format_qty($this->qty).' '.$this->unit);
    }
}
