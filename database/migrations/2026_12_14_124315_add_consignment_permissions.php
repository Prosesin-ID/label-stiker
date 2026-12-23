<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            [
                'slug' => 'consignment.view',
                'name' => 'Lihat Saldo dan Laporan Consignment',
            ],
            [
                'slug' => 'consignment.manage',
                'name' => 'Kelola Consignment',
            ],
            [
                'slug' => 'consignment.stock_in',
                'name' => 'Input Stock Masuk Consignment',
            ],
            [
                'slug' => 'consignment.stock_out',
                'name' => 'Input Stock Keluar Consignment',
            ],
        ];

        foreach ($permissions as $permission) {
            if (
                !DB::table('permissions')
                    ->where('slug', $permission['slug'])
                    ->exists()
            ) {
                DB::table('permissions')->insert([
                    'slug' => $permission['slug'],
                    'name' => $permission['name'],
                    'module' => 'Consignment',
                    'portal' => 'backoffice',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        /*
         * Permission dipertahankan untuk menghindari
         * hilangnya konfigurasi hak akses pengguna.
         */
    }
};