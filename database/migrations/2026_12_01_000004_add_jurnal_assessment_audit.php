<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jurnal_scores') && !Schema::hasColumn('jurnal_scores', 'catatan')) {
            Schema::table('jurnal_scores', function (Blueprint $table) {
                $table->text('catatan')->nullable()->after('nilai');
                $table->foreignId('diinput_oleh')->nullable()->after('catatan')->constrained('users')->nullOnDelete();
                $table->foreignId('diubah_oleh')->nullable()->after('diinput_oleh')->constrained('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('jurnal_score_audits')) {
            Schema::create('jurnal_score_audits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jurnal_score_id')->constrained('jurnal_scores')->cascadeOnDelete();
                $table->foreignId('pkl_period_id')->constrained('pkl_periods')->restrictOnDelete();
                $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
                $table->foreignId('pembimbing_id')->nullable()->constrained('pembimbings')->nullOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('aksi', 40);
                $table->json('sebelum')->nullable();
                $table->json('sesudah')->nullable();
                $table->text('alasan')->nullable();
                $table->timestamps();
                $table->index(['pkl_period_id', 'siswa_id', 'created_at'], 'jurnal_audit_period_siswa_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_score_audits');
        if (Schema::hasTable('jurnal_scores')) {
            Schema::table('jurnal_scores', function (Blueprint $table) {
                foreach (['diubah_oleh', 'diinput_oleh'] as $column) {
                    if (Schema::hasColumn('jurnal_scores', $column)) {
                        $table->dropForeign([$column]);
                        $table->dropColumn($column);
                    }
                }
                if (Schema::hasColumn('jurnal_scores', 'catatan')) $table->dropColumn('catatan');
            });
        }
    }
};
