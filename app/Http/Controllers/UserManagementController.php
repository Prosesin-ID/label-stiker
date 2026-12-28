<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(): View
    {
        return view('access.users.index', [
            'users' => User::with('accessRole')
                ->latest()
                ->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return view('access.users.form', [
            'managedUser' => new User([
                'portal' => 'backoffice',
                'is_active' => true,
            ]),

            'roles' => Role::orderBy('portal')
                ->orderBy('name')
                ->get(),

            'branchWarehouses' => $this->branchWarehouses($request),

            'assignedBranchWarehouseIds' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateUser($request);

        $warehouseIds = $data['consignment_branch_warehouse_ids'] ?? [];

        unset($data['consignment_branch_warehouse_ids']);

        $role = Role::findOrFail($data['role_id']);

        $data['portal'] = $role->portal;
        $data['role'] = $role->slug;

        DB::transaction(function () use ($request, $data, $warehouseIds) {

            $user = User::create($data);

            if ($request->user()->isSuperAdmin()) {
                $user->consignmentBranchWarehouses()
                    ->sync($warehouseIds);
            }
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna baru berhasil dibuat.');
    }

    public function edit(Request $request, User $user): View
    {
        return view('access.users.form', [
            'managedUser' => $user,

            'roles' => Role::orderBy('portal')
                ->orderBy('name')
                ->get(),

            'branchWarehouses' => $this->branchWarehouses($request),

            'assignedBranchWarehouseIds' => $request->user()->isSuperAdmin()
                ? $user->consignmentBranchWarehouses()
                    ->pluck('warehouses.id')
                    ->all()
                : [],
        ]);
    }

    public function update(
        Request $request,
        User $user
    ): RedirectResponse {

        if (
            $user->isSuperAdmin()
            && $request->user()->isNot($user)
        ) {
            return back()->withErrors([
                'email' =>
                    'Akun Super Admin utama tidak dapat diubah pengguna lain.',
            ]);
        }

        $data = $this->validateUser($request, $user);

        $warehouseIds = $data['consignment_branch_warehouse_ids'] ?? [];

        unset($data['consignment_branch_warehouse_ids']);

        $role = Role::findOrFail($data['role_id']);

        $data['portal'] = $role->portal;
        $data['role'] = $role->slug;

        if (empty($data['password'])) {
            unset($data['password']);
        }

        DB::transaction(function () use (
            $request,
            $user,
            $data,
            $warehouseIds
        ) {

            $user->update($data);

            if ($request->user()->isSuperAdmin()) {
                $user->consignmentBranchWarehouses()
                    ->sync($warehouseIds);
            }
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'Data dan hak akses pengguna diperbarui.');
    }

    public function destroy(
        Request $request,
        User $user
    ): RedirectResponse {

        if (
            $request->user()->is($user)
            || $user->isSuperAdmin()
        ) {
            return back()->withErrors([
                'user' =>
                    'Akun sendiri atau Super Admin tidak dapat dihapus.',
            ]);
        }

        $user->delete();

        return back()
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR GUDANG CONSIGNMENT CABANG
    |--------------------------------------------------------------------------
    */

    private function branchWarehouses(Request $request)
    {
        if (!$request->user()->isSuperAdmin()) {
            return collect();
        }

        return Warehouse::query()
            ->where('warehouse_type', 'consignment_branch')
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI USER DAN AKSES GUDANG CABANG
    |--------------------------------------------------------------------------
    */

    private function validateUser(
        Request $request,
        ?User $user = null
    ): array {

        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
            ],

            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user),
            ],

            'role_id' => [
                'required',
                'exists:roles,id',
            ],

            'is_active' => [
                'nullable',
                'boolean',
            ],

            'password' => [
                $user ? 'nullable' : 'required',
                'confirmed',
                Password::min(8),
            ],

            'consignment_branch_warehouse_ids' => [
                $request->user()->isSuperAdmin()
                    ? 'nullable'
                    : 'prohibited',
                'array',
            ],

            'consignment_branch_warehouse_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('warehouses', 'id')
                    ->where('warehouse_type', 'consignment_branch')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

        ]) + [
            'is_active' => $request->boolean('is_active'),
        ];
    }
}