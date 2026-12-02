<?php

namespace App\Services;

use App\Models\GradingConfiguration;
use App\Models\PklPeriod;
use App\Models\SidangAuditLog;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradingConfigurationService
{
    public function active(PklPeriod $period): ?GradingConfiguration
    {
        return GradingConfiguration::where('pkl_period_id', $period->id)->where('aktif', true)->first();
    }

    public function history(PklPeriod $period)
    {
        return GradingConfiguration::where('pkl_period_id', $period->id)->orderByDesc('versi')->get();
    }

    /**
     * Logika murni validasi bobot (tanpa dependensi facade/container) sehingga mudah
     * diuji dengan unit test biasa. Mengembalikan array pesan error, kosong jika valid.
     * Total bobot_jurnal + bobot_sidang harus 100%, dengan toleransi kecil pembulatan desimal.
     */
    public function validateWeights(float $bobotJurnal, float $bobotSidang): array
    {
        $errors = [];

        if ($bobotJurnal < 0 || $bobotJurnal > 100 || $bobotSidang < 0 || $bobotSidang > 100) {
            $errors['bobot_jurnal'] = 'Bobot harus berada di antara 0 dan 100.';

            return $errors;
        }

        if (abs(($bobotJurnal + $bobotSidang) - 100) > 0.01) {
            $errors['bobot_jurnal'] = 'Total bobot jurnal dan bobot sidang harus 100%.';
        }

        return $errors;
    }

    /**
     * Lempar ValidationException jika bobot tidak valid. Dipakai pada alur yang sudah
     * berjalan di dalam konteks aplikasi Laravel (controller/service), bukan unit test murni.
     */
    public function assertValidWeights(float $bobotJurnal, float $bobotSidang): void
    {
        $errors = $this->validateWeights($bobotJurnal, $bobotSidang);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Simpan bobot baru sebagai versi berikutnya pada periode. Versi lama tidak diubah/dihapus
     * sehingga sidang_results yang sudah difinalisasi tidak pernah terpengaruh.
     */
    public function save(PklPeriod $period, float $bobotJurnal, float $bobotSidang, int $actorId): GradingConfiguration
    {
        $this->assertValidWeights($bobotJurnal, $bobotSidang);

        return DB::transaction(function () use ($period, $bobotJurnal, $bobotSidang, $actorId) {
            $previous = GradingConfiguration::where('pkl_period_id', $period->id)->where('aktif', true)->lockForUpdate()->first();
            $nextVersion = (int) (GradingConfiguration::where('pkl_period_id', $period->id)->max('versi') ?? 0) + 1;

            if ($previous) {
                $previous->update(['aktif' => false]);
            }

            $config = GradingConfiguration::create([
                'pkl_period_id' => $period->id,
                'versi' => $nextVersion,
                'bobot_jurnal' => $bobotJurnal,
                'bobot_sidang' => $bobotSidang,
                'aktif' => true,
                'berlaku_mulai' => now(),
                'dibuat_oleh' => $actorId,
            ]);

            SidangAuditLog::create([
                'pkl_period_id' => $period->id,
                'actor_id' => $actorId,
                'aksi' => 'ubah_bobot_penilaian',
                'sebelum' => $previous ? Arr::only($previous->toArray(), ['versi', 'bobot_jurnal', 'bobot_sidang']) : null,
                'sesudah' => Arr::only($config->toArray(), ['versi', 'bobot_jurnal', 'bobot_sidang']),
                'alasan' => 'Konfigurasi bobot nilai akhir PKL diperbarui.',
            ]);

            return $config;
        });
    }
}
