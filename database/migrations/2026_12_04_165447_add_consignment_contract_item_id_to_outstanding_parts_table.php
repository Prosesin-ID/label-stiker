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
        Schema::table('outstanding_parts', function (Blueprint $table) {

            /*
            |--------------------------------------------------------------------------
            | RELASI ITEM KONTRAK CONSIGNMENT
            |--------------------------------------------------------------------------
            |
            | Nullable agar Outstanding Parts Normal
            | dan seluruh data lama tetap dapat digunakan.
            |
            */

            $table->foreignId('consignment_contract_item_id')
                ->nullable();

            $table->foreign(
                'consignment_contract_item_id',
                'outstanding_parts_contract_item_fk'
            )
                ->references('id')
                ->on('consignment_contract_items')
                ->restrictOnDelete();

            $table->index(
                'consignment_contract_item_id',
                'outstanding_parts_contract_item_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('outstanding_parts', function (Blueprint $table) {

            $table->dropForeign(
                'outstanding_parts_contract_item_fk'
            );

            $table->dropIndex(
                'outstanding_parts_contract_item_idx'
            );

            $table->dropColumn(
                'consignment_contract_item_id'
            );
        });
    }
};