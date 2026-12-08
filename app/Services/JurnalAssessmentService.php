<?php

namespace App\Services;

use App\Models\JurnalScore;
use App\Models\JurnalAssessmentAspect;
use App\Models\JurnalAspectScore;
use App\Models\JurnalScoreAudit;
use App\Models\JurnalSubmission;
use App\Models\PklPeriod;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JurnalAssessmentService
{
    public const MONTHS = [9 => 'September', 10 => 'Oktober', 11 => 'November'];

    public function activePeriod(): PklPeriod
    {
        return PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->firstOrFail();
    }

    public function scoresFor(Siswa $siswa, int $pembimbingId, PklPeriod $period, bool $lock = false)
    {
        $query = JurnalScore::where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->whereIn('bulan', array_keys(self::MONTHS))->where('tahun', 2026)->orderBy('bulan');
        $scores = $lock ? $query->lockForUpdate()->get() : $query->get();
        return collect(self::MONTHS)->mapWithKeys(function ($label, $month) use ($scores, $period, $siswa, $pembimbingId) {
            return [$month => $scores->firstWhere('bulan', $month) ?: new JurnalScore(['pkl_period_id' => $period->id, 'siswa_id' => $siswa->id, 'pembimbing_id' => $pembimbingId, 'bulan' => $month, 'tahun' => 2026, 'status' => 'draft'])];
        });
    }

    public function save(Siswa $siswa, int $pembimbingId, array $values, string $action, int $actorId, ?string $reason = null): array
    {
        return DB::transaction(function () use ($siswa, $pembimbingId, $values, $action, $actorId, $reason) {
            $period = $this->activePeriod();
            $scores = $this->scoresFor($siswa, $pembimbingId, $period, true);
            $finalizing = $action === 'finalize';
            $numeric = [];
            foreach (self::MONTHS as $month => $label) {
                $value = $values['nilai'][$month] ?? null;
                $score = $scores[$month];
                if ($value !== null && $value !== '') {
                    if (!is_numeric($value) || (float) $value < 0 || (float) $value > 100) throw ValidationException::withMessages(["nilai.{$month}" => "Nilai {$label} harus antara 0 dan 100."]);
                    $numeric[$month] = (float) $value;
                }
            }
            if ($finalizing && count($numeric) !== count(self::MONTHS)) throw ValidationException::withMessages(['nilai' => 'Semua nilai September, Oktober, dan November wajib diisi sebelum finalisasi.']);
            $result = [];
            foreach (self::MONTHS as $month => $label) {
                $score = $scores[$month];
                $before = $score->exists ? $this->snapshot($score) : null;
                $score->fill(['pkl_period_id' => $period->id, 'siswa_id' => $siswa->id, 'pembimbing_id' => $pembimbingId, 'bulan' => $month, 'tahun' => 2026, 'nilai' => ($values['nilai'][$month] ?? null) === '' ? null : ($values['nilai'][$month] ?? null), 'catatan' => $values['catatan'] ?? null, 'status' => $finalizing ? 'final' : 'draft', 'diinput_oleh' => $score->diinput_oleh ?: $actorId, 'diubah_oleh' => $actorId, 'difinalisasi_at' => $finalizing ? now() : null, 'difinalisasi_oleh' => $finalizing ? $actorId : null]);
                $score->save();
                JurnalScoreAudit::create(['jurnal_score_id' => $score->id, 'pkl_period_id' => $period->id, 'siswa_id' => $siswa->id, 'pembimbing_id' => $pembimbingId, 'actor_id' => $actorId, 'aksi' => $finalizing ? 'finalisasi' : 'simpan_draft', 'sebelum' => $before, 'sesudah' => $this->snapshot($score), 'alasan' => $reason]);
                $result[$month] = $score;
            }
            return $result;
        });
    }

    public function unlock(Siswa $siswa, int $actorId, string $reason, ?int $month = null): void
    {
        DB::transaction(function () use ($siswa, $actorId, $reason, $month) {
            $period = $this->activePeriod();
            $scores = JurnalScore::where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->where('tahun', 2026)->when($month, fn ($q) => $q->where('bulan', $month))->where('status', 'final')->lockForUpdate()->get();
            foreach ($scores as $score) {
                $before = $this->snapshot($score); $score->update(['status' => 'draft', 'difinalisasi_at' => null, 'difinalisasi_oleh' => null, 'diubah_oleh' => $actorId]);
                JurnalScoreAudit::create(['jurnal_score_id' => $score->id, 'pkl_period_id' => $period->id, 'siswa_id' => $siswa->id, 'pembimbing_id' => $score->pembimbing_id, 'actor_id' => $actorId, 'aksi' => 'buka_kunci', 'sebelum' => $before, 'sesudah' => $this->snapshot($score), 'alasan' => $reason]);
            }
            JurnalAspectScore::where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->when($month, fn ($q) => $q->where('bulan', $month))->where('status', 'final')->update(['status' => 'draft', 'difinalisasi_at' => null, 'difinalisasi_oleh' => null, 'diubah_oleh' => $actorId]);
        });
    }

    public function average($scores): ?float
    {
        $values = collect($scores)->pluck('nilai')->filter(fn ($value) => $value !== null)->map(fn ($value) => (float) $value);
        return $values->isEmpty() ? null : round($values->avg(), 2);
    }

    public function aspectsFor(Siswa $siswa)
    {
        $jurusanId = $siswa->kelas?->jurusan_id;
        return JurnalAssessmentAspect::where('aktif', true)->where(function ($q) use ($jurusanId) {
            $q->where('jenis', 'sikap')->orWhere(fn ($x) => $x->where('jenis', 'kompetensi')->where('jurusan_id', $jurusanId));
        })->orderBy('jenis')->orderBy('urutan')->get();
    }

    public function aspectScoresFor(Siswa $siswa, int $pembimbingId, PklPeriod $period, int $month, bool $lock = false)
    {
        $aspects = $this->aspectsFor($siswa);
        $query = JurnalAspectScore::where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->where('bulan', $month)->where('tahun', 2026)->whereIn('jurnal_assessment_aspect_id', $aspects->pluck('id'));
        $scores = ($lock ? $query->lockForUpdate() : $query)->get()->keyBy('jurnal_assessment_aspect_id');
        return $aspects->mapWithKeys(fn ($aspect) => [$aspect->id => $scores->get($aspect->id) ?: new JurnalAspectScore(['pkl_period_id' => $period->id, 'jurnal_assessment_aspect_id' => $aspect->id, 'siswa_id' => $siswa->id, 'bulan' => $month, 'tahun' => 2026, 'pembimbing_id' => $pembimbingId, 'status' => 'draft'])]);
    }

    public function saveAspects(Siswa $siswa, int $pembimbingId, array $values, string $action, int $actorId): void
    {
        DB::transaction(function () use ($siswa, $pembimbingId, $values, $action, $actorId) {
            $period = $this->activePeriod();
            $scores = $this->aspectScoresFor($siswa, $pembimbingId, $period, 9, true);
            $finalizing = $action === 'finalize';
            $filled = 0;
            foreach ($scores as $aspectId => $score) {
                $value = $values['aspek'][$aspectId] ?? null;
                if ($value !== null && $value !== '') {
                    if (!is_numeric($value) || (float) $value < 0 || (float) $value > 100) throw ValidationException::withMessages(["aspek.{$aspectId}" => 'Nilai aspek harus antara 0 dan 100.']);
                    $filled++;
                }
            }
            if ($finalizing && $filled !== $scores->count()) throw ValidationException::withMessages(['aspek' => 'Semua aspek kompetensi dan sikap wajib diisi sebelum finalisasi.']);
            foreach ($scores as $aspectId => $score) {
                $value = $values['aspek'][$aspectId] ?? null;
                $score->fill(['pkl_period_id' => $period->id, 'jurnal_assessment_aspect_id' => $aspectId, 'siswa_id' => $siswa->id, 'pembimbing_id' => $pembimbingId, 'nilai' => $value === '' ? null : $value, 'catatan' => $values['catatan_aspek'][$aspectId] ?? null, 'status' => $finalizing ? 'final' : 'draft', 'diinput_oleh' => $score->diinput_oleh ?: $actorId, 'diubah_oleh' => $actorId, 'difinalisasi_at' => $finalizing ? now() : null, 'difinalisasi_oleh' => $finalizing ? $actorId : null]);
                $score->save();
            }
        });
    }

    public function saveMonthlyAspects(Siswa $siswa, int $pembimbingId, int $month, array $values, string $action, int $actorId): void
    {
        if (!array_key_exists($month, self::MONTHS)) throw ValidationException::withMessages(['bulan' => 'Bulan jurnal tidak valid.']);
        DB::transaction(function () use ($siswa, $pembimbingId, $month, $values, $action, $actorId) {
            $period = $this->activePeriod();
            $scores = $this->aspectScoresFor($siswa, $pembimbingId, $period, $month, true);
            $monthly = JurnalScore::where('pkl_period_id', $period->id)
                ->where('siswa_id', $siswa->id)
                ->where('bulan', $month)
                ->where('tahun', 2026)
                ->lockForUpdate()
                ->first();
            if ($monthly?->status === 'final' || $scores->contains(fn ($score) => $score->status === 'final')) {
                throw ValidationException::withMessages([
                    'status' => 'Nilai jurnal bulan ini sudah final. Minta panitia membuka koreksi sebelum mengubahnya.',
                ]);
            }
            $finalizing = $action === 'finalize'; $filled = 0;
            foreach ($scores as $aspectId => $score) {
                $value = $values['aspek'][$aspectId] ?? null;
                if ($value !== null && $value !== '') {
                    if (!is_numeric($value) || (float) $value < 0 || (float) $value > 100) throw ValidationException::withMessages(["aspek.{$aspectId}" => 'Nilai aspek harus antara 0 dan 100.']);
                    $filled++;
                }
            }
            if ($finalizing && $filled !== $scores->count()) throw ValidationException::withMessages(['aspek' => 'Semua aspek pada bulan ini wajib diisi sebelum finalisasi.']);
            foreach ($scores as $aspectId => $score) {
                $score->fill(['pkl_period_id' => $period->id, 'jurnal_assessment_aspect_id' => $aspectId, 'siswa_id' => $siswa->id, 'bulan' => $month, 'tahun' => 2026, 'pembimbing_id' => $pembimbingId, 'nilai' => ($values['aspek'][$aspectId] ?? null) === '' ? null : ($values['aspek'][$aspectId] ?? null), 'catatan' => $values['catatan_aspek'][$aspectId] ?? null, 'status' => $finalizing ? 'final' : 'draft', 'diinput_oleh' => $score->diinput_oleh ?: $actorId, 'diubah_oleh' => $actorId, 'difinalisasi_at' => $finalizing ? now() : null, 'difinalisasi_oleh' => $finalizing ? $actorId : null]);
                $score->save();
            }
            $numeric = $scores->map->nilai->filter(fn ($v) => $v !== null)->map(fn ($v) => (float) $v);
            $monthly ??= new JurnalScore(['pkl_period_id' => $period->id, 'siswa_id' => $siswa->id, 'bulan' => $month, 'tahun' => 2026]);
            $monthly->fill(['pembimbing_id' => $pembimbingId, 'nilai' => $numeric->isEmpty() ? null : round($numeric->avg(), 2), 'catatan' => $values['catatan'] ?? null, 'status' => $finalizing ? 'final' : 'draft', 'diinput_oleh' => $monthly->diinput_oleh ?: $actorId, 'diubah_oleh' => $actorId, 'difinalisasi_at' => $finalizing ? now() : null, 'difinalisasi_oleh' => $finalizing ? $actorId : null]);
            $monthly->save();

            if ($finalizing) {
                JurnalSubmission::where('pkl_period_id', $period->id)
                    ->where('siswa_id', $siswa->id)
                    ->where('bulan', $month)
                    ->where('tahun', 2026)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'approved',
                        'disetujui_at' => now(),
                        'disetujui_oleh' => $actorId,
                        'catatan_guru' => $values['catatan'] ?? null,
                    ]);
            }
        });
    }

    public function submitByStudent(Siswa $siswa, int $month, array $values): JurnalSubmission
    {
        if (!array_key_exists($month, self::MONTHS)) {
            throw ValidationException::withMessages(['bulan' => 'Bulan jurnal tidak valid.']);
        }

        $period = $this->activePeriod();
        $existing = JurnalSubmission::where('pkl_period_id', $period->id)
            ->where('siswa_id', $siswa->id)
            ->where('bulan', $month)
            ->where('tahun', 2026)
            ->first();
        if ($existing?->status === 'approved') {
            throw ValidationException::withMessages(['status' => 'Jurnal bulan ini sudah disetujui guru dan tidak dapat dikirim ulang.']);
        }
        $aspects = $this->aspectsFor($siswa);
        $submitted = [];
        foreach ($aspects as $aspect) {
            $value = $values['aspek'][$aspect->id] ?? null;
            if ($value !== null && $value !== '' && (!is_numeric($value) || (float) $value < 0 || (float) $value > 100)) {
                throw ValidationException::withMessages(["aspek.{$aspect->id}" => 'Nilai aspek harus antara 0 dan 100.']);
            }
            $submitted[$aspect->id] = [
                'nilai' => $value === '' ? null : ($value !== null ? (float) $value : null),
                'nama_aspek' => $aspect->nama_aspek,
            ];
        }

        if (collect($submitted)->contains(fn ($row) => $row['nilai'] === null)) {
            throw ValidationException::withMessages(['aspek' => 'Semua nilai aspek bulan ini wajib diisi sebelum dikirim.']);
        }

        return JurnalSubmission::updateOrCreate(
            ['pkl_period_id' => $period->id, 'siswa_id' => $siswa->id, 'bulan' => $month, 'tahun' => 2026],
            [
                'data' => [
                    'aspek' => $submitted,
                ],
                'status' => 'pending',
                'dikirim_at' => now(),
                'disetujui_at' => null,
                'disetujui_oleh' => null,
                'catatan_guru' => null,
            ]
        );
    }

    public function approveSubmission(JurnalSubmission $submission, int $pembimbingId, int $actorId, ?string $catatan = null): void
    {
        if ($submission->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Pengajuan jurnal ini sudah diproses.']);
        }

        $siswa = $submission->siswa()->with('kelas')->firstOrFail();
        DB::transaction(function () use ($submission, $siswa, $pembimbingId, $actorId, $catatan) {
            $data = $submission->data ?? [];
            // Submission sementara menyimpan setiap aspek sebagai
            // ['nilai' => ..., 'catatan' => ...], sedangkan method jurnal
            // resmi menerima nilai aspek langsung berdasarkan aspect ID.
            $aspectValues = collect($data['aspek'] ?? [])
                ->mapWithKeys(function ($value, $aspectId) {
                    return [$aspectId => is_array($value) ? ($value['nilai'] ?? null) : $value];
                })
                ->all();
            $aspectNotes = collect($data['aspek'] ?? [])
                ->mapWithKeys(function ($value, $aspectId) {
                    return [$aspectId => is_array($value) ? ($value['catatan'] ?? null) : null];
                })
                ->all();
            $approvalData = [
                'aspek' => $aspectValues,
                'catatan_aspek' => $aspectNotes,
                'catatan' => $catatan,
            ];
            $this->saveMonthlyAspects(
                $siswa,
                $pembimbingId,
                (int) $submission->bulan,
                $approvalData,
                'finalize',
                $actorId
            );
            $submission->update([
                'status' => 'approved',
                'disetujui_at' => now(),
                'disetujui_oleh' => $actorId,
                'catatan_guru' => $catatan,
            ]);
        });
    }

    public function saveAssessment(Siswa $siswa, int $pembimbingId, array $values, string $action, int $actorId): void
    {
        DB::transaction(function () use ($siswa, $pembimbingId, $values, $action, $actorId) {
            $this->save($siswa, $pembimbingId, $values, $action, $actorId);
            $this->saveAspects($siswa, $pembimbingId, $values, $action, $actorId);
        });
    }

    private function snapshot(JurnalScore $score): array { return ['bulan' => $score->bulan, 'tahun' => $score->tahun, 'nilai' => $score->nilai, 'catatan' => $score->catatan, 'status' => $score->status]; }
}
