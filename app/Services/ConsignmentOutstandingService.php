<?php

namespace App\Services;

use App\Models\ConsignmentContract;
use App\Models\ConsignmentContractItem;
use App\Models\ConsignmentShipment;
use App\Models\OutstandingPart;
use App\Models\OutstandingPartFulfillment;
use Illuminate\Support\Facades\DB;
use DomainException;

class ConsignmentOutstandingService
{
    /*
    |--------------------------------------------------------------------------
    | PEMENUHAN OUTSTANDING CONSIGNMENT
    |--------------------------------------------------------------------------
    |
    | Service hanya mencatat pemenuhan Outstanding berdasarkan
    | quantity pengiriman yang secara khusus dialokasikan
    | untuk memenuhi Outstanding.
    |
    | Tidak melakukan Stock In, Stock Out,
    | atau perubahan saldo gudang.
    |
    | Jika quantity alokasi tidak diberikan atau bernilai nol,
    | pengiriman tidak mengurangi Outstanding.
    |
    |--------------------------------------------------------------------------
    */

    public function fulfill(
        ConsignmentShipment $shipment,
        int|float|string $allocatedQuantity = 0
    ): array {

        return DB::transaction(function () use (
            $shipment,
            $allocatedQuantity
        ) {

            /*
            |--------------------------------------------------------------------------
            | AMBIL ITEM KONTRAK
            |--------------------------------------------------------------------------
            */

            $selectedItem = ConsignmentContractItem::query()

                ->findOrFail(
                    $shipment->consignment_contract_item_id
                );

            /*
            |--------------------------------------------------------------------------
            | KUNCI KONTRAK
            |--------------------------------------------------------------------------
            */

            $contract = ConsignmentContract::query()

                ->whereKey(
                    $selectedItem->consignment_contract_id
                )

                ->lockForUpdate()

                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | KUNCI ITEM KONTRAK
            |--------------------------------------------------------------------------
            */

            $contractItem = ConsignmentContractItem::query()

                ->where(
                    'consignment_contract_id',
                    $contract->id
                )

                ->whereKey($selectedItem->id)

                ->lockForUpdate()

                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | KUNCI HISTORI PENGIRIMAN
            |--------------------------------------------------------------------------
            */

            $shipment = ConsignmentShipment::query()

                ->whereKey($shipment->id)

                ->where(
                    'consignment_contract_item_id',
                    $contractItem->id
                )

                ->lockForUpdate()

                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | VALIDASI QUANTITY PENGIRIMAN
            |--------------------------------------------------------------------------
            */

            $shipmentQuantity = $this->toInteger(
                $shipment->quantity
            );

            if ($shipmentQuantity <= 0) {

                throw new DomainException(
                    'Qty pengiriman Consignment tidak valid.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI ALOKASI OUTSTANDING
            |--------------------------------------------------------------------------
            |
            | Quantity pemenuhan Outstanding tidak boleh
            | negatif atau melebihi quantity pengiriman.
            |
            |--------------------------------------------------------------------------
            */

            if (
                ! is_numeric($allocatedQuantity)
                || ! is_finite((float) $allocatedQuantity)
                || (float) $allocatedQuantity < 0
            ) {

                throw new DomainException(
                    'Qty alokasi Outstanding tidak valid.'
                );
            }

            if (
                (float) $allocatedQuantity
                > (float) $shipment->quantity
            ) {

                throw new DomainException(
                    'Qty alokasi Outstanding tidak boleh melebihi Qty pengiriman.'
                );
            }

            $allocationQuantity = $this->toInteger(
                $allocatedQuantity
            );

            if ($allocationQuantity > $shipmentQuantity) {

                throw new DomainException(
                    'Qty alokasi Outstanding tidak boleh melebihi Qty pengiriman.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | CEK PEMENUHAN YANG SUDAH TERCATAT
            |--------------------------------------------------------------------------
            |
            | Pengiriman yang sudah digunakan untuk pemenuhan
            | tidak boleh kembali mengurangi Outstanding.
            |
            |--------------------------------------------------------------------------
            */

            $existingFulfillments =
                OutstandingPartFulfillment::query()

                    ->where(
                        'consignment_shipment_id',
                        $shipment->id
                    )

                    ->orderBy('id')

                    ->lockForUpdate()

                    ->get();

            if ($existingFulfillments->isNotEmpty()) {

                $existingQuantity = 0;

                foreach (
                    $existingFulfillments
                    as $fulfillment
                ) {

                    $existingQuantity += $this->toInteger(
                        $fulfillment->quantity
                    );
                }

                if ($existingQuantity > $shipmentQuantity) {

                    throw new DomainException(
                        'Total pemenuhan melebihi Qty pengiriman Consignment.'
                    );
                }

                return [

                    'shipment_id' =>
                        $shipment->id,

                    'shipment_quantity' =>
                        $this->toDecimal(
                            $shipmentQuantity
                        ),

                    'allocated_quantity' =>
                        $this->toDecimal(
                            $existingQuantity
                        ),

                    'fulfilled_quantity' =>
                        $this->toDecimal(
                            $existingQuantity
                        ),

                    'remaining_quantity' =>
                        $this->toDecimal(
                            $shipmentQuantity
                            - $existingQuantity
                        ),

                    'fulfilled_count' =>
                        $existingFulfillments->count(),

                    'completed_count' =>
                        0,

                    'already_processed' =>
                        true,

                ];
            }

            /*
            |--------------------------------------------------------------------------
            | PENGIRIMAN TANPA ALOKASI OUTSTANDING
            |--------------------------------------------------------------------------
            |
            | Pengiriman reguler Consignment tidak otomatis
            | dianggap sebagai pemenuhan Outstanding.
            |
            |--------------------------------------------------------------------------
            */

            if ($allocationQuantity === 0) {

                return [

                    'shipment_id' =>
                        $shipment->id,

                    'shipment_quantity' =>
                        $this->toDecimal(
                            $shipmentQuantity
                        ),

                    'allocated_quantity' =>
                        $this->toDecimal(0),

                    'fulfilled_quantity' =>
                        $this->toDecimal(0),

                    'remaining_quantity' =>
                        $this->toDecimal(
                            $shipmentQuantity
                        ),

                    'fulfilled_count' =>
                        0,

                    'completed_count' =>
                        0,

                    'already_processed' =>
                        false,

                ];
            }

            /*
            |--------------------------------------------------------------------------
            | AMBIL OUTSTANDING YANG MASIH TERBUKA
            |--------------------------------------------------------------------------
            |
            | Hanya Outstanding yang terhubung dengan
            | item kontrak dan produk yang sama.
            |
            | Outstanding Normal dan Outstanding lama
            | tanpa kontrak tidak ikut diproses.
            |
            | Urutan pemenuhan menggunakan FIFO.
            |
            |--------------------------------------------------------------------------
            */

            $outstandingParts = OutstandingPart::query()

                ->where(
                    'consignment_contract_item_id',
                    $contractItem->id
                )

                ->where(
                    'supply_type',
                    'CONSIGNMENT'
                )

                ->where(
                    'product_id',
                    $contractItem->product_id
                )

                ->whereDate(
                    'request_date',
                    '<=',
                    $shipment->shipment_date->toDateString()
                )

                ->whereColumn(
                    'supplied_quantity',
                    '<',
                    'requested_quantity'
                )

                ->orderBy('request_date')

                ->orderBy('id')

                ->lockForUpdate()

                ->get();

            /*
            |--------------------------------------------------------------------------
            | HITUNG TOTAL OUTSTANDING TERBUKA
            |--------------------------------------------------------------------------
            */

            $totalOutstanding = 0;

            foreach ($outstandingParts as $part) {

                $requested = $this->toInteger(
                    $part->requested_quantity
                );

                $supplied = $this->toInteger(
                    $part->supplied_quantity
                );

                $totalOutstanding += max(
                    0,
                    $requested - $supplied
                );
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI ALOKASI TERHADAP OUTSTANDING
            |--------------------------------------------------------------------------
            |
            | Jika pengguna mengalokasikan lebih banyak
            | daripada Outstanding yang tersedia,
            | transaksi ditolak agar pencatatan tetap akurat.
            |
            |--------------------------------------------------------------------------
            */

            if ($allocationQuantity > $totalOutstanding) {

                throw new DomainException(

                    'Qty alokasi pemenuhan melebihi sisa Outstanding. '

                    . 'Outstanding tersedia: '

                    . $this->formatQuantity(
                        $totalOutstanding
                    )

                    . ' '

                    . ($contractItem->unit ?: 'PCS')

                    . '.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | INISIALISASI PEMENUHAN
            |--------------------------------------------------------------------------
            |
            | Hanya quantity yang dialokasikan untuk
            | Outstanding yang boleh digunakan.
            |
            | Bukan seluruh quantity pengiriman.
            |
            |--------------------------------------------------------------------------
            */

            $remainingAllocation = $allocationQuantity;

            $fulfilledQuantity = 0;

            $fulfilledCount = 0;

            $completedCount = 0;

            /*
            |--------------------------------------------------------------------------
            | REFERENSI PENGIRIMAN
            |--------------------------------------------------------------------------
            */

            $referenceNumber = trim(
                (string) $shipment->reference_number
            );

            if ($referenceNumber === '') {

                $referenceNumber =
                    'CONSIGNMENT-' . $shipment->uuid;
            }

            $referenceNumber = mb_substr(
                $referenceNumber,
                0,
                100
            );

            /*
            |--------------------------------------------------------------------------
            | PROSES PEMENUHAN OUTSTANDING
            |--------------------------------------------------------------------------
            */

            foreach ($outstandingParts as $part) {

                /*
                |--------------------------------------------------------------------------
                | HENTIKAN JIKA ALOKASI SUDAH HABIS
                |--------------------------------------------------------------------------
                */

                if ($remainingAllocation <= 0) {

                    break;
                }

                /*
                |--------------------------------------------------------------------------
                | HITUNG SISA OUTSTANDING
                |--------------------------------------------------------------------------
                */

                $requested = $this->toInteger(
                    $part->requested_quantity
                );

                $supplied = $this->toInteger(
                    $part->supplied_quantity
                );

                $outstandingQuantity = max(
                    0,
                    $requested - $supplied
                );

                if ($outstandingQuantity <= 0) {

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | TENTUKAN QTY PEMENUHAN
                |--------------------------------------------------------------------------
                |
                | Pemenuhan tidak boleh melebihi:
                |
                | 1. Sisa Qty Outstanding.
                | 2. Sisa alokasi pemenuhan Outstanding.
                |
                |--------------------------------------------------------------------------
                */

                $fulfillmentQuantity = min(
                    $outstandingQuantity,
                    $remainingAllocation
                );

                if ($fulfillmentQuantity <= 0) {

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | HITUNG TOTAL SUPPLIED BARU
                |--------------------------------------------------------------------------
                */

                $newSupplied =
                    $supplied + $fulfillmentQuantity;

                if ($newSupplied > $requested) {

                    throw new DomainException(
                        'Qty pemenuhan melebihi jumlah permintaan Outstanding.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | CATAT HISTORI PEMENUHAN
                |--------------------------------------------------------------------------
                */

                OutstandingPartFulfillment::create([

                    'outstanding_part_id' =>
                        $part->id,

                    'consignment_shipment_id' =>
                        $shipment->id,

                    'supply_date' =>
                        $shipment->shipment_date->toDateString(),

                    'quantity' =>
                        $this->toDecimal(
                            $fulfillmentQuantity
                        ),

                    'reference_number' =>
                        $referenceNumber,

                    'notes' =>

                        'Pemenuhan Outstanding melalui alokasi pengiriman Consignment.'

                        . "\n"

                        . 'Kontrak: '

                        . $contract->contract_number

                        . "\n"

                        . 'Part Number: '

                        . $contractItem->part_number

                        . "\n"

                        . 'Shipment UUID: '

                        . $shipment->uuid

                        . "\n"

                        . 'Total Qty pengiriman: '

                        . $this->formatQuantity(
                            $shipmentQuantity
                        )

                        . "\n"

                        . 'Total alokasi Outstanding: '

                        . $this->formatQuantity(
                            $allocationQuantity
                        )

                        . "\n"

                        . 'Qty pemenuhan: '

                        . $this->formatQuantity(
                            $fulfillmentQuantity
                        ),

                    'created_by' =>
                        $shipment->created_by,

                ]);

                /*
                |--------------------------------------------------------------------------
                | UPDATE TOTAL SUPPLIED
                |--------------------------------------------------------------------------
                */

                $part->update([

                    'supplied_quantity' =>
                        $this->toDecimal(
                            $newSupplied
                        ),

                ]);

                /*
                |--------------------------------------------------------------------------
                | UPDATE RINGKASAN PEMENUHAN
                |--------------------------------------------------------------------------
                */

                $remainingAllocation -=
                    $fulfillmentQuantity;

                $fulfilledQuantity +=
                    $fulfillmentQuantity;

                $fulfilledCount++;

                if ($newSupplied >= $requested) {

                    $completedCount++;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI AKHIR
            |--------------------------------------------------------------------------
            */

            if (
                $fulfilledQuantity > $shipmentQuantity
                || $fulfilledQuantity > $allocationQuantity
                || $remainingAllocation !== 0
                || $fulfilledQuantity !== $allocationQuantity
            ) {

                throw new DomainException(
                    'Total pemenuhan Outstanding tidak sesuai dengan Qty alokasi.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | HASIL PEMENUHAN
            |--------------------------------------------------------------------------
            */

            return [

                'shipment_id' =>
                    $shipment->id,

                'shipment_quantity' =>
                    $this->toDecimal(
                        $shipmentQuantity
                    ),

                'allocated_quantity' =>
                    $this->toDecimal(
                        $allocationQuantity
                    ),

                'fulfilled_quantity' =>
                    $this->toDecimal(
                        $fulfilledQuantity
                    ),

                'remaining_quantity' =>
                    $this->toDecimal(
                        $shipmentQuantity
                        - $fulfilledQuantity
                    ),

                'fulfilled_count' =>
                    $fulfilledCount,

                'completed_count' =>
                    $completedCount,

                'already_processed' =>
                    false,

            ];

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | KONVERSI QUANTITY KE INTEGER
    |--------------------------------------------------------------------------
    |
    | Menggunakan skala empat angka desimal
    | untuk menjaga presisi perhitungan Qty.
    |
    |--------------------------------------------------------------------------
    */

    private function toInteger(
        mixed $quantity
    ): int {

        return (int) round(
            (float) $quantity * 10000
        );
    }

    /*
    |--------------------------------------------------------------------------
    | KONVERSI INTEGER KE DECIMAL
    |--------------------------------------------------------------------------
    */

    private function toDecimal(
        int $quantity
    ): string {

        return number_format(
            $quantity / 10000,
            4,
            '.',
            ''
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT QUANTITY INDONESIA
    |--------------------------------------------------------------------------
    */

    private function formatQuantity(
        int $quantity
    ): string {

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
}