<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consignment_purchase_orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('consignment_contract_item_id')
                ->constrained('consignment_contract_items')
                ->restrictOnDelete();

            $table->string('purchase_order_no', 100);

            $table->date('order_date');

            $table->decimal('ordered_quantity', 14, 4);

            $table->date('expected_fulfillment_date')
                ->nullable();

            $table->text('notes')
                ->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                [
                    'consignment_contract_item_id',
                    'purchase_order_no',
                ],
                'consignment_po_item_number_unique'
            );

            $table->index('purchase_order_no');
        });

        Schema::table('consignment_shipments', function (Blueprint $table) {
            $table->foreignId('consignment_purchase_order_id')
                ->nullable()
                ->constrained('consignment_purchase_orders')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('consignment_shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId(
                'consignment_purchase_order_id'
            );
        });

        Schema::dropIfExists('consignment_purchase_orders');
    }
};