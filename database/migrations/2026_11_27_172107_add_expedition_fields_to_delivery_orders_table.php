<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | INTEGRASI EKSPEDISI DENGAN DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function up(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {

            /*
            |--------------------------------------------------------------------------
            | RELASI MASTER EKSPEDISI
            |--------------------------------------------------------------------------
            */

            $table->foreignId('expedition_id')
                ->nullable()
                ->after('ship_via')
                ->constrained('expeditions')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | SNAPSHOT NAMA PERUSAHAAN EKSPEDISI
            |--------------------------------------------------------------------------
            |
            | Menjaga nama perusahaan pada histori Delivery Order,
            | meskipun nama pada Master Ekspedisi berubah.
            |
            */

            $table->string('expedition_name', 150)
                ->nullable()
                ->after('expedition_id');
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ROLLBACK MIGRATION
    |--------------------------------------------------------------------------
    */

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {

            $table->dropForeign(['expedition_id']);

            $table->dropColumn([
                'expedition_id',
                'expedition_name',
            ]);
        });
    }
};