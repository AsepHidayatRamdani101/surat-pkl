<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jadwal_sidangs') && Schema::hasColumn('jadwal_sidangs', 'jeda_menit')) {
            DB::table('jadwal_sidangs')
                ->where('jenis', 'sidang')
                ->where('status', '!=', 'dibatalkan')
                ->update(['jeda_menit' => 5]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('jadwal_sidangs') && Schema::hasColumn('jadwal_sidangs', 'jeda_menit')) {
            DB::table('jadwal_sidangs')
                ->where('jenis', 'sidang')
                ->where('status', '!=', 'dibatalkan')
                ->update(['jeda_menit' => 30]);
        }
    }
};
