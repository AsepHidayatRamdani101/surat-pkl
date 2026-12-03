<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_period_id')->constrained('pkl_periods')->restrictOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->json('data');
            $table->string('status', 20)->default('pending');
            $table->timestamp('dikirim_at')->nullable();
            $table->timestamp('disetujui_at')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_guru')->nullable();
            $table->timestamps();
            $table->unique(['pkl_period_id', 'siswa_id', 'bulan', 'tahun'], 'jurnal_submit_period_month_uq');
            $table->index(['pkl_period_id', 'status'], 'jurnal_submit_period_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_submissions');
    }
};
