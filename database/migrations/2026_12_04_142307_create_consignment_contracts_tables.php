<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. KONTRAK CONSIGNMENT
        |--------------------------------------------------------------------------
        |
        | Menyimpan informasi utama kontrak kerja sama
        | antara PT WAF dengan customer.
        |
        */

        Schema::create('consignment_contracts', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')->unique();

            $table->string('contract_number', 150)->unique();

            $table->date('contract_date');

            $table->foreignId('customer_id')
                ->constrained('business_partners')
                ->restrictOnDelete();

            $table->string('contract_file_path', 500);

            $table->string('contract_file_name', 255);

            $table->string('status', 30)
                ->default('active');

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index([
                'customer_id',
                'status',
            ]);

            $table->index('contract_date');
        });

        /*
        |--------------------------------------------------------------------------
        | 2. DAFTAR ITEM KONTRAK CONSIGNMENT
        |--------------------------------------------------------------------------
        |
        | Satu kontrak dapat memiliki banyak produk.
        | Quantity kebutuhan dicatat per produk.
        |
        | Quantity pengiriman dan pemakaian dihitung
        | dari histori transaksi terkait.
        |
        */

        Schema::create('consignment_contract_items', function (Blueprint $table) {

            $table->id();

            $table->foreignId('consignment_contract_id')
                ->constrained('consignment_contracts')
                ->restrictOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->string('part_number', 150);

            $table->string('customer_part_number', 150)
                ->nullable();

            $table->string('part_name', 255);

            $table->string('unit', 30)
                ->nullable();

            $table->decimal('required_quantity', 18, 4);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                [
                    'consignment_contract_id',
                    'product_id',
                ],
                'cc_contract_product_unique'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | 3. HISTORI PENGIRIMAN CONSIGNMENT
        |--------------------------------------------------------------------------
        |
        | Mencatat pengiriman barang berdasarkan
        | item kontrak.
        |
        | Terhubung dengan label dan Delivery Order
        | apabila dokumen tersebut tersedia.
        |
        | Tabel ini tidak melakukan transaksi stok
        | secara langsung.
        |
        */

        Schema::create('consignment_shipments', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')->unique();

            $table->foreignId('consignment_contract_item_id')
                ->constrained(
                    'consignment_contract_items',
                    'id',
                    'cc_shipments_contract_item_fk'
                )
                ->restrictOnDelete();

            $table->date('shipment_date');

            $table->foreignId('source_warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->foreignId('destination_warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->decimal('quantity', 18, 4);

            $table->foreignId('label_print_id')
                ->nullable()
                ->constrained('label_prints')
                ->restrictOnDelete();

            $table->foreignId('delivery_order_id')
                ->nullable()
                ->constrained('delivery_orders')
                ->restrictOnDelete();

            $table->string('reference_number', 150)
                ->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                'label_print_id',
                'cc_shipments_label_unique'
            );

            $table->index('shipment_date');
        });

        /*
        |--------------------------------------------------------------------------
        | 4. BERITA ACARA PEMAKAIAN PARTS
        |--------------------------------------------------------------------------
        |
        | Menyimpan dokumen laporan penggunaan
        | barang yang diberikan oleh customer.
        |
        | Satu berita acara dapat memiliki banyak
        | item parts yang digunakan.
        |
        */

        Schema::create('consignment_usages', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')->unique();

            $table->foreignId('consignment_contract_id')
                ->constrained('consignment_contracts')
                ->restrictOnDelete();

            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->date('usage_date');

            $table->string('reference_number', 150)
                ->nullable();

            $table->string('document_path', 500);

            $table->string('document_name', 255);

            $table->string('document_hash', 64);

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                [
                    'consignment_contract_id',
                    'document_hash',
                ],
                'cc_usage_document_unique'
            );

            $table->index('usage_date');
        });

        /*
        |--------------------------------------------------------------------------
        | 5. DETAIL PENGGUNAAN PARTS
        |--------------------------------------------------------------------------
        |
        | Mencatat jumlah barang yang digunakan
        | untuk setiap item dalam berita acara.
        |
        */

        Schema::create('consignment_usage_items', function (Blueprint $table) {

            $table->id();

            $table->foreignId('consignment_usage_id')
                ->constrained('consignment_usages')
                ->restrictOnDelete();

            $table->foreignId('consignment_contract_item_id')
                ->constrained(
                    'consignment_contract_items',
                    'id',
                    'cc_usage_items_contract_item_fk'
                )
                ->restrictOnDelete();

            $table->decimal('quantity', 18, 4);

            $table->timestamps();

            $table->unique(
                [
                    'consignment_usage_id',
                    'consignment_contract_item_id',
                ],
                'cc_usage_item_unique'
            );
        });
    }

    public function down(): void
    {
        /*
        |--------------------------------------------------------------------------
        | HAPUS TABEL BARU SECARA BERURUTAN
        |--------------------------------------------------------------------------
        |
        | Tidak menghapus tabel consignment lama,
        | inventory, warehouse, label atau DO.
        |
        */

        Schema::dropIfExists('consignment_usage_items');

        Schema::dropIfExists('consignment_usages');

        Schema::dropIfExists('consignment_shipments');

        Schema::dropIfExists('consignment_contract_items');

        Schema::dropIfExists('consignment_contracts');
    }
};