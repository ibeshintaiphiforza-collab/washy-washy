<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $this->authorize('roles.manage');

        // withCount untuk jumlah user & permission — menghindari N+1.
        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        return view('roles.index', [
            'roles' => $roles,
            'totalPermission' => Permission::count(),
            'title' => 'Role & Permission',
            'subtitle' => 'Atur hak akses tiap jenis pengguna.',
        ]);
    }

    public function create(): View
    {
        $this->authorize('roles.manage');

        return view('roles.create', [
            'role' => new Role,
            'grupPermission' => $this->grupPermission(),
            'title' => 'Role Baru',
            'subtitle' => 'Centang permission yang boleh dipakai role ini.',
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $role = DB::transaction(function () use ($request) {
            $role = Role::create([
                'name' => $request->validated('name'),
                'slug' => $request->validated('slug'),
                'description' => $request->validated('description'),
                'is_system' => false,
            ]);

            $role->permissions()->sync($request->validated('permissions', []));

            return $role;
        });

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role '.$role->name.' berhasil dibuat dengan '.$role->permissions()->count().' permission.');
    }

    public function edit(Role $role): View
    {
        $this->authorize('roles.manage');

        $role->load('permissions:id,slug');

        return view('roles.edit', [
            'role' => $role,
            'grupPermission' => $this->grupPermission(),
            'terpilih' => $role->permissions->pluck('id')->all(),
            'title' => 'Ubah Role',
            'subtitle' => $role->name,
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $data = [
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
        ];

        // Slug role bawaan sistem tidak boleh diubah karena dipakai di kode.
        if (! $role->is_system) {
            $data['slug'] = $request->validated('slug');
        }

        DB::transaction(function () use ($role, $data, $request) {
            $role->update($data);
            $role->permissions()->sync($request->validated('permissions', []));
        });

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role '.$role->name.' berhasil diperbarui.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('roles.manage');

        if ($role->is_system) {
            return back()->with(
                'error',
                'Role '.$role->name.' adalah role bawaan sistem dan tidak bisa dihapus.',
            );
        }

        if ($role->users()->exists()) {
            return back()->with(
                'error',
                'Role '.$role->name.' masih dipakai oleh '.$role->users()->count().' pengguna. '
                .'Pindahkan pengguna tersebut ke role lain sebelum menghapus.',
            );
        }

        $nama = $role->name;
        $role->delete();

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role '.$nama.' berhasil dihapus.');
    }

    /**
     * Permission dikelompokkan berdasarkan kolom `group` untuk membentuk
     * matriks checkbox di form.
     *
     * @return Collection<string, Collection<int, Permission>>
     */
    private function grupPermission()
    {
        return Permission::query()
            ->orderBy('group')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'group'])
            ->groupBy('group');
    }
}
