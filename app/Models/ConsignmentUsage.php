<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ConsignmentUsage extends Model
{
    /*
    |--------------------------------------------------------------------------
    | NAMA TABEL
    |--------------------------------------------------------------------------
    */

    protected $table = 'consignment_usages';

    /*
    |--------------------------------------------------------------------------
    | FIELD YANG DAPAT DISIMPAN
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'uuid',
        'consignment_contract_id',
        'warehouse_id',
        'usage_date',
        'reference_number',
        'document_path',
        'document_name',
        'document_hash',
        'notes',
        'created_by',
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
            'warehouse_id' => 'integer',
            'usage_date' => 'date',
            'created_by' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE UUID PENGGUNAAN PARTS
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (self $usage) {

            if (empty($usage->uuid)) {

                $usage->uuid = (string) Str::uuid();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ROUTE MODEL BINDING
    |--------------------------------------------------------------------------
    */

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI KONTRAK CONSIGNMENT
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
    | RELASI GUDANG CUSTOMER
    |--------------------------------------------------------------------------
    */

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(
            Warehouse::class,
            'warehouse_id'
        )->withTrashed();
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI DETAIL PENGGUNAAN PARTS
    |--------------------------------------------------------------------------
    */

    public function items(): HasMany
    {
        return $this->hasMany(
            ConsignmentUsageItem::class,
            'consignment_usage_id'
        )->orderBy('id');
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PENCATAT PENGGUNAAN
    |--------------------------------------------------------------------------
    */

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }
}