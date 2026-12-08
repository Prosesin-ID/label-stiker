<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryOrder extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | JENIS DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public const TYPE_NORMAL = 'normal';

    public const TYPE_CONSIGNMENT = 'consignment';

    /*
    |--------------------------------------------------------------------------
    | FILLABLE
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'uuid',
        'number',
        'delivery_date',

        'do_type',
        'warehouse_id',
        'destination_warehouse_id',

        'to_partner_id',
        'ship_to_partner_id',
        'to_company',
        'to_project_site',
        'to_address',
        'ship_to_company',
        'ship_to_project_site',
        'ship_to_address',
        'ship_to_phone',
        'purchase_order_no',
        'fob',
        'packages',
        'ship_via',

        /*
        |--------------------------------------------------------------------------
        | INTEGRASI MASTER EKSPEDISI
        |--------------------------------------------------------------------------
        */

        'expedition_id',
        'expedition_name',

        'shipment',
        'description',
        'created_by',
    ];

    /*
    |--------------------------------------------------------------------------
    | CASTS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'warehouse_id' => 'integer',
            'destination_warehouse_id' => 'integer',
            'expedition_id' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | ROUTE KEY
    |--------------------------------------------------------------------------
    */

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI CUSTOMER TUJUAN
    |--------------------------------------------------------------------------
    */

    public function toPartner(): BelongsTo
    {
        return $this->belongsTo(
            BusinessPartner::class,
            'to_partner_id'
        )->withTrashed();
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI CUSTOMER PENERIMA
    |--------------------------------------------------------------------------
    */

    public function shipToPartner(): BelongsTo
    {
        return $this->belongsTo(
            BusinessPartner::class,
            'ship_to_partner_id'
        )->withTrashed();
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI GUDANG ASAL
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
    | RELASI GUDANG CUSTOMER TUJUAN
    |--------------------------------------------------------------------------
    */

    public function destinationWarehouse(): BelongsTo
    {
        return $this->belongsTo(
            Warehouse::class,
            'destination_warehouse_id'
        )->withTrashed();
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI MASTER EKSPEDISI
    |--------------------------------------------------------------------------
    */

    public function expedition(): BelongsTo
    {
        return $this->belongsTo(
            Expedition::class,
            'expedition_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PEMBUAT DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI DETAIL BARANG
    |--------------------------------------------------------------------------
    */

    public function items(): HasMany
    {
        return $this->hasMany(
            DeliveryOrderItem::class
        )->orderBy('line_number');
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER JENIS DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function isNormal(): bool
    {
        return $this->do_type === self::TYPE_NORMAL;
    }

    public function isConsignment(): bool
    {
        return $this->do_type === self::TYPE_CONSIGNMENT;
    }

    public function getDoTypeLabelAttribute(): string
    {
        return match ($this->do_type) {
            self::TYPE_NORMAL => 'NORMAL',
            self::TYPE_CONSIGNMENT => 'CONSIGNMENT',
            default => '-',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER INFORMASI EKSPEDISI
    |--------------------------------------------------------------------------
    |
    | Mengutamakan nama ekspedisi yang tersimpan
    | pada dokumen Delivery Order.
    |
    */

    public function getExpeditionDisplayNameAttribute(): string
    {
        return $this->expedition_name
            ?: $this->expedition?->company_name
            ?: '-';
    }
}