<?php

namespace App\Observers;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Observer generik untuk master data: mencatat created/updated/deleted
 * ke activity_logs tanpa perlu menulis manual di setiap controller.
 *
 * Model yang memakainya mendefinisikan:
 *   - protected static string $logLabel  → nama entitas untuk deskripsi
 *   - protected static array $logFields  → kolom yang dicatat perubahannya
 */
abstract class ActivityLogObserver
{
    /** Nama entitas dalam bahasa Indonesia, mis. "Layanan". */
    protected string $label = 'Data';

    /** Kolom yang perubahannya dicatat di properties. */
    protected array $fields = [];

    public function created(Model $model): void
    {
        $this->catat($model, 'created', $this->label.' baru dibuat.');
    }

    public function updated(Model $model): void
    {
        // Hanya catat kalau ada kolom yang benar-benar berubah.
        $perubahan = $this->perubahan($model);

        if ($perubahan === []) {
            return;
        }

        $this->catat($model, 'updated', $this->label.' diperbarui.', [
            'sebelum' => $perubahan['sebelum'],
            'sesudah' => $perubahan['sesudah'],
        ]);
    }

    public function deleted(Model $model): void
    {
        $this->catat($model, 'deleted', $this->label.' dihapus.');
    }

    /**
     * Bandingkan nilai lama dan baru untuk kolom yang dipantau.
     *
     * @return array{sebelum:array<string,mixed>, sesudah:array<string,mixed>}
     */
    protected function perubahan(Model $model): array
    {
        $sebelum = [];
        $sesudah = [];

        foreach ($this->fields as $kolom) {
            if (! $model->isDirty($kolom)) {
                continue;
            }

            $sebelum[$kolom] = $model->getOriginal($kolom);
            $sesudah[$kolom] = $model->getAttribute($kolom);
        }

        return ['sebelum' => $sebelum, 'sesudah' => $sesudah];
    }

    protected function catat(Model $model, string $aksi, string $deskripsi, array $properti = []): void
    {
        $user = auth()->user();

        ActivityLog::create([
            'user_id' => $user?->id,
            'action' => $aksi,
            'model_type' => $model::class,
            'model_id' => $model->getKey(),
            'description' => $deskripsi,
            'properties' => $properti === [] ? null : $properti + [
                'nama' => $model->getAttribute('name') ?? $model->getAttribute('invoice_no') ?? null,
            ],
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
