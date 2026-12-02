<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nilai_sidangs', function (Blueprint $table) {
            $table->string('nama_kriteria_snapshot')->nullable()->after('kriteria_sidang_id');
            $table->unsignedInteger('bobot_snapshot')->nullable()->after('nama_kriteria_snapshot');
        });

        $criteria = DB::table('kriteria_sidangs')->get(['id', 'nama_kriteria', 'bobot'])->keyBy('id');
        DB::table('nilai_sidangs')->orderBy('id')->chunkById(500, function ($rows) use ($criteria) {
            foreach ($rows as $row) {
                $criterion = $criteria->get($row->kriteria_sidang_id);
                if ($criterion) {
                    DB::table('nilai_sidangs')->where('id', $row->id)->update([
                        'nama_kriteria_snapshot' => $criterion->nama_kriteria,
                        'bobot_snapshot' => $criterion->bobot,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('nilai_sidangs', function (Blueprint $table) {
            $table->dropColumn(['nama_kriteria_snapshot', 'bobot_snapshot']);
        });
    }
};
