<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

        return $this->accessRole
            ?->permissions()
            ->where('slug', $permission)
            ->exists() ?? false;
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