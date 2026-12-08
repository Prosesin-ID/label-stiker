<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expedition extends Model
{
    /*
    |--------------------------------------------------------------------------
    | TABLE
    |--------------------------------------------------------------------------
    */

    protected $table = 'expeditions';

    /*
    |--------------------------------------------------------------------------
    | FILLABLE
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'company_name',
        'supports_air',
        'supports_sea',
        'supports_land',
        'is_active',
    ];

    /*
    |--------------------------------------------------------------------------
    | CASTS
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'supports_air' => 'boolean',
        'supports_sea' => 'boolean',
        'supports_land' => 'boolean',
        'is_active' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELASI DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(
            DeliveryOrder::class,
            'expedition_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | KATEGORI PENGIRIMAN
    |--------------------------------------------------------------------------
    */

    public function getShippingCategoriesAttribute(): array
    {
        $categories = [];

        if ($this->supports_air) {
            $categories[] = 'Udara';
        }

        if ($this->supports_sea) {
            $categories[] = 'Laut';
        }

        if ($this->supports_land) {
            $categories[] = 'Darat';
        }

        return $categories;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI KATEGORI PENGIRIMAN
    |--------------------------------------------------------------------------
    */

    public function supportsShippingCategory(string $category): bool
    {
        return match (strtoupper(trim($category))) {
            'UDARA' => $this->supports_air,
            'LAUT' => $this->supports_sea,
            'DARAT' => $this->supports_land,
            default => false,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI KETERSEDIAAN EKSPEDISI
    |--------------------------------------------------------------------------
    */

    public function isAvailableForShippingCategory(
        string $category
    ): bool {
        return $this->is_active
            && $this->supportsShippingCategory($category);
    }

    /*
    |--------------------------------------------------------------------------
    | PEMERIKSAAN HISTORI DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function hasDeliveryOrders(): bool
    {
        return $this->deliveryOrders()->exists();
    }
}