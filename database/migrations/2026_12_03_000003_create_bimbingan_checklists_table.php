<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bimbingan_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_period_id')->constrained('pkl_periods')->restrictOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('pembimbing_id')->constrained('pembimbings')->restrictOnDelete();
            $table->json('items');
            $table->foreignId('diperbarui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['pkl_period_id', 'siswa_id'], 'bim_check_period_siswa_uq');
            $table->index(['pembimbing_id', 'pkl_period_id'], 'bim_check_guru_period_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bimbingan_checklists');
    }
};
