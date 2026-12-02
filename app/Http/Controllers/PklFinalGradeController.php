<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\SidangAuditLog;
use App\Models\SidangResult;
use App\Models\Siswa;
use App\Services\GradingConfigurationService;
use App\Services\PklFinalGradeService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PklFinalGradeController extends Controller
{
    public function __construct(
        private GradingConfigurationService $configService,
        private PklFinalGradeService $gradeService,
    ) {
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $period = $this->gradeService->activePeriod();
        $activeConfig = $this->configService->active($period);
        $history = $this->configService->history($period);

        $query = Siswa::with(['kelas', 'sidangResults' => fn ($q) => $q->where('pkl_period_id', $period->id)]);
        $query->when($request->filled('kelas_id'), fn ($q) => $q->where('kelas_id', $request->integer('kelas_id')));
        $students = $query->orderBy('nama_siswa')->paginate(20)->withQueryString();

        $kelasList = Kelas::orderBy('nama_kelas')->get(['id', 'nama_kelas']);

        $statusCounts = SidangResult::where('pkl_period_id', $period->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summary = [
            'total' => Siswa::count(),
            'final' => (int) ($statusCounts['final'] ?? 0),
            'lengkap' => (int) ($statusCounts['lengkap'] ?? 0),
            'tidak_lengkap' => (int) ($statusCounts['tidak_lengkap'] ?? 0),
        ];
        $summary['belum_dihitung'] = max(0, $summary['total'] - $statusCounts->sum());

        return view('penilaian-akhir.admin.index', compact('period', 'activeConfig', 'history', 'students', 'kelasList', 'summary'));
    }

    public function storeConfig(Request $request)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $data = $request->validate([
            'bobot_jurnal' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_sidang' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $period = $this->gradeService->activePeriod();

        try {
            $config = $this->configService->save($period, (float) $data['bobot_jurnal'], (float) $data['bobot_sidang'], auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        $count = $this->gradeService->recalculateAll($period, $config, auth()->id());

        return back()->with('success', "Bobot nilai akhir disimpan sebagai versi {$config->versi}. {$count} data nilai siswa dihitung ulang (nilai yang sudah final tidak diubah).");
    }

    public function preview(Request $request)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $data = $request->validate([
            'bobot_jurnal' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_sidang' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $errors = $this->configService->validateWeights((float) $data['bobot_jurnal'], (float) $data['bobot_sidang']);
        if ($errors !== []) {
            return response()->json(['success' => false, 'message' => reset($errors)], 422);
        }

        $period = $this->gradeService->activePeriod();
        $students = Siswa::with('kelas')->orderBy('nama_siswa')->get();
        $rows = $students->map(fn ($siswa) => $this->gradeService->preview(
            $siswa,
            $period,
            (float) $data['bobot_jurnal'],
            (float) $data['bobot_sidang']
        ));

        return response()->json(['success' => true, 'data' => $rows->values()]);
    }

    public function recalculateAll()
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $period = $this->gradeService->activePeriod();
        $config = $this->configService->active($period);
        abort_unless($config, 422, 'Konfigurasi bobot belum diatur untuk periode ini.');

        $count = $this->gradeService->recalculateAll($period, $config, auth()->id());

        return back()->with('success', "{$count} data nilai akhir siswa berhasil dihitung ulang.");
    }

    public function recalculateOne(Siswa $siswa)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $period = $this->gradeService->activePeriod();
        $config = $this->configService->active($period);
        abort_unless($config, 422, 'Konfigurasi bobot belum diatur untuk periode ini.');

        $this->gradeService->recalculate($siswa, $period, $config, auth()->id());

        return back()->with('success', 'Nilai akhir ' . $siswa->nama_siswa . ' berhasil dihitung ulang.');
    }

    public function show(Siswa $siswa)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $period = $this->gradeService->activePeriod();
        $config = $this->configService->active($period);
        $result = SidangResult::where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->first();
        $preview = $config
            ? $this->gradeService->preview($siswa, $period, (float) $config->bobot_jurnal, (float) $config->bobot_sidang)
            : null;
        $preview = $this->lockedPreview($result, $preview);
        $audits = $result
            ? SidangAuditLog::where('sidang_result_id', $result->id)->with('actor')->latest()->get()
            : collect();
        $certificateRows = collect($preview['certificate_aspects'] ?? []);

        return view('penilaian-akhir.admin.show', compact('siswa', 'period', 'config', 'result', 'preview', 'audits', 'certificateRows'));
    }

    public function finalize(Request $request, Siswa $siswa)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $data = $request->validate(['alasan' => ['nullable', 'string', 'max:2000']]);
        $period = $this->gradeService->activePeriod();

        try {
            $this->gradeService->finalize($siswa, $period, auth()->id(), $data['alasan'] ?? null);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Nilai akhir ' . $siswa->nama_siswa . ' berhasil difinalisasi.');
    }

    public function mine()
    {
        abort_unless(auth()->user()->role === 'siswa', 403);

        $siswa = Siswa::where('nis', (string) auth()->user()->username)->firstOrFail();
        $period = $this->gradeService->activePeriod();
        $config = $this->configService->active($period);
        $result = SidangResult::where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->first();
        $preview = $config
            ? $this->gradeService->preview($siswa, $period, (float) $config->bobot_jurnal, (float) $config->bobot_sidang)
            : null;
        $preview = $this->lockedPreview($result, $preview);
        $certificateRows = collect($preview['certificate_aspects'] ?? []);

        return view('penilaian-akhir.siswa.index', compact('siswa', 'period', 'result', 'preview', 'certificateRows'));
    }

    private function lockedPreview(?SidangResult $result, ?array $preview): ?array
    {
        if (!$result || $result->status !== PklFinalGradeService::STATUS_FINAL) {
            return $preview;
        }

        return array_merge($result->snapshot ?? [], [
            'rata_rata_jurnal' => $result->rata_rata_jurnal,
            'nilai_sidang' => $result->nilai_sidang,
            'bobot_jurnal' => $result->bobot_jurnal,
            'bobot_sidang' => $result->bobot_sidang,
            'nilai_akhir' => $result->nilai_akhir,
            'predikat' => $result->nilai_akhir !== null
                ? $this->gradeService->predicate((float) $result->nilai_akhir)
                : null,
            'status' => PklFinalGradeService::STATUS_FINAL,
        ]);
    }
}
