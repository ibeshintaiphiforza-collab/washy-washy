<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outlet extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'code', 'address', 'phone', 'email',
        'logo_path', 'receipt_footer', 'tax_percent', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tax_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    /** Ambil nilai setting untuk outlet ini (fallback ke default). */
    public function setting(string $key, mixed $default = null): mixed
    {
        $setting = $this->settings->firstWhere('key', $key);

        return $setting?->value ?? $default;
    }

    /** Outlet aktif pertama — dipakai kalau aplikasi baru punya satu outlet. */
    public static function default(): ?self
    {
        return static::where('is_active', true)->orderBy('id')->first()
            ?? static::orderBy('id')->first();
    }
}
