<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table(
            'outstanding_part_fulfillments',
            function (Blueprint $table) {

                /*
                |--------------------------------------------------------------------------
                | RELASI HISTORI PENGIRIMAN CONSIGNMENT
                |--------------------------------------------------------------------------
                |
                | Nullable agar seluruh histori pemenuhan
                | Outstanding Parts sebelumnya tetap aman.
                |
                */

                $table->foreignId('consignment_shipment_id')
                    ->nullable();

                $table->foreign(
                    'consignment_shipment_id',
                    'opf_consignment_shipment_fk'
                )
                    ->references('id')
                    ->on('consignment_shipments')
                    ->restrictOnDelete();

                /*
                |--------------------------------------------------------------------------
                | PENCEGAHAN PEMENUHAN GANDA
                |--------------------------------------------------------------------------
                |
                | Satu histori pengiriman dapat memenuhi
                | beberapa Outstanding Parts yang berbeda.
                |
                | Namun tidak boleh memenuhi Outstanding
                | yang sama lebih dari satu kali.
                |
                */

                $table->unique(
                    [
                        'outstanding_part_id',
                        'consignment_shipment_id',
                    ],
                    'opf_part_shipment_unique'
                );

            }
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table(
            'outstanding_part_fulfillments',
            function (Blueprint $table) {

                $table->dropForeign(
                    'opf_consignment_shipment_fk'
                );

                $table->dropUnique(
                    'opf_part_shipment_unique'
                );

                $table->dropColumn(
                    'consignment_shipment_id'
                );

            }
        );
    }
};