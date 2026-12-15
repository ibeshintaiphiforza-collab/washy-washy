<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Outlet;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('users.manage');

        $filters = [
            'q' => trim((string) $request->input('q')),
            'role' => $request->input('role'),
            'status' => $request->input('status'),
        ];

        // Eager load role & outlet: keduanya dipakai di setiap baris tabel.
        $users = User::query()
            ->with(['role:id,name,slug', 'outlet:id,name'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters) {
                $kata = '%'.$filters['q'].'%';

                $query->where(function (Builder $sub) use ($kata) {
                    $sub->where('name', 'like', $kata)
                        ->orWhere('username', 'like', $kata)
                        ->orWhere('email', 'like', $kata);
                });
            })
            ->when($filters['role'], fn (Builder $q) => $q->where('role_id', $filters['role']))
            ->when($filters['status'] === 'aktif', fn (Builder $q) => $q->where('is_active', true))
            ->when($filters['status'] === 'nonaktif', fn (Builder $q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => Role::orderBy('name')->get(['id', 'name']),
            'jumlahAktif' => User::where('is_active', true)->count(),
            'jumlahNonaktif' => User::where('is_active', false)->count(),
            'title' => 'Pengguna',
            'subtitle' => 'Akun yang bisa masuk ke aplikasi beserta hak aksesnya.',
        ]);
    }

    public function create(): View
    {
        $this->authorize('users.manage');

        return view('users.create', [
            'user' => new User(['is_active' => true]),
            'roles' => Role::orderBy('name')->get(['id', 'name', 'slug']),
            'outlets' => Outlet::orderBy('name')->get(['id', 'name']),
            'title' => 'Pengguna Baru',
            'subtitle' => 'Tentukan role untuk mengatur hak aksesnya.',
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create($request->dataUser());

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna '.$user->name.' berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $this->authorize('users.manage');

        return view('users.edit', [
            'user' => $user,
            'roles' => Role::orderBy('name')->get(['id', 'name', 'slug']),
            'outlets' => Outlet::orderBy('name')->get(['id', 'name']),
            'adminTerakhir' => $this->adminTerakhir($user),
            'title' => 'Ubah Pengguna',
            'subtitle' => $user->name.' · @'.$user->username,
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->dataUser();

        // Admin terakhir tidak boleh kehilangan role admin — aplikasi akan
        // terkunci tanpa satu pun pengelola.
        if ($this->adminTerakhir($user) && (int) $data['role_id'] !== (int) $user->role_id) {
            return back()->withInput()->with(
                'error',
                'Role '.$user->name.' tidak bisa diubah karena dia satu-satunya admin yang tersisa.',
            );
        }

        $user->update($data);

        return redirect()
            ->route('users.index')
            ->with('success', 'Data pengguna '.$user->name.' berhasil diperbarui.');
    }

    /** Aktif/nonaktifkan akun. Akun sendiri dan admin terakhir dilindungi. */
    public function toggleAktif(Request $request, User $user): RedirectResponse
    {
        $this->authorize('users.manage');

        if ($user->id === $request->user()?->id) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
        }

        if ($user->is_active && $this->adminTerakhir($user)) {
            return back()->with(
                'error',
                'Pengguna '.$user->name.' tidak bisa dinonaktifkan karena dia satu-satunya admin yang tersisa.',
            );
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', sprintf(
            'Akun %s sekarang %s.',
            $user->name,
            $user->is_active ? 'aktif' : 'nonaktif',
        ));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('users.manage');

        if ($user->id === $request->user()?->id) {
            return back()->with('error', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }

        if ($this->adminTerakhir($user)) {
            return back()->with(
                'error',
                'Pengguna '.$user->name.' tidak bisa dihapus karena dia satu-satunya admin yang tersisa.',
            );
        }

        // Order yang pernah dibuat kasir ini tetap tersimpan: kolom
        // orders.created_by memakai nullOnDelete di database.
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $nama = $user->name;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna '.$nama.' berhasil dihapus.');
    }

    /**
     * Benar kalau user ini pemegang role admin dan tidak ada admin aktif lain.
     */
    private function adminTerakhir(User $user): bool
    {
        if (! $user->role?->isAdmin()) {
            return false;
        }

        return User::where('id', '!=', $user->id)
            ->whereHas('role', fn (Builder $q) => $q->where('slug', Role::ADMIN))
            ->doesntExist();
    }
}
