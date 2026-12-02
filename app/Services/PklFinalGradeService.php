<?php

namespace App\Services;

use App\Models\GradingConfiguration;
use App\Models\JurnalScore;
use App\Models\JurnalAssessmentAspect;
use App\Models\JurnalAspectScore;
use App\Models\KriteriaSidang;
use App\Models\NilaiSidang;
use App\Models\PklPeriod;
use App\Models\SidangAuditLog;
use App\Models\SidangResult;
use App\Models\SertifikatSidang;
use App\Models\SertifikatPenilaian;
use App\Models\SertifikatAspek;
use App\Models\Siswa;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PklFinalGradeService
{
    public const STATUS_INCOMPLETE = 'tidak_lengkap';

    public const STATUS_COMPLETE = 'lengkap';

    public const STATUS_FINAL = 'final';

    public function __construct(private SidangAssessmentCalculator $sidangCalculator)
    {
    }

    public function activePeriod(): PklPeriod
    {
        return PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->firstOrFail();
    }

    /**
     * Ambil nilai jurnal September/Oktober/November serta rata-ratanya (NJ).
     * NJ hanya dihitung bila ketiga bulan sudah terisi, sesuai rumus:
     * NJ = (September + Oktober + November) / 3.
     */
    public function jurnalComponents(Siswa $siswa, PklPeriod $period): array
    {
        $scores = JurnalScore::where('pkl_period_id', $period->id)
            ->where('siswa_id', $siswa->id)
            ->where('tahun', 2026)
            ->whereIn('bulan', [9, 10, 11])
            ->where('status', 'final')
            ->get()
            ->keyBy('bulan');

        $september = $scores->get(9)?->nilai !== null ? (float) $scores->get(9)->nilai : null;
        $oktober = $scores->get(10)?->nilai !== null ? (float) $scores->get(10)->nilai : null;
        $november = $scores->get(11)?->nilai !== null ? (float) $scores->get(11)->nilai : null;
        $complete = $september !== null && $oktober !== null && $november !== null;

        return [
            'september' => $september,
            'oktober' => $oktober,
            'november' => $november,
            'rata_rata_jurnal' => $complete ? $this->averageJurnal($september, $oktober, $november) : null,
            'complete' => $complete,
        ];
    }

    public function averageJurnal(float $september, float $oktober, float $november): float
    {
        return round(($september + $oktober + $november) / 3, 2);
    }

    /**
     * Nilai sidang (NS) diambil dari sistem penilaian sidang yang sudah ada
     * (SidangAssessmentCalculator + NilaiSidang) tanpa duplikasi aspek/kriteria.
     */
    public function sidangComponent(Siswa $siswa): array
    {
        $totalKriteria = KriteriaSidang::count();
        $nilai = NilaiSidang::where('siswa_id', $siswa->id)->get();
        $nilaiSidang = $this->sidangCalculator->calculate($nilai);
        $complete = $totalKriteria > 0 && $nilai->count() >= $totalKriteria && $nilaiSidang !== null;

        return [
            'nilai_sidang' => $nilaiSidang,
            'kriteria_dinilai' => $nilai->count(),
            'total_kriteria' => $totalKriteria,
            'complete' => $complete,
        ];
    }

    /**
     * Susunan nilai pada lembar sertifikat. Semua baris bersumber dari nilai
     * aspek jurnal September-Oktober-November atau nilai sidang existing.
     */
    public function certificateAssessmentRows(Siswa $siswa, PklPeriod $period, ?float $nilaiSidang = null): array
    {
        $siswa->loadMissing('kelas');
        $certificateAspects = SertifikatAspek::where('jurusan_id', $siswa->kelas?->jurusan_id)
            ->orderBy('urutan')->orderBy('id')->get();
        $journalAspects = JurnalAssessmentAspect::where('aktif', true)
            ->where('jenis', 'kompetensi')
            ->where('jurusan_id', $siswa->kelas?->jurusan_id)
            ->orderBy('urutan')->orderBy('id')->get();
        $commonAspects = JurnalAssessmentAspect::where('aktif', true)
            ->where('jenis', 'sikap')
            ->orderBy('urutan')->orderBy('id')->get()
            ->keyBy(fn ($aspect) => $this->normaliseAspectName($aspect->nama_aspek));
        $scores = JurnalAspectScore::where('pkl_period_id', $period->id)
            ->where('siswa_id', $siswa->id)
            ->where('tahun', 2026)
            ->whereIn('bulan', [9, 10, 11])
            ->where('status', 'final')
            ->get()
            ->groupBy('jurnal_assessment_aspect_id');

        $averageAspect = function ($aspect) use ($scores): ?float {
            $values = collect([9, 10, 11])->map(function ($month) use ($aspect, $scores) {
                return $scores->get($aspect->id, collect())->firstWhere('bulan', $month)?->nilai;
            });

            return $values->contains(fn ($value) => $value === null)
                ? null
                : round($values->map(fn ($value) => (float) $value)->avg(), 2);
        };
        $averageGroup = function (array $names) use ($commonAspects, $averageAspect): ?float {
            $values = collect($names)
                ->map(fn ($name) => $commonAspects->get($this->normaliseAspectName($name)))
                ->filter()
                ->map(fn ($aspect) => $averageAspect($aspect));

            return $values->isEmpty() || $values->contains(fn ($value) => $value === null)
                ? null
                : round($values->avg(), 2);
        };

        $sourceValues = $journalAspects->take(5)->values()->map(fn ($aspect) => $averageAspect($aspect))->all();
        $sourceValues[5] = $averageGroup(['Disiplin waktu', 'Etos Kerja']);
        $sourceValues[6] = $averageGroup(['Inisiatif', 'Kerjasama', 'Tanggungjawab', 'Tanggung jawab']);
        $sourceValues[7] = $nilaiSidang;

        $rows = $certificateAspects->values()->map(function ($aspect, $index) use ($sourceValues) {
            $nilai = $sourceValues[$index] ?? null;

            return [
                'id' => $aspect->id,
                'aspek' => $aspect->nama_aspek,
                'nilai' => $nilai,
                'predikat' => $nilai !== null ? $this->predicate((float) $nilai) : null,
                'sumber' => $index === 7 ? 'Nilai Sidang (NS)' : 'Rata-rata Jurnal September–November',
            ];
        });

        return [
            'rows' => $rows,
            'complete' => $rows->count() === 8 && $rows->every(fn ($row) => $row['nilai'] !== null),
        ];
    }

    private function normaliseAspectName(string $name): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim($name), 'UTF-8'));
    }

    /**
     * NA = (NJ x BobotJurnal) + (NS x BobotSidang), bobot digunakan dalam format desimal.
     */
    public function calculateFinal(float $nj, float $ns, float $bobotJurnalPersen, float $bobotSidangPersen): float
    {
        $bobotJurnal = $bobotJurnalPersen / 100;
        $bobotSidang = $bobotSidangPersen / 100;

        return round(($nj * $bobotJurnal) + ($ns * $bobotSidang), 2);
    }

    public function predicate(float $value): string
    {
        return $this->sidangCalculator->predicate($value);
    }

    /**
     * Logika murni evaluasi kelengkapan dan rumus NA, terpisah dari query database
     * supaya mudah diuji dengan unit test tanpa koneksi database.
     */
    public function evaluate(
        ?float $september,
        ?float $oktober,
        ?float $november,
        ?float $nilaiSidang,
        bool $sidangComplete,
        float $bobotJurnalPersen,
        float $bobotSidangPersen
    ): array {
        $jurnalComplete = $september !== null && $oktober !== null && $november !== null;
        $rataRataJurnal = $jurnalComplete ? $this->averageJurnal($september, $oktober, $november) : null;
        $complete = $jurnalComplete && $sidangComplete && $nilaiSidang !== null;
        $nilaiAkhir = $complete
            ? $this->calculateFinal($rataRataJurnal, $nilaiSidang, $bobotJurnalPersen, $bobotSidangPersen)
            : null;

        return [
            'september' => $september,
            'oktober' => $oktober,
            'november' => $november,
            'rata_rata_jurnal' => $rataRataJurnal,
            'nilai_sidang' => $nilaiSidang,
            'bobot_jurnal' => $bobotJurnalPersen,
            'bobot_sidang' => $bobotSidangPersen,
            'nilai_akhir' => $nilaiAkhir,
            'predikat' => $nilaiAkhir !== null ? $this->predicate($nilaiAkhir) : null,
            'status' => $complete ? self::STATUS_COMPLETE : self::STATUS_INCOMPLETE,
        ];
    }

    /**
     * Hitung nilai akhir tanpa menyimpan apa pun, untuk fitur preview perhitungan admin.
     */
    public function preview(Siswa $siswa, PklPeriod $period, float $bobotJurnalPersen, float $bobotSidangPersen): array
    {
        $jurnal = $this->jurnalComponents($siswa, $period);
        $sidang = $this->sidangComponent($siswa);

        $evaluated = $this->evaluate(
            $jurnal['september'],
            $jurnal['oktober'],
            $jurnal['november'],
            $sidang['nilai_sidang'],
            $sidang['complete'],
            $bobotJurnalPersen,
            $bobotSidangPersen
        );
        $certificate = $this->certificateAssessmentRows($siswa, $period, $sidang['nilai_sidang']);
        if ($evaluated['status'] === self::STATUS_COMPLETE && !$certificate['complete']) {
            $evaluated['status'] = self::STATUS_INCOMPLETE;
            $evaluated['nilai_akhir'] = null;
        }

        return array_merge($evaluated, [
            'siswa_id' => $siswa->id,
            'nis' => $siswa->nis,
            'nama_siswa' => $siswa->nama_siswa,
            'kriteria_dinilai' => $sidang['kriteria_dinilai'],
            'total_kriteria' => $sidang['total_kriteria'],
            'certificate_aspects' => $certificate['rows']->values()->all(),
            'certificate_aspects_complete' => $certificate['complete'],
        ]);
    }

    /**
     * Hitung ulang dan simpan nilai akhir satu siswa. Hasil yang sudah berstatus final
     * (difinalisasi admin) tidak pernah ditimpa, sehingga perubahan bobot tidak mengubah
     * nilai periode yang sudah difinalisasi.
     */
    public function recalculate(Siswa $siswa, PklPeriod $period, GradingConfiguration $config, int $actorId): SidangResult
    {
        return DB::transaction(function () use ($siswa, $period, $config, $actorId) {
            $existing = SidangResult::where('pkl_period_id', $period->id)
                ->where('siswa_id', $siswa->id)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status === self::STATUS_FINAL) {
                return $existing;
            }

            $preview = $this->preview($siswa, $period, (float) $config->bobot_jurnal, (float) $config->bobot_sidang);
            $before = $existing ? $existing->toArray() : null;

            $result = SidangResult::updateOrCreate(
                ['pkl_period_id' => $period->id, 'siswa_id' => $siswa->id],
                [
                    'grading_configuration_id' => $config->id,
                    'rata_rata_jurnal' => $preview['rata_rata_jurnal'],
                    'nilai_sidang' => $preview['nilai_sidang'],
                    'bobot_jurnal' => $config->bobot_jurnal,
                    'bobot_sidang' => $config->bobot_sidang,
                    'nilai_akhir' => $preview['nilai_akhir'],
                    'status' => $preview['status'],
                    'snapshot' => $preview,
                ]
            );

            SidangAuditLog::create([
                'pkl_period_id' => $period->id,
                'sidang_result_id' => $result->id,
                'actor_id' => $actorId,
                'aksi' => 'hitung_nilai_akhir',
                'sebelum' => $before,
                'sesudah' => $result->toArray(),
                'alasan' => null,
            ]);

            return $result;
        });
    }

    public function recalculateAll(PklPeriod $period, GradingConfiguration $config, int $actorId): int
    {
        $count = 0;
        Siswa::orderBy('id')->chunk(100, function ($students) use ($period, $config, $actorId, &$count) {
            foreach ($students as $siswa) {
                $this->recalculate($siswa, $period, $config, $actorId);
                $count++;
            }
        });

        return $count;
    }

    /**
     * Finalisasi nilai akhir seorang siswa. Hanya bisa dilakukan jika seluruh komponen lengkap.
     * Setelah final, hasil terkunci dari perhitungan ulang akibat perubahan bobot.
     */
    public function finalize(Siswa $siswa, PklPeriod $period, int $actorId, ?string $reason = null): SidangResult
    {
        return DB::transaction(function () use ($siswa, $period, $actorId, $reason) {
            $result = SidangResult::where('pkl_period_id', $period->id)
                ->where('siswa_id', $siswa->id)
                ->lockForUpdate()
                ->first();

            if (!$result || $result->status !== self::STATUS_COMPLETE) {
                throw ValidationException::withMessages(['status' => 'Nilai akhir belum lengkap dan tidak dapat difinalisasi.']);
            }

            $certificate = $this->certificateAssessmentRows($siswa, $period, (float) $result->nilai_sidang);
            if (!$certificate['complete']) {
                throw ValidationException::withMessages([
                    'aspek' => 'Nilai aspek jurnal bulanan dan nilai sidang harus lengkap sebelum nilai akhir difinalisasi.',
                ]);
            }

            $before = $result->toArray();
            $result->update([
                'status' => self::STATUS_FINAL,
                'difinalisasi_at' => now(),
                'difinalisasi_oleh' => $actorId,
            ]);

            foreach ($certificate['rows'] as $row) {
                SertifikatPenilaian::updateOrCreate(
                    ['siswa_id' => $siswa->id, 'sertifikat_aspek_id' => $row['id']],
                    ['nilai' => $row['nilai'], 'predikat' => $row['predikat']]
                );
            }

            // Sertifikat pelaksanaan langsung memakai Nilai Akhir PKL yang telah
            // dikunci, bukan lagi hanya hasil penilaian sidang.
            $sertifikat = SertifikatSidang::firstOrNew(['siswa_id' => $siswa->id]);
            $sertifikat->fill([
                'nomor_sertifikat' => $sertifikat->nomor_sertifikat
                    ?: 'SPKL/' . $siswa->nis . '/' . now()->format('Y'),
                'nilai_akhir' => $result->nilai_akhir,
                'predikat' => $this->predicate((float) $result->nilai_akhir),
                'generated_at' => now(),
                'generated_by' => $actorId,
            ])->save();

            SidangAuditLog::create([
                'pkl_period_id' => $period->id,
                'sidang_result_id' => $result->id,
                'actor_id' => $actorId,
                'aksi' => 'finalisasi_nilai_akhir',
                'sebelum' => $before,
                'sesudah' => $result->toArray(),
                'alasan' => $reason,
            ]);

            return $result;
        });
    }
}
