<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal_assessment_aspects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurusan_id')->nullable()->constrained('jurusan')->nullOnDelete();
            $table->string('jenis', 20);
            $table->string('nama_aspek', 255);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->index(['jurusan_id', 'jenis', 'aktif'], 'jurnal_aspect_scope_idx');
        });

        Schema::create('jurnal_aspect_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_period_id')->constrained('pkl_periods')->restrictOnDelete();
            $table->foreignId('jurnal_assessment_aspect_id')->constrained('jurnal_assessment_aspects')->restrictOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->foreignId('pembimbing_id')->constrained('pembimbings')->restrictOnDelete();
            $table->decimal('nilai', 5, 2)->nullable();
            $table->text('catatan')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('diinput_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('difinalisasi_at')->nullable();
            $table->foreignId('difinalisasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['pkl_period_id', 'jurnal_assessment_aspect_id', 'siswa_id'], 'jurnal_aspect_score_unique');
            $table->index(['pkl_period_id', 'siswa_id', 'status'], 'jurnal_aspect_score_lookup_idx');
        });

        $kompetensi = [
            'DKV' => ['Kompetensi Desain dan Kreativitas', 'Kompetensi Produksi dan Teknis DKV', 'Komunikasi dan Pelayanan Kerja', 'Sikap Kerja dan Profesionalisme', 'K3LH (Keselamatan, Kesehatan Kerja, dan Lingkungan Hidup)'],
            'TKR' => ['Penerapan Keselamatan Kerja dan Prosedur (K3LH)', 'Tune Up / Service berkala mesin bensin karburator dan EFI', 'Overhaul dan perbaikan engine mesin karburator dan EFI', 'Perbaikan sistem kelistrikan', 'Pemeliharaan chasis dan suspensi'],
            'TKJ' => ['Penerapan Keselamatan Kerja dan Prosedur (K3LH)', 'Perencanaan dan Desain Topologi Jaringan', 'Instalasi dan Pengelolaan Jaringan Komputer', 'Instalasi dan Administrasi Perangkat Lunak', 'Kemampuan Perakit dan Perbaikan Perangkat Keras'],
            'MPLB' => ['Pengelolaan Administrasi Perkantoran', 'Pengoperasian Aplikasi Perkantoran', 'Komunikasi dan Pelayanan Bisnis', 'Sikap Kerja dan Profesionalisme', 'K3LH (Keselamatan, Kesehatan Kerja, dan Lingkungan Hidup)'],
        ];
        $sikap = ['Disiplin waktu', 'Etos Kerja', 'Inisiatif', 'Kerjasama', 'Tanggungjawab'];
        foreach ($kompetensi as $kode => $names) {
            $jurusanId = DB::table('jurusan')->where('kode_jurusan', $kode)->orWhere('nama_jurusan', 'like', "%{$kode}%")->value('id');
            if (!$jurusanId) continue;
            foreach ($names as $i => $name) DB::table('jurnal_assessment_aspects')->insertOrIgnore(['jurusan_id' => $jurusanId, 'jenis' => 'kompetensi', 'nama_aspek' => $name, 'urutan' => $i + 1, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach ($sikap as $i => $name) DB::table('jurnal_assessment_aspects')->insertOrIgnore(['jurusan_id' => null, 'jenis' => 'sikap', 'nama_aspek' => $name, 'urutan' => $i + 1, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_aspect_scores');
        Schema::dropIfExists('jurnal_assessment_aspects');
    }
};
