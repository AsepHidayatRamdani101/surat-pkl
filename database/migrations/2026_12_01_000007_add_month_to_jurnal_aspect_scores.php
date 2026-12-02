<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('jurnal_aspect_scores', 'bulan')) {
            Schema::table('jurnal_aspect_scores', function (Blueprint $table) {
                $table->unsignedTinyInteger('bulan')->default(9)->after('siswa_id');
                $table->unsignedSmallInteger('tahun')->default(2026)->after('bulan');
            });
        }
        Schema::table('jurnal_aspect_scores', function (Blueprint $table) {
            $table->dropUnique('jurnal_aspect_score_unique');
            $table->unique(['pkl_period_id', 'jurnal_assessment_aspect_id', 'siswa_id', 'bulan', 'tahun'], 'jurnal_aspect_score_month_unique');
            $table->index(['pkl_period_id', 'siswa_id', 'bulan', 'tahun'], 'jurnal_aspect_month_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::table('jurnal_aspect_scores', function (Blueprint $table) {
            $table->dropUnique('jurnal_aspect_score_month_unique');
            $table->dropIndex('jurnal_aspect_month_lookup_idx');
            $table->unique(['pkl_period_id', 'jurnal_assessment_aspect_id', 'siswa_id'], 'jurnal_aspect_score_unique');
            $table->dropColumn(['bulan', 'tahun']);
        });
    }
};
