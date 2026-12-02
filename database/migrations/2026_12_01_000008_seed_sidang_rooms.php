<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['RPS TKJ', 'Bengkel TKR', 'Lab DKV', 'Lab MP', 'GOR SMKN 8 Garut'] as $name) {
            DB::table('ruangan_sidangs')->updateOrInsert(['nama_ruangan' => $name], ['updated_at' => now(), 'created_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('ruangan_sidangs')->whereIn('nama_ruangan', ['RPS TKJ', 'Bengkel TKR', 'Lab DKV', 'Lab MP', 'GOR SMKN 8 Garut'])->delete();
    }
};
