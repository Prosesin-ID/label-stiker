<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (
            !DB::table('permissions')
                ->where('slug', 'consignment_branch.manage')
                ->exists()
        ) {
            DB::table('permissions')->insert([
                'slug' => 'consignment_branch.manage',
                'name' => 'Kelola Consignment Cabang',
                'module' => 'Consignment Cabang',
                'portal' => 'backoffice',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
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