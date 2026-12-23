<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consignment_forecasts', function (Blueprint $table) {

            $table->id();

            $table->foreignId('customer_id')
                ->constrained('business_partners')
                ->restrictOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | PERIODE FORECAST
            |--------------------------------------------------------------------------
            |
            | Periode disimpan sebagai tanggal pertama
            | pada bulan yang bersangkutan.
            |
            */

            $table->date('period_month');

            /*
            |--------------------------------------------------------------------------
            | FORECAST AWAL
            |--------------------------------------------------------------------------
            |
            | Nilai forecast asli tetap dipertahankan
            | sebagai acuan perbandingan pemakaian aktual.
            |
            */

            $table->decimal(
                'forecast_quantity',
                18,
                4
            );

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

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | CEGAH DUPLIKASI FORECAST
            |--------------------------------------------------------------------------
            */

            $table->unique(
                [
                    'customer_id',
                    'product_id',
                    'period_month',
                ],
                'consignment_forecast_unique'
            );

            $table->index('period_month');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consignment_forecasts');
    }
};