<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['outlet_id', 'key', 'value', 'group'];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /**
     * Baca satu setting. Nilai disimpan sebagai teks, jadi konversi
     * tipe dilakukan di sini supaya pemanggil tidak perlu cast sendiri.
     */
    public static function get(string $key, mixed $default = null, ?int $outletId = null): mixed
    {
        $outletId ??= Outlet::default()?->id;

        $setting = static::where('outlet_id', $outletId)->where('key', $key)->first();

        if (! $setting || $setting->value === null) {
            return $default;
        }

        return match (true) {
            $setting->value === 'true' => true,
            $setting->value === 'false' => false,
            is_numeric($setting->value) => $setting->value + 0,
            default => $setting->value,
        };
    }

    public static function put(string $key, mixed $value, string $group = 'general', ?int $outletId = null): void
    {
        $outletId ??= Outlet::default()?->id;

        static::updateOrCreate(
            ['outlet_id' => $outletId, 'key' => $key],
            ['value' => is_bool($value) ? ($value ? 'true' : 'false') : (string) $value, 'group' => $group],
        );
    }
}
