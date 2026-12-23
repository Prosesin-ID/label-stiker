<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR ROLE
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        return view('access.roles.index', [
            'roles' => Role::withCount([
                'users',
                'permissions',
            ])
                ->orderBy('portal')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | FORM TAMBAH ROLE
    |--------------------------------------------------------------------------
    */

    public function create(): View
    {
        return $this->formView(
            new Role([
                'portal' => 'backoffice',
            ])
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN ROLE BARU
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRole($request);

        /*
        | Pisahkan permissions dari data utama role.
        | Permissions disimpan melalui tabel relasi.
        */

        $permissionIds = $data['permissions'] ?? [];

        unset($data['permissions']);

        DB::transaction(function () use (
            $data,
            $permissionIds
        ) {

            $role = Role::create([
                ...$data,
                'is_super_admin' => false,
            ]);

            $this->syncPermissions(
                $role,
                $permissionIds
            );

        });

        return redirect()
            ->route('roles.index')
            ->with(
                'success',
                'Role baru berhasil dibuat.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | FORM EDIT ROLE
    |--------------------------------------------------------------------------
    */

    public function edit(Role $role): View
    {
        return $this->formView(
            $role->load('permissions')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE ROLE
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Role $role
    ): RedirectResponse {

        abort_if(
            $role->is_super_admin,
            422,
            'Role Super Admin tidak dapat diubah.'
        );

        $data = $this->validateRole(
            $request,
            $role
        );

        /*
        | Jangan menyimpan array permissions
        | sebagai kolom pada tabel roles.
        */

        $permissionIds = $data['permissions'] ?? [];

        unset($data['permissions']);

        DB::transaction(function () use (
            $role,
            $data,
            $permissionIds
        ) {

            $role->update($data);

            $this->syncPermissions(
                $role,
                $permissionIds
            );

        });

        return redirect()
            ->route('roles.index')
            ->with(
                'success',
                'Role dan hak akses berhasil diperbarui.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS ROLE
    |--------------------------------------------------------------------------
    */

    public function destroy(Role $role): RedirectResponse
    {
        if (
            $role->is_super_admin
            || $role->users()->exists()
        ) {

            return back()->withErrors([
                'role' =>
                    'Role bawaan atau role yang masih dipakai pengguna tidak dapat dihapus.',
            ]);
        }

        $role->delete();

        return back()->with(
            'success',
            'Role berhasil dihapus.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI ROLE
    |--------------------------------------------------------------------------
    */

    private function validateRole(
        Request $request,
        ?Role $role = null
    ): array {

        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'slug' => [
                'required',
                'alpha_dash',
                'max:100',
                Rule::unique('roles', 'slug')->ignore($role),
            ],

            'portal' => [
                'required',
                Rule::in([
                    'backoffice',
                    'pos',
                ]),
            ],

            'description' => [
                'nullable',
                'string',
                'max:500',
            ],

            'permissions' => [
                'nullable',
                'array',
            ],

            'permissions.*' => [
                'integer',
                'exists:permissions,id',
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN RELASI HAK AKSES
    |--------------------------------------------------------------------------
    */

    private function syncPermissions(
        Role $role,
        array $ids
    ): void {

        $validIds = Permission::query()
            ->where('portal', $role->portal)
            ->whereIn('id', $ids)
            ->pluck('id');

        $role->permissions()->sync($validIds);
    }

    /*
    |--------------------------------------------------------------------------
    | DATA FORM ROLE
    |--------------------------------------------------------------------------
    */

    private function formView(Role $role): View
    {
        return view('access.roles.form', [
            'role' => $role,

            'permissionGroups' => Permission::query()
                ->orderBy('module')
                ->orderBy('name')
                ->get()
                ->groupBy([
                    'portal',
                    'module',
                ]),
        ]);
    }
}