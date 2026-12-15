<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Models\Expense;
use App\Models\Outlet;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * CRUD pengeluaran operasional. Pencatatan ke activity_logs ditangani
 * ExpenseObserver, jadi tidak ada ActivityLog::create() di sini.
 */
class ExpenseController extends Controller
{
    public function index(Request $request, ReportService $laporan): View
    {
        $this->authorize('expenses.manage');

        [$from, $to] = $this->rentang($request, $laporan);

        $pengeluaran = Expense::query()
            ->with(['user:id,name'])
            ->when($from, fn ($q) => $q->whereDate('expense_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('expense_date', '<=', $to))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $rekapKategori = $laporan->pengeluaranPerKategori($from, $to);

        return view('expenses.index', [
            'pengeluaran' => $pengeluaran,
            'rekapKategori' => $rekapKategori,
            'total' => (float) $rekapKategori->sum('total'),
            'kategori' => Expense::CATEGORIES,
            'from' => $from,
            'to' => $to,
            'title' => 'Pengeluaran',
            'subtitle' => 'Catat dan pantau biaya operasional laundry.',
        ]);
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        Expense::create([
            ...$request->validated(),
            'outlet_id' => $request->user()?->outlet_id ?? Outlet::default()?->id,
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $expense->update($request->validated());

        return back()->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $this->authorize('expenses.manage');

        $expense->delete();

        return back()->with('success', 'Pengeluaran berhasil dihapus.');
    }

    /**
     * Rentang tanggal filter. Preset dipakai kalau from/to tidak diisi;
     * tanpa preset sama sekali, default-nya bulan berjalan.
     *
     * @return array{0:?string, 1:?string}
     */
    private function rentang(Request $request, ReportService $laporan): array
    {
        $from = $this->tanggal($request->query('from'));
        $to = $this->tanggal($request->query('to'));

        if ($from !== null || $to !== null) {
            return [$from, $to];
        }

        $preset = (string) $request->query('preset');

        if ($preset !== '') {
            $rentang = $laporan->rentangPreset($preset);

            return [$rentang['from'], $rentang['to']];
        }

        return [today()->startOfMonth()->toDateString(), today()->toDateString()];
    }

    /** Normalisasi input tanggal; nilai tidak valid dianggap kosong. */
    private function tanggal(mixed $nilai): ?string
    {
        if (! is_string($nilai) || trim($nilai) === '') {
            return null;
        }

        try {
            return Carbon::parse($nilai)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
