<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConsignmentContractItem extends Model
{
    /*
    |--------------------------------------------------------------------------
    | NAMA TABEL
    |--------------------------------------------------------------------------
    */

    protected $table = 'consignment_contract_items';

    /*
    |--------------------------------------------------------------------------
    | FIELD YANG DAPAT DISIMPAN
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'consignment_contract_id',
        'product_id',
        'part_number',
        'customer_part_number',
        'part_name',
        'unit',
        'required_quantity',
        'notes',
    ];

    /*
    |--------------------------------------------------------------------------
    | DATA CASTING
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'consignment_contract_id' => 'integer',
            'product_id' => 'integer',
            'required_quantity' => 'decimal:4',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI KONTRAK
    |--------------------------------------------------------------------------
    */

    public function contract(): BelongsTo
    {
        return $this->belongsTo(
            ConsignmentContract::class,
            'consignment_contract_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PRODUK INVENTORY
    |--------------------------------------------------------------------------
    */

    public function product(): BelongsTo
    {
        return $this->belongsTo(
            Product::class,
            'product_id'
        )->withTrashed();
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI HISTORI PENGIRIMAN
    |--------------------------------------------------------------------------
    */

    public function shipments(): HasMany
    {
        return $this->hasMany(
            ConsignmentShipment::class,
            'consignment_contract_item_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI HISTORI PENGGUNAAN PARTS
    |--------------------------------------------------------------------------
    */

    public function usageItems(): HasMany
    {
        return $this->hasMany(
            ConsignmentUsageItem::class,
            'consignment_contract_item_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TOTAL QUANTITY DIKIRIM
    |--------------------------------------------------------------------------
    |
    | Dihitung berdasarkan histori pengiriman kontrak.
    | Tidak mengubah saldo persediaan.
    |
    */

    public function getShippedQuantityAttribute(): float
    {
        return round(
            (float) $this->shipments()->sum('quantity'),
            4
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TOTAL QUANTITY DIGUNAKAN
    |--------------------------------------------------------------------------
    |
    | Dihitung berdasarkan histori Berita Acara Pemakaian.
    | Tidak melakukan pengurangan stok kembali.
    |
    */

    public function getUsedQuantityAttribute(): float
    {
        return round(
            (float) $this->usageItems()->sum('quantity'),
            4
        );
    }
}