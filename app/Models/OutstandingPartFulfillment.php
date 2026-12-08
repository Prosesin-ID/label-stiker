<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutstandingPartFulfillment extends Model
{
    protected $fillable = [
        'outstanding_part_id',
        'supply_date',
        'quantity',
        'reference_number',
        'notes',
        'created_by',

        /*
        |--------------------------------------------------------------------------
        | RELASI PENGIRIMAN CONSIGNMENT
        |--------------------------------------------------------------------------
        */

        'consignment_shipment_id',
    ];

    protected $casts = [
        'supply_date' => 'date',
        'quantity' => 'decimal:4',
        'consignment_shipment_id' => 'integer',
    ];

    public function outstandingPart(): BelongsTo
    {
        return $this->belongsTo(
            OutstandingPart::class
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI HISTORI PENGIRIMAN CONSIGNMENT
    |--------------------------------------------------------------------------
    |
    | Menghubungkan pemenuhan Outstanding Parts
    | dengan histori pengiriman melalui Label Barcode.
    |
    | Outstanding Normal dan histori pemenuhan lama
    | tetap dapat digunakan tanpa relasi pengiriman.
    |
    |--------------------------------------------------------------------------
    */

    public function consignmentShipment(): BelongsTo
    {
        return $this->belongsTo(
            ConsignmentShipment::class,
            'consignment_shipment_id'
        );
    }
}