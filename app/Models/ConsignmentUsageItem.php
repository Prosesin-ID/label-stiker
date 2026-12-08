<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsignmentUsageItem extends Model
{
    /*
    |--------------------------------------------------------------------------
    | NAMA TABEL
    |--------------------------------------------------------------------------
    */

    protected $table = 'consignment_usage_items';

    /*
    |--------------------------------------------------------------------------
    | FIELD YANG DAPAT DISIMPAN
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'consignment_usage_id',
        'consignment_contract_item_id',
        'quantity',
    ];

    /*
    |--------------------------------------------------------------------------
    | DATA CASTING
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'consignment_usage_id' => 'integer',
            'consignment_contract_item_id' => 'integer',
            'quantity' => 'decimal:4',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI BERITA ACARA PEMAKAIAN
    |--------------------------------------------------------------------------
    */

    public function usage(): BelongsTo
    {
        return $this->belongsTo(
            ConsignmentUsage::class,
            'consignment_usage_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI ITEM KONTRAK CONSIGNMENT
    |--------------------------------------------------------------------------
    */

    public function contractItem(): BelongsTo
    {
        return $this->belongsTo(
            ConsignmentContractItem::class,
            'consignment_contract_item_id'
        );
    }
}