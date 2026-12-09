<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FormatsExcelSheets;
use App\Models\JurnalScore;
use App\Models\JurnalAssessmentAspect;
use App\Models\JurnalAspectScore;
use App\Models\JurnalSubmission;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Pembimbing;
use App\Models\Siswa;
use App\Services\JurnalAssessmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class JurnalAssessmentController extends Controller
{
    use FormatsExcelSheets;

    public function __construct(private JurnalAssessmentService $service) {}

    public function index(Request $request)
    {
        $role = auth()->user()->role;
        abort_unless(in_array($role, ['pembimbing', 'panitia', 'siswa'], true), 403);
        $period = $this->service->activePeriod();

        if ($role === 'siswa') {
            $siswa = $this->currentSiswa();
            $month = (int) $request->input('bulan', 9);
            abort_unless(array_key_exists($month, JurnalAssessmentService::MONTHS), 422);
            $scores = JurnalScore::with('pembimbing')->where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->where('tahun', 2026)->whereIn('bulan', array_keys(JurnalAssessmentService::MONTHS))->orderBy('bulan')->get();
            $aspects = $this->service->aspectsFor($siswa);
            $aspectScores = JurnalAspectScore::with('aspect')->where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->where('bulan', $month)->where('tahun', 2026)->get()->keyBy('jurnal_assessment_aspect_id');
            $submission = JurnalSubmission::where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->where('bulan', $month)->where('tahun', 2026)->first();
            return view('jurnal.siswa.index', compact('period', 'siswa', 'scores', 'aspects', 'aspectScores', 'month', 'submission'));
        }

        if ($role === 'pembimbing') {
            $pembimbing = $this->currentPembimbing();
            $assigned = $this->assignedStudents($pembimbing->id);
            $students = (clone $assigned)->with([
                'kelas',
                'jurnalScores' => fn ($query) => $query
                    ->where('pkl_period_id', $period->id)
                    ->where('tahun', 2026)
                    ->whereIn('bulan', array_keys(JurnalAssessmentService::MONTHS)),
            ])->orderBy('nama_siswa')->paginate(20)->withQueryString();
            $pendingSubmissions = JurnalSubmission::where('pkl_period_id', $period->id)
                ->where('status', 'pending')
                ->whereIn('siswa_id', $assigned->pluck('id'))
                ->get()
                ->groupBy('siswa_id');
            return view('jurnal.guru.index', compact('period', 'students', 'pembimbing', 'pendingSubmissions'));
        }

        $month = $request->filled('bulan') ? $request->integer('bulan') : 9;
        $status = $request->input('status');
        abort_unless(array_key_exists($month, JurnalAssessmentService::MONTHS), 422);
        $query = Siswa::with(['kelas', 'jurnalScores' => fn ($q) => $q->where('pkl_period_id', $period->id)->where('tahun', 2026)->where('bulan', $month), 'jurnalScores.pembimbing', 'jurnalAspectScores' => fn ($q) => $q->where('pkl_period_id', $period->id)->where('tahun', 2026)->where('bulan', $month), 'jurnalAspectScores.aspect']);
        $query->when($request->filled('kelas_id'), fn ($q) => $q->where('kelas_id', $request->integer('kelas_id')))
            ->when($request->filled('pembimbing_id'), fn ($q) => $q->whereHas('jurnalScores', fn ($s) => $s->where('pembimbing_id', $request->integer('pembimbing_id'))))
            ->when($request->filled('bulan'), fn ($q) => $q->whereHas('jurnalScores', fn ($s) => $s->where('bulan', $request->integer('bulan'))));
        $students = $query->orderBy('nama_siswa')->get();
        if (in_array($status, ['lengkap', 'belum_lengkap'], true)) {
            $students = $students->filter(function ($siswa) use ($status) {
                $filled = $siswa->jurnalAspectScores->filter(fn ($score) => $score->nilai !== null)->count();
                $complete = $filled > 0 && $filled === $siswa->jurnalAspectScores->count();
                return $status === 'lengkap' ? $complete : !$complete;
            })->values();
        }
        $kelasList = Kelas::orderBy('nama_kelas')->get(['id', 'nama_kelas']);
        $pembimbingList = Pembimbing::orderBy('nama_pembimbing')->get(['id', 'nama_pembimbing']);
        $incompleteCount = Siswa::where(function ($q) use ($period) {
            $q->whereDoesntHave('jurnalScores', fn ($s) => $s->where('pkl_period_id', $period->id)->where('tahun', 2026)->whereIn('bulan', array_keys(JurnalAssessmentService::MONTHS))->whereNotNull('nilai'))
                ->orWhereHas('jurnalScores', fn ($s) => $s->where('pkl_period_id', $period->id)->where('tahun', 2026)->whereIn('bulan', array_keys(JurnalAssessmentService::MONTHS))->whereNotNull('nilai'), '<', 3);
        })->count();
        return view('jurnal.admin.index', compact('period', 'students', 'kelasList', 'pembimbingList', 'incompleteCount', 'month', 'status'));
    }

    public function edit(Siswa $siswa)
    {
        abort_unless(auth()->user()->role === 'pembimbing', 403);
        $pembimbing = $this->currentPembimbing();
        abort_unless($this->assignedStudents($pembimbing->id)->whereKey($siswa->id)->exists(), 403);
        $period = $this->service->activePeriod();
        $month = (int) request('bulan', 9);
        abort_unless(array_key_exists($month, JurnalAssessmentService::MONTHS), 422);
        $scores = $this->service->scoresFor($siswa, $pembimbing->id, $period);
        $aspects = $this->service->aspectsFor($siswa);
        $aspectScores = $this->service->aspectScoresFor($siswa, $pembimbing->id, $period, $month);
        $submission = JurnalSubmission::where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->where('bulan', $month)->where('tahun', 2026)->first();
        $isFinalized = $scores->get($month)?->status === 'final'
            || JurnalAspectScore::where('pkl_period_id', $period->id)
                ->where('siswa_id', $siswa->id)
                ->where('bulan', $month)
                ->where('tahun', 2026)
                ->where('status', 'final')
                ->exists();
        // Penugasan siswa adalah otorisasi utama. Izin input jurnal tidak lagi
        // membatasi pembimbing untuk membuat atau mengedit nilai draft.
        $canEditCurrent = !$isFinalized;
        return view('jurnal.guru.form', compact('period', 'siswa', 'scores', 'aspects', 'aspectScores', 'pembimbing', 'month', 'submission', 'canEditCurrent', 'isFinalized'));
    }

    public function studentSubmit(Request $request)
    {
        abort_unless(auth()->user()->role === 'siswa', 403);
        $data = $request->validate([
            'bulan' => ['required', 'integer', 'in:9,10,11'],
            'aspek' => ['required', 'array'],
        ]);

        $this->service->submitByStudent($this->currentSiswa(), (int) $data['bulan'], $data);

        return back()->with('success', 'Nilai jurnal disimpan sementara dan menunggu persetujuan guru.');
    }

    public function save(Request $request, Siswa $siswa)
    {
        abort_unless(auth()->user()->role === 'pembimbing', 403);
        $pembimbing = $this->currentPembimbing();
        abort_unless($this->assignedStudents($pembimbing->id)->whereKey($siswa->id)->exists(), 403);
        $data = $request->validate(['bulan' => ['required', 'integer', 'in:9,10,11'], 'aspek' => ['array'], 'catatan_aspek' => ['array'], 'catatan' => ['nullable', 'string', 'max:5000'], 'aksi' => ['required', 'in:draft,finalize']]);
        $this->assertCanEditJournal($siswa, (int) $data['bulan']);
        $this->service->saveMonthlyAspects($siswa, $pembimbing->id, (int) $data['bulan'], $data, $data['aksi'] === 'finalize' ? 'finalize' : 'draft', auth()->id());
        return redirect()->route('jurnal.edit', ['siswa' => $siswa, 'bulan' => (int) $data['bulan']])
            ->with('success', $data['aksi'] === 'finalize' ? 'Nilai jurnal berhasil difinalisasi.' : 'Draft nilai jurnal berhasil disimpan.');
    }

    public function approve(Request $request, Siswa $siswa)
    {
        abort_unless(auth()->user()->role === 'pembimbing', 403);
        $pembimbing = $this->currentPembimbing();
        abort_unless($this->assignedStudents($pembimbing->id)->whereKey($siswa->id)->exists(), 403);
        $data = $request->validate([
            'bulan' => ['required', 'integer', 'in:9,10,11'],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ]);
        $period = $this->service->activePeriod();
        $submission = JurnalSubmission::where('pkl_period_id', $period->id)
            ->where('siswa_id', $siswa->id)
            ->where('bulan', (int) $data['bulan'])
            ->where('tahun', 2026)
            ->firstOrFail();

        $this->service->approveSubmission($submission, $pembimbing->id, auth()->id(), $data['catatan'] ?? null);

        return redirect()->route('jurnal.edit', ['siswa' => $siswa, 'bulan' => (int) $data['bulan']])
            ->with('success', 'Nilai jurnal siswa berhasil disetujui dan masuk ke pengolahan nilai.');
    }

    public function adminShow(Siswa $siswa)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        $period = $this->service->activePeriod();
        $month = (int) request('bulan', 9);
        abort_unless(array_key_exists($month, JurnalAssessmentService::MONTHS), 422);
        $scores = JurnalScore::with(['pembimbing', 'audits.actor'])->where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->where('tahun', 2026)->orderBy('bulan')->get();
        $aspects = $this->service->aspectsFor($siswa);
        $aspectScores = JurnalAspectScore::with('aspect')->where('pkl_period_id', $period->id)->where('siswa_id', $siswa->id)->where('bulan', $month)->where('tahun', 2026)->get()->keyBy('jurnal_assessment_aspect_id');
        return view('jurnal.admin.show', compact('period', 'siswa', 'scores', 'aspects', 'aspectScores', 'month'));
    }

    public function unlock(Request $request, Siswa $siswa)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        $data = $request->validate(['bulan' => ['required', 'integer', 'in:9,10,11'], 'alasan' => ['required', 'string', 'min:5', 'max:2000']]);
        $this->service->unlock($siswa, auth()->id(), $data['alasan'], (int) $data['bulan']);
        return back()->with('success', 'Nilai final dibuka melalui prosedur koreksi.');
    }

    public function unlockForm(Request $request, Siswa $siswa)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $month = (int) $request->input('bulan', 9);
        abort_unless(array_key_exists($month, JurnalAssessmentService::MONTHS), 422);

        return redirect()->route('jurnal.admin.show', [
            'siswa' => $siswa,
            'bulan' => $month,
        ]);
    }

    public function export(Request $request)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        $period = $this->service->activePeriod();
        $scores = JurnalScore::with(['siswa.kelas', 'pembimbing'])->where('pkl_period_id', $period->id)->where('tahun', 2026)->whereIn('bulan', array_keys(JurnalAssessmentService::MONTHS))
            ->when($request->filled('pembimbing_id'), fn ($q) => $q->where('pembimbing_id', $request->integer('pembimbing_id')))
            ->when($request->filled('bulan'), fn ($q) => $q->where('bulan', $request->integer('bulan')))->get()->groupBy('siswa_id');
        $book = new Spreadsheet(); $sheet = $book->getActiveSheet();
        $headers = ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Guru', 'September 2026', 'Oktober 2026', 'November 2026', 'Rata-rata', 'Status'];
        foreach ($headers as $i => $header) $sheet->setCellValueExplicitByColumnAndRow($i + 1, 1, $header, DataType::TYPE_STRING);
        $row = 2; $no = 1;
        foreach ($scores as $studentScores) { $first = $studentScores->first(); $byMonth = $studentScores->keyBy('bulan'); $values = collect([9, 10, 11])->map(fn ($m) => $byMonth->get($m)?->nilai); $complete = $values->every(fn ($v) => $v !== null); $avg = $complete ? round($values->avg(), 2) : null; $data = [$no++, $first->siswa->nis, $first->siswa->nama_siswa, $first->siswa->kelas->nama_kelas ?? '-', $first->pembimbing->nama_pembimbing ?? '-', $byMonth->get(9)?->nilai, $byMonth->get(10)?->nilai, $byMonth->get(11)?->nilai, $avg, $complete && $studentScores->every(fn ($s) => $s->status === 'final') ? 'Final' : 'Belum lengkap']; foreach ($data as $i => $value) $sheet->setCellValueExplicitByColumnAndRow($i + 1, $row, $value ?? '-', is_numeric($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING); $row++; }
        $this->applyExcelTableFormatting($sheet, 'J', max(1, $row - 1));
        return response()->streamDownload(function () use ($book) { (new Xlsx($book))->save('php://output'); }, 'rekap-nilai-jurnal-' . now()->format('YmdHis') . '.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function aspects()
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        $aspects = JurnalAssessmentAspect::with('jurusan')->orderByRaw("jenis = 'sikap'")->orderBy('jurusan_id')->orderBy('urutan')->get();
        $jurusanList = Jurusan::orderBy('nama_jurusan')->get(['id', 'nama_jurusan', 'kode_jurusan']);
        return view('jurnal.admin.aspects', compact('aspects', 'jurusanList'));
    }

    public function teacherPermissions()
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $teachers = Pembimbing::orderBy('nama_pembimbing')->get([
            'id', 'nama_pembimbing', 'nip_pembimbing', 'jabatan_pembimbing', 'boleh_input_jurnal',
        ]);

        return view('jurnal.admin.teacher-permissions', compact('teachers'));
    }

    public function updateTeacherPermissions(Request $request)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        $data = $request->validate([
            'pembimbing_ids' => ['nullable', 'array'],
            'pembimbing_ids.*' => ['integer', 'exists:pembimbings,id'],
        ]);
        $allowedIds = collect($data['pembimbing_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();

        DB::transaction(function () use ($allowedIds) {
            Pembimbing::where('boleh_input_jurnal', true)->update(['boleh_input_jurnal' => false]);
            if ($allowedIds->isNotEmpty()) {
                Pembimbing::whereIn('id', $allowedIds)->update(['boleh_input_jurnal' => true]);
            }
        });

        return back()->with('success', $allowedIds->count() . ' guru diizinkan menginput nilai jurnal.');
    }

    public function aspectStore(Request $request)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        $data = $request->validate(['jurusan_id' => ['nullable', 'exists:jurusan,id'], 'jenis' => ['required', 'in:kompetensi,sikap'], 'nama_aspek' => ['required', 'string', 'max:255'], 'urutan' => ['required', 'integer', 'min:1'], 'aktif' => ['nullable', 'boolean']]);
        if ($data['jenis'] === 'sikap') $data['jurusan_id'] = null;
        JurnalAssessmentAspect::create($data + ['aktif' => $request->boolean('aktif', true)]);
        return back()->with('success', 'Aspek penilaian berhasil ditambahkan.');
    }

    public function aspectUpdate(Request $request, JurnalAssessmentAspect $aspect)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        $data = $request->validate(['jurusan_id' => ['nullable', 'exists:jurusan,id'], 'jenis' => ['required', 'in:kompetensi,sikap'], 'nama_aspek' => ['required', 'string', 'max:255'], 'urutan' => ['required', 'integer', 'min:1'], 'aktif' => ['nullable', 'boolean']]);
        if ($data['jenis'] === 'sikap') $data['jurusan_id'] = null;
        $aspect->update($data + ['aktif' => $request->boolean('aktif')]);
        return back()->with('success', 'Aspek penilaian berhasil diperbarui.');
    }

    public function aspectDestroy(JurnalAssessmentAspect $aspect)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        abort_if($aspect->scores()->exists(), 422, 'Aspek sudah digunakan dan tidak dapat dihapus. Nonaktifkan aspek tersebut.');
        $aspect->delete();
        return back()->with('success', 'Aspek penilaian berhasil dihapus.');
    }

    private function currentSiswa(): Siswa { return Siswa::where('nis', (string) auth()->user()->username)->firstOrFail(); }
    private function currentPembimbing(): Pembimbing { return Pembimbing::where('nip_pembimbing', (string) auth()->user()->username)->firstOrFail(); }
    private function assertCanEditJournal(Siswa $siswa, int $month): void
    {
        $period = $this->service->activePeriod();
        $hasFinalScore = JurnalScore::where('pkl_period_id', $period->id)
            ->where('siswa_id', $siswa->id)
            ->where('bulan', $month)
            ->where('tahun', 2026)
            ->where('status', 'final')
            ->exists();
        $hasFinalAspect = JurnalAspectScore::where('pkl_period_id', $period->id)
            ->where('siswa_id', $siswa->id)
            ->where('bulan', $month)
            ->where('tahun', 2026)
            ->where('status', 'final')
            ->exists();

        abort_if(
            $hasFinalScore || $hasFinalAspect,
            422,
            'Nilai jurnal bulan ini sudah final. Minta panitia membuka koreksi sebelum mengubahnya.'
        );
    }
    private function assignedStudents(int $pembimbingId)
    {
        return Siswa::where(function ($q) use ($pembimbingId) { $q->whereHas('pembimbingBimbingan', fn ($x) => $x->whereKey($pembimbingId))->orWhereHas('kelompokBimbingan', function ($x) use ($pembimbingId) { $x->where('kelompok_bimbingan.pembimbing_id', $pembimbingId)->orWhereHas('pembimbings', fn ($y) => $y->whereKey($pembimbingId)); }); });
    }
}
