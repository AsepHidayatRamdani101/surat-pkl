<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pkl_periods') || DB::table('pkl_periods')->where('status', 'aktif')->exists()) {
            return;
        }

        DB::table('pkl_periods')->updateOrInsert(
            ['kode' => 'PKL-2026-2027'],
            [
                'nama' => 'PKL Tahun Pelajaran 2026/2027',
                'mulai' => '2026-07-01',
                'selesai' => '2027-06-30',
                'status' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        // Periode operasional tidak dihapus saat rollback agar data penilaian
        // dan bimbingan yang telah terhubung tidak kehilangan induknya.
    }
};
