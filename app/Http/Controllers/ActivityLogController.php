<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Log aktivitas — hanya bisa dibaca, tidak ada create/update/delete.
 */
class ActivityLogController extends Controller
{
    /** Aksi yang bisa dipilih di filter. */
    private const AKSI = [
        'created', 'updated', 'deleted', 'login', 'logout', 'status_changed', 'payment',
    ];

    public function index(Request $request): View
    {
        $this->authorize('activity_logs.view');

        $filters = [
            'q' => trim((string) $request->input('q')),
            'user' => $request->input('user'),
            'aksi' => $request->input('aksi'),
            'dari' => $request->input('dari'),
            'sampai' => $request->input('sampai'),
        ];

        // Eager load user beserta role-nya supaya kolom user tidak N+1.
        $logs = ActivityLog::query()
            ->with(['user:id,name,username,role_id', 'user.role:id,name'])
            ->when($filters['q'] !== '', fn (Builder $q) => $q->where('description', 'like', '%'.$filters['q'].'%'))
            ->when($filters['user'], fn (Builder $q) => $q->where('user_id', $filters['user']))
            ->when($filters['aksi'], fn (Builder $q) => $q->where('action', $filters['aksi']))
            ->when($filters['dari'], fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['dari']))
            ->when($filters['sampai'], fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['sampai']))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('activity-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'pengguna' => User::orderBy('name')->get(['id', 'name', 'username']),
            'daftarAksi' => collect(self::AKSI)->mapWithKeys(fn ($aksi) => [
                $aksi => ActivityLog::make(['action' => $aksi])->actionLabel(),
            ])->all(),
            'title' => 'Log Aktivitas',
            'subtitle' => 'Rekam jejak perubahan data dan aktivitas pengguna.',
        ]);
    }
}
