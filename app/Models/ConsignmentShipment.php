<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ConsignmentShipment extends Model
{
    /*
    |--------------------------------------------------------------------------
    | NAMA TABEL
    |--------------------------------------------------------------------------
    */

    protected $table = 'consignment_shipments';

    /*
    |--------------------------------------------------------------------------
    | FIELD YANG DAPAT DISIMPAN
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'uuid',
        'consignment_contract_item_id',
        'shipment_date',
        'source_warehouse_id',
        'destination_warehouse_id',
        'quantity',
        'label_print_id',
        'delivery_order_id',
        'reference_number',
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
            'consignment_contract_item_id' => 'integer',
            'shipment_date' => 'date',
            'source_warehouse_id' => 'integer',
            'destination_warehouse_id' => 'integer',
            'quantity' => 'decimal:4',
            'label_print_id' => 'integer',
            'delivery_order_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE UUID PENGIRIMAN
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (self $shipment) {

            if (empty($shipment->uuid)) {

                $shipment->uuid = (string) Str::uuid();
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
    | RELASI ITEM KONTRAK
    |--------------------------------------------------------------------------
    */

    public function contractItem(): BelongsTo
    {
        return $this->belongsTo(
            ConsignmentContractItem::class,
            'consignment_contract_item_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI GUDANG ASAL
    |--------------------------------------------------------------------------
    */

    public function sourceWarehouse(): BelongsTo
    {
        return $this->belongsTo(
            Warehouse::class,
            'source_warehouse_id'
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
    | RELASI LABEL BARCODE
    |--------------------------------------------------------------------------
    */

    public function labelPrint(): BelongsTo
    {
        return $this->belongsTo(
            LabelPrint::class,
            'label_print_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function deliveryOrder(): BelongsTo
    {
        return $this->belongsTo(
            DeliveryOrder::class,
            'delivery_order_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PENCATAT PENGIRIMAN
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