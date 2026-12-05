<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jadwal_sidangs')) {
            DB::table('jadwal_sidangs')->where('jenis', 'bimbingan')->delete();
        }
    }

    public function down(): void
    {
        // Data jadwal bimbingan lama sengaja dihapus karena sudah digantikan
        // oleh bimbingan_slots dan bimbingan_bookings.
    }
};
