<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $jurusanId = DB::table('jurusan')->whereIn('kode_jurusan', ['TKJ', 'TJKT'])->orWhere('nama_jurusan', 'like', '%Teknik Komputer%')->value('id');
        if (!$jurusanId) return;
        $names = ['Penerapan Keselamatan Kerja dan Prosedur (K3LH)', 'Perencanaan dan Desain Topologi Jaringan', 'Instalasi dan Pengelolaan Jaringan Komputer', 'Instalasi dan Administrasi Perangkat Lunak', 'Kemampuan Perakit dan Perbaikan Perangkat Keras'];
        foreach ($names as $i => $name) DB::table('jurnal_assessment_aspects')->updateOrInsert(['jurusan_id' => $jurusanId, 'jenis' => 'kompetensi', 'urutan' => $i + 1], ['nama_aspek' => $name, 'aktif' => true, 'updated_at' => now(), 'created_at' => now()]);
    }

    public function down(): void
    {
        $jurusanId = DB::table('jurusan')->whereIn('kode_jurusan', ['TKJ', 'TJKT'])->orWhere('nama_jurusan', 'like', '%Teknik Komputer%')->value('id');
        if ($jurusanId) DB::table('jurnal_assessment_aspects')->where('jurusan_id', $jurusanId)->where('jenis', 'kompetensi')->delete();
    }
};
