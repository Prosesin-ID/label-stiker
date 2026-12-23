<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'consignment_stock_reconciliations',
            function (Blueprint $table) {

                $table->id();

                $table->foreignId('customer_id')
                    ->constrained('business_partners')
                    ->restrictOnDelete();

                $table->foreignId('product_id')
                    ->constrained('products')
                    ->restrictOnDelete();

                $table->foreignId('warehouse_id')
                    ->constrained('warehouses')
                    ->restrictOnDelete();

                $table->date('report_date');

                $table->string('reference_number', 150);

                /*
                |--------------------------------------------------------------------------
                | SALDO REKONSILIASI
                |--------------------------------------------------------------------------
                */

                $table->decimal(
                    'system_quantity',
                    18,
                    4
                )->default(0);

                $table->decimal(
                    'reported_quantity',
                    18,
                    4
                )->default(0);

                $table->decimal(
                    'difference_quantity',
                    18,
                    4
                )->default(0);

                /*
                |--------------------------------------------------------------------------
                | STATUS REKONSILIASI
                |--------------------------------------------------------------------------
                |
                | MATCHED    = saldo sesuai
                | DIFFERENCE = terdapat selisih
                | CORRECTED  = selisih sudah dikoreksi
                |
                */

                $table->string('status', 20)
                    ->default('MATCHED');

                $table->text('notes')
                    ->nullable();

                /*
                |--------------------------------------------------------------------------
                | HISTORI PENGGUNA
                |--------------------------------------------------------------------------
                */

                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->foreignId('corrected_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->timestamp('corrected_at')
                    ->nullable();

                $table->timestamps();

                /*
                |--------------------------------------------------------------------------
                | INDEX DATABASE
                |--------------------------------------------------------------------------
                */

                $table->index(
                    ['customer_id', 'product_id'],
                    'csr_customer_product_index'
                );

                $table->index(
                    ['warehouse_id', 'report_date'],
                    'csr_warehouse_date_index'
                );

                $table->index('status');

            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'consignment_stock_reconciliations'
        );
    }
};