<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'action', 'model_type', 'model_id',
        'description', 'properties', 'ip_address', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        // User tidak memakai SoftDeletes, jadi cukup belongsTo biasa.
        // Log tetap aman karena kolom user_id memakai nullOnDelete.
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo('subject', 'model_type', 'model_id');
    }

    /** Label aksi dalam bahasa Indonesia untuk tabel log. */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'created' => 'Dibuat',
            'updated' => 'Diubah',
            'deleted' => 'Dihapus',
            'login' => 'Login',
            'logout' => 'Logout',
            'status_changed' => 'Ubah Status',
            'payment' => 'Pembayaran',
            default => ucfirst($this->action),
        };
    }

    public function actionColor(): string
    {
        return match ($this->action) {
            'created' => 'emerald',
            'updated' => 'sky',
            'deleted' => 'rose',
            'login' => 'teal',
            'logout' => 'slate',
            'status_changed' => 'amber',
            'payment' => 'emerald',
            default => 'slate',
        };
    }
}
