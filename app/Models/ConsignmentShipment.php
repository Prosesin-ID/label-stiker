<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConsignmentShipment extends Model
{
    protected $table = 'consignment_shipments';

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
            'consignment_purchase_order_id' => 'integer',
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
    | GENERATE UUID DAN VALIDASI PO PENGIRIMAN
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (self $shipment) {
            if (empty($shipment->uuid)) {
                $shipment->uuid = (string) Str::uuid();
            }

            if ($shipment->label_print_id !== null) {
                $shipment->assignPurchaseOrder();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | HUBUNGKAN PENGIRIMAN DENGAN PURCHASE ORDER
    |--------------------------------------------------------------------------
    */

    private function assignPurchaseOrder(): void
    {
        /*
        | Validasi dan pencatatan PO harus berada dalam
        | transaksi database yang sama dengan perpindahan stok.
        */

        if (DB::transactionLevel() === 0) {
            throw new DomainException(
                'Pengiriman Consignment harus diproses dalam transaksi database.'
            );
        }

        $label = LabelPrint::query()
            ->whereKey($this->label_print_id)
            ->first();

        if (!$label) {
            throw new DomainException(
                'Label pengiriman Consignment tidak ditemukan.'
            );
        }

        $purchaseOrderNo = trim(
            (string) $label->purchase_order_no
        );

        if ($purchaseOrderNo === '') {
            throw new DomainException(
                'Nomor PO wajib diisi untuk pengiriman Consignment.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | CARI DAN KUNCI PURCHASE ORDER
        |--------------------------------------------------------------------------
        */

        $purchaseOrder = DB::table(
            'consignment_purchase_orders'
        )
            ->where(
                'consignment_contract_item_id',
                $this->consignment_contract_item_id
            )
            ->where(
                'purchase_order_no',
                $purchaseOrderNo
            )
            ->lockForUpdate()
            ->first();

        if (!$purchaseOrder) {
            throw new DomainException(
                'Nomor PO '
                . $purchaseOrderNo
                . ' belum terdaftar atau tidak sesuai dengan item kontrak. '
                . 'Silakan catat PO melalui menu Outstanding PO.'
            );
        }

        if (
            $purchaseOrder->order_date
            > $this->shipment_date->toDateString()
        ) {
            throw new DomainException(
                'Tanggal pengiriman tidak boleh sebelum tanggal PO.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | HITUNG QTY PO DAN HISTORI PENGIRIMAN
        |--------------------------------------------------------------------------
        */

        $orderedQuantity = $this->quantityToInteger(
            $purchaseOrder->ordered_quantity
        );

        $previousShipments = self::query()
            ->where(
                'consignment_purchase_order_id',
                $purchaseOrder->id
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['quantity']);

        $shippedQuantity = 0;

        foreach ($previousShipments as $previousShipment) {
            $shippedQuantity += $this->quantityToInteger(
                $previousShipment->quantity
            );
        }

        $incomingQuantity = $this->quantityToInteger(
            $this->quantity
        );

        /*
        |--------------------------------------------------------------------------
        | HITUNG SISA OUTSTANDING
        |--------------------------------------------------------------------------
        */

        $remainingQuantity = max(
            0,
            $orderedQuantity - $shippedQuantity
        );

        if ($incomingQuantity <= 0) {
            throw new DomainException(
                'Qty pengiriman harus lebih dari nol.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | CEGAH PENGIRIMAN MELEBIHI QTY PO
        |--------------------------------------------------------------------------
        */

        if ($remainingQuantity <= 0) {
            throw new DomainException(
                'PO ini sudah selesai dipenuhi. '
                . 'Tidak ada sisa Outstanding PO.'
            );
        }

        if ($incomingQuantity > $remainingQuantity) {
            throw new DomainException(
                'Qty pengiriman melebihi sisa Outstanding PO. '
                . 'Sisa PO tersedia: '
                . $this->formatQuantity($remainingQuantity)
                . '.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN RELASI PURCHASE ORDER
        |--------------------------------------------------------------------------
        */

        $this->consignment_purchase_order_id =
            $purchaseOrder->id;
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT QUANTITY
    |--------------------------------------------------------------------------
    */

    private function quantityToInteger(mixed $quantity): int
    {
        return (int) round(
            (float) $quantity * 10000
        );
    }

    private function formatQuantity(int $quantity): string
    {
        return rtrim(
            rtrim(
                number_format(
                    $quantity / 10000,
                    4,
                    ',',
                    '.'
                ),
                '0'
            ),
            ','
        );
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