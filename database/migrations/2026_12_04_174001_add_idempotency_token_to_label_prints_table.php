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
            'label_prints',
            function (Blueprint $table) {

                /*
                |--------------------------------------------------------------------------
                | IDEMPOTENCY TOKEN
                |--------------------------------------------------------------------------
                |
                | Identitas unik setiap transaksi pembuatan label.
                |
                | Nullable agar seluruh data label sebelumnya
                | tetap dapat digunakan tanpa perubahan.
                |
                |--------------------------------------------------------------------------
                */

                $table->uuid('idempotency_token')
                    ->nullable();

                /*
                |--------------------------------------------------------------------------
                | PENGAMAN TRANSAKSI GANDA
                |--------------------------------------------------------------------------
                |
                | Token yang sama tidak boleh digunakan
                | untuk membuat dua record Label Print.
                |
                | Pengamanan berlaku pada tingkat database.
                |
                |--------------------------------------------------------------------------
                */

                $table->unique(
                    'idempotency_token',
                    'label_prints_idempotency_token_unique'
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
            'label_prints',
            function (Blueprint $table) {

                $table->dropUnique(
                    'label_prints_idempotency_token_unique'
                );

                $table->dropColumn(
                    'idempotency_token'
                );

            }
        );
    }
};