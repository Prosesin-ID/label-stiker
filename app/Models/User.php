<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'role_id',
        'portal',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function labelPrints(): HasMany
    {
        return $this->hasMany(
            LabelPrint::class,
            'created_by'
        );
    }

    public function accessRole(): BelongsTo
    {
        return $this->belongsTo(
            Role::class,
            'role_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI GUDANG CONSIGNMENT CABANG
    |--------------------------------------------------------------------------
    */

    public function consignmentBranchWarehouses(): BelongsToMany
    {
        return $this->belongsToMany(
            Warehouse::class,
            'user_consignment_branch_warehouses',
            'user_id',
            'warehouse_id'
        )
            ->where('warehouses.warehouse_type', 'consignment_branch')
            ->withTimestamps();
    }

    /*
    |--------------------------------------------------------------------------
    | SUPER ADMIN
    |--------------------------------------------------------------------------
    */

    public function isSuperAdmin(): bool
    {
        return $this->role === 'admin'
            || $this->role === 'super_admin'
            || (bool) $this->accessRole?->is_super_admin;
    }

    /*
    |--------------------------------------------------------------------------
    | PEMERIKSAAN HAK AKSES
    |--------------------------------------------------------------------------
    */

    public function canAccess(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $role = $this->accessRole;

        if (!$role) {
            return false;
        }

        $permissions = $role->permissions()
            ->whereIn('slug', [
                $permission,
                'consignment_branch.manage',
            ])
            ->pluck('slug');

        /*
        |--------------------------------------------------------------------------
        | PEMBATASAN OPERATOR CONSIGNMENT CABANG
        |--------------------------------------------------------------------------
        |
        | User yang memiliki permission Consignment Cabang
        | hanya dapat mengakses modul Consignment Cabang.
        |
        | Super Admin tidak terkena pembatasan ini.
        |
        |--------------------------------------------------------------------------
        */

        if ($permissions->contains('consignment_branch.manage')) {
            return $permission === 'consignment_branch.manage';
        }

        return $permissions->contains($permission);
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN TUJUAN SETELAH LOGIN
    |--------------------------------------------------------------------------
    */

    public function homePath(): string
    {
        if ($this->portal === 'pos') {
            return '/pos';
        }

        /*
        |--------------------------------------------------------------------------
        | HALAMAN TUJUAN CONSIGNMENT CABANG
        |--------------------------------------------------------------------------
        */

        if (
            !$this->isSuperAdmin()
            && $this->canAccess('consignment_branch.manage')
        ) {
            return route(
                'consignment-branch.index',
                [],
                false
            );
        }

        /*
        |--------------------------------------------------------------------------
        | HALAMAN TUJUAN NORMAL
        |--------------------------------------------------------------------------
        */

        foreach ([
            'dashboard.view' => '/dashboard',
            'inventory.stock_in' => '/stock-masuk',
            'inventory.stock_out' => '/stock-keluar',
        ] as $permission => $path) {

            if ($this->canAccess($permission)) {
                return $path;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | HALAMAN TUJUAN CONSIGNMENT
        |--------------------------------------------------------------------------
        */

        if ($this->canAccess('consignment.stock_in')) {
            return route(
                'consignment.stock.in.create',
                [],
                false
            );
        }

        if ($this->canAccess('consignment.stock_out')) {
            return route(
                'consignment.stock.out.create',
                [],
                false
            );
        }

        if (
            $this->canAccess('consignment.view')
            || $this->canAccess('consignment.manage')
        ) {
            return route(
                'consignment-customer.index',
                [],
                false
            );
        }

        /*
        |--------------------------------------------------------------------------
        | HALAMAN TUJUAN MODUL LAINNYA
        |--------------------------------------------------------------------------
        */

        foreach ([
            'labels.create' => '/labels/create',
            'labels.view' => '/labels',
            'delivery_orders.create' => '/delivery-orders/create',
            'delivery_orders.view' => '/delivery-orders',
            'products.view' => '/products',
            'inventory.manage' => '/warehouses',
            'branding.manage' => '/settings',
        ] as $permission => $path) {

            if ($this->canAccess($permission)) {
                return $path;
            }
        }

        return '/profile';
    }
}