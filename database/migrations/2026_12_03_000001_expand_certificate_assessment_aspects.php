<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sertifikat_aspeks')) {
            return;
        }

        $jurusanIds = DB::table('jurusan')->pluck('id');
        $dkvId = DB::table('jurusan')
            ->where('nama_jurusan', 'like', '%Desain Komunikasi Visual%')
            ->value('id');

        if ($dkvId) {
            $dkvNames = [
                1 => 'Kompetensi Desain dan Kreativitas',
                2 => 'Kompetensi Produksi dan Teknis DKV',
                3 => 'Komunikasi dan Pelayanan Kerja',
                4 => 'Sikap Kerja dan Profesionalisme',
                5 => 'K3LH (Keselamatan, Kesehatan Kerja, dan Lingkungan Hidup)',
            ];

            foreach ($dkvNames as $urutan => $nama) {
                DB::table('sertifikat_aspeks')
                    ->where('jurusan_id', $dkvId)
                    ->where('urutan', $urutan)
                    ->update(['nama_aspek' => $nama]);
            }
        }

        foreach ($jurusanIds as $jurusanId) {
            foreach ([
                6 => 'Disiplin Waktu dan Etos Kerja',
                7 => 'Inisiatif, Kerjasama dan Tanggung Jawab',
                8 => 'Sidang PKL',
            ] as $urutan => $nama) {
                $exists = DB::table('sertifikat_aspeks')
                    ->where('jurusan_id', $jurusanId)
                    ->where('urutan', $urutan)
                    ->exists();

                if (!$exists) {
                    DB::table('sertifikat_aspeks')->insert([
                        'jurusan_id' => $jurusanId,
                        'nama_aspek' => $nama,
                        'urutan' => $urutan,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('sertifikat_aspeks')) {
            return;
        }

        DB::table('sertifikat_aspeks')
            ->whereIn('urutan', [6, 7, 8])
            ->delete();
    }
};
