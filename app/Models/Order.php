<?php

namespace App\Models;

use App\Support\OrderStatus;
use App\Support\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'outlet_id', 'customer_id', 'created_by', 'invoice_no', 'order_date',
        'estimated_done_at', 'express_flag', 'status', 'payment_status',
        'subtotal', 'discount_amount', 'discount_percent', 'tax_amount',
        'total', 'paid_amount', 'change_amount', 'notes', 'internal_notes',
        'picked_up_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'datetime',
            'estimated_done_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'completed_at' => 'datetime',
            'express_flag' => 'boolean',
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
        ];
    }

    // ---------------------------------------------------------------- relasi

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** Kasir yang membuat order. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('created_at');
    }

    // ---------------------------------------------------------------- scope

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            OrderStatus::Diambil->value,
            OrderStatus::Dibatalkan->value,
        ]);
    }

    public function scopeByStatus(Builder $query, OrderStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof OrderStatus ? $status->value : $status);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('order_date', today());
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('payment_status', PaymentStatus::Lunas->value);
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereIn('payment_status', [
            PaymentStatus::BelumBayar->value,
            PaymentStatus::Sebagian->value,
        ]);
    }

    /** Belum diambil padahal estimasi selesai sudah lewat. */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            OrderStatus::Diambil->value,
            OrderStatus::Dibatalkan->value,
        ])->where('estimated_done_at', '<', now());
    }

    public function scopeExpress(Builder $query): Builder
    {
        return $query->where('express_flag', true);
    }

    public function scopeBetweenDates(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->whereDate('order_date', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('order_date', '<=', $to));
    }

    // ------------------------------------------------------------- accessor

    protected function formattedTotal(): Attribute
    {
        return Attribute::get(fn () => rupiah($this->total));
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => $this->status->label());
    }

    protected function statusColor(): Attribute
    {
        return Attribute::get(fn () => $this->status->color());
    }

    protected function paymentStatusLabel(): Attribute
    {
        return Attribute::get(fn () => $this->payment_status->label());
    }

    protected function paymentStatusColor(): Attribute
    {
        return Attribute::get(fn () => $this->payment_status->color());
    }

    /** Lewat estimasi selesai dan belum diambil. */
    protected function isOverdue(): Attribute
    {
        return Attribute::get(fn () => ! $this->status->isFinal()
            && $this->estimated_done_at !== null
            && $this->estimated_done_at->isPast());
    }

    /** Sisa tagihan yang belum dibayar. */
    protected function remainingAmount(): Attribute
    {
        return Attribute::get(fn () => max(0, (float) $this->total - (float) $this->paid_amount));
    }

    /** Total qty dari seluruh item (untuk ringkasan papan produksi). */
    protected function totalQty(): Attribute
    {
        return Attribute::get(fn () => (float) $this->items->sum('qty'));
    }

    /** Boleh diedit hanya selama belum diambil/dibatalkan. */
    public function bisaDiedit(): bool
    {
        return ! $this->status->isFinal();
    }
}
