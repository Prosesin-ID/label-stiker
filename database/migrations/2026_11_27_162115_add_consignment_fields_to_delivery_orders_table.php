<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {

            $table->string('do_type', 30)
                ->nullable()
                ->after('delivery_date')
                ->index();

            $table->foreignId('warehouse_id')
                ->nullable()
                ->after('do_type')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->foreignId('destination_warehouse_id')
                ->nullable()
                ->after('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {

            $table->dropForeign(['destination_warehouse_id']);

            $table->dropForeign(['warehouse_id']);

            $table->dropIndex(['do_type']);

            $table->dropColumn([
                'do_type',
                'warehouse_id',
                'destination_warehouse_id',
            ]);
        });
    }
};