<?php

namespace App\Http\Controllers;

use App\Models\JadwalSidang;
use App\Models\BimbinganChecklist;
use App\Models\BimbinganLog;
use App\Models\JurnalScore;
use App\Models\Pembimbing;
use App\Models\PklPeriod;
use App\Models\RuanganSidang;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Support\JamKerjaSidang;
use App\Support\RoleRegistry;
use App\Services\SidangScheduleService;
use App\Services\BimbinganService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Yajra\DataTables\Facades\DataTables;
use Throwable;
use Barryvdh\DomPDF\Facade\Pdf;

class JadwalSidangController extends Controller
{
    public function __construct(private SidangScheduleService $scheduleService) {}

    public function index(Request $request)
    {
        $role = auth()->user()->role;
        abort_unless(in_array($role, ['panitia', 'pembimbing', 'siswa'], true) || RoleRegistry::has($role), 403);

        $ruangan = RuanganSidang::orderBy('nama_ruangan')->get();
        $bisaFilterPembimbing = !in_array($role, ['pembimbing', 'siswa'], true);
        $pembimbing = $bisaFilterPembimbing
            ? Pembimbing::orderBy('nama_pembimbing')->get(['id', 'nama_pembimbing'])
            : collect();
        $siswaList = $role === 'panitia'
            ? Siswa::with('kelas')->whereIn('id', $this->allBimbinganSiswaIds())->orderBy('nama_siswa')->get(['id', 'nama_siswa', 'kelas_id'])
            : collect();

        return view('sidang.jadwal.index', [
            'role' => $role,
            'bisaFilterPembimbing' => $bisaFilterPembimbing,
            'siswaSiapSidangIds' => $role === 'pembimbing' ? $this->siswaSiapSidang($this->pembimbingId())->all() : [],
            'jamKerja' => JamKerjaSidang::untukJs(),
            'durasiSidang' => JadwalSidang::DURASI_SIDANG_MENIT,
            'istirahatSidang' => JadwalSidang::ISTIRAHAT_SIDANG_MENIT,
            'ruangan' => $ruangan,
            'pembimbingList' => $pembimbing,
            'siswaList' => $siswaList,
            'initialJenis' => $request->input('jenis', ''),
        ]);
    }

    /**
     * Ketersediaan slot sidang untuk ditampilkan sebelum jadwal disimpan.
     * Validasi bentrok pada proses simpan tetap menjadi pemeriksaan terakhir.
     */
    public function availability(Request $request)
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['panitia', 'pembimbing'], true), 403);

        $data = $request->validate([
            'tanggal' => ['nullable', 'date'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'durasi_menit' => ['nullable', 'integer', 'min:1', 'max:480'],
            'jumlah_siswa' => ['nullable', 'integer', 'min:1', 'max:200'],
            'pembimbing_id' => ['nullable', 'integer', 'exists:pembimbings,id'],
            'ruangan_sidang_id' => ['nullable', 'integer', 'exists:ruangan_sidangs,id'],
            'jadwal_id' => ['nullable', 'integer', 'exists:jadwal_sidangs,id'],
        ]);

        $pembimbingId = $user->role === 'pembimbing'
            ? $this->pembimbingId()
            : ($data['pembimbing_id'] ?? null);
        $jumlah = (int) ($data['jumlah_siswa'] ?? 1);
        $durasi = (int) ($data['durasi_menit'] ?? JadwalSidang::DURASI_SIDANG_MENIT);
        $mulaiKetersediaan = '07:00';
        $tanggalAwal = Carbon::parse($data['tanggal'] ?? today()->toDateString())->startOfDay();
        $tanggalAwal = $tanggalAwal->lt(today()) ? today()->startOfDay() : $tanggalAwal;
        $ruangan = RuanganSidang::orderBy('nama_ruangan')->get(['id', 'nama_ruangan', 'lokasi']);
        $hasil = [];

        for ($hari = $tanggalAwal->copy(); $hari->lte($tanggalAwal->copy()->addDays(14)); $hari->addDay()) {
            if ($hari->isWeekend()) continue;
            $jumlahSlotHari = 0;

            $jadwals = JadwalSidang::whereDate('tanggal', $hari->toDateString())
                ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '!=', 'dibatalkan'))
                ->whereNotNull('jam_mulai')
                ->when($data['jadwal_id'] ?? null, fn ($q) => $q->where('id', '!=', $data['jadwal_id']))
                ->get(['id', 'pembimbing_id', 'ruangan_sidang_id', 'jenis', 'jam_mulai', 'jam_selesai', 'jeda_menit']);

            $mulaiAwal = !empty($data['jam_mulai'])
                ? Carbon::parse($hari->toDateString() . ' ' . $data['jam_mulai'])
                : JamKerjaSidang::pada($hari, $mulaiKetersediaan);
            $mulaiAkhir = JamKerjaSidang::pada($hari, JamKerjaSidang::SELESAI);

            // Saat waktu belum dipilih, tampilkan beberapa jam kosong pada setiap tanggal.
            $kandidatMenit = [];
            if (!empty($data['jam_mulai'])) {
                $kandidatMenit[] = $mulaiAwal->hour * 60 + $mulaiAwal->minute;
            } else {
                for ($menit = 7 * 60; $menit < 15 * 60; $menit += 5) $kandidatMenit[] = $menit;
            }

            foreach ($kandidatMenit as $menit) {
                $awal = JamKerjaSidang::pada($hari, sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60));
                $slots = JamKerjaSidang::susun($awal, $jumlah, $durasi);
                $awal = $slots[0][0];
                $akhir = end($slots)[1];
                $terkunciSampai = $akhir->copy()->addMinutes(JadwalSidang::ISTIRAHAT_SIDANG_MENIT);
                if ($awal->lt(JamKerjaSidang::pada($hari, $mulaiKetersediaan)) || $akhir->gt($mulaiAkhir)) continue;
                foreach ($ruangan as $room) {
                    if (!empty($data['ruangan_sidang_id']) && (int) $data['ruangan_sidang_id'] !== (int) $room->id) continue;
                    if ($user->role === 'panitia' && $pembimbingId) {
                        $teacherRoom = $jadwals->firstWhere('pembimbing_id', $pembimbingId)?->ruangan_sidang_id;
                        $roomTeacher = $jadwals->firstWhere('ruangan_sidang_id', $room->id)?->pembimbing_id;
                        if (($teacherRoom && (int) $teacherRoom !== (int) $room->id)
                            || ($roomTeacher && (int) $roomTeacher !== (int) $pembimbingId)) continue;
                    }
                    $roomConflict = $jadwals->first(function ($row) use ($room, $pembimbingId, $awal, $terkunciSampai) {
                        $ruanganSama = (int) $row->ruangan_sidang_id === (int) $room->id;
                        $pembimbingSama = $pembimbingId && (int) $row->pembimbing_id === (int) $pembimbingId;
                        return ($ruanganSama || $pembimbingSama)
                            && $this->intervalBentrok($row, $awal, $terkunciSampai);
                    });
                    if ($roomConflict) continue;
                    $hasil[] = [
                        'tanggal' => $hari->toDateString(),
                        'jam_mulai' => $awal->format('H:i'),
                        'jam_selesai' => $akhir->format('H:i'),
                        'ruangan_id' => $room->id,
                        'ruangan' => $room->nama_ruangan,
                    ];
                    $jumlahSlotHari++;
                    if ($jumlahSlotHari >= 6) break 2;
                }
            }
            if (count($hasil) >= 60) break;
        }

        return response()->json([
            'success' => true,
            'requested' => [
                'tanggal' => $data['tanggal'] ?? null,
                'jam_mulai' => $data['jam_mulai'] ?? null,
                'ruangan_id' => $data['ruangan_sidang_id'] ?? null,
            ],
            'slots' => $hasil,
        ]);
    }

    public function downloadDocument(Request $request, string $jenis)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        abort_unless(in_array($jenis, ['berita-acara', 'hadir-penguji', 'hadir-siswa'], true), 404);

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'ruangan_sidang_id' => ['required', 'integer', 'exists:ruangan_sidangs,id'],
            'pembimbing_id' => ['nullable', 'integer', 'exists:pembimbings,id'],
        ]);

        $tanggal = Carbon::parse($data['tanggal']);
        $ruangan = RuanganSidang::findOrFail($data['ruangan_sidang_id']);
        $jadwal = JadwalSidang::with(['siswa.kelas', 'pembimbing'])
            ->where('jenis', 'sidang')
            ->whereDate('tanggal', $tanggal->toDateString())
            ->where('ruangan_sidang_id', $ruangan->id)
            ->when(!empty($data['pembimbing_id']), fn ($query) => $query->where('pembimbing_id', $data['pembimbing_id']))
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '!=', 'dibatalkan'))
            ->orderBy('jam_mulai')
            ->get();

        abort_if($jadwal->isEmpty(), 422, 'Tidak ada jadwal sidang pada tanggal dan ruangan tersebut.');

        $judul = [
            'berita-acara' => 'Berita Acara Sidang PKL',
            'hadir-penguji' => 'Daftar Hadir Penguji Sidang',
            'hadir-siswa' => 'Daftar Hadir Peserta Sidang',
        ][$jenis];
        $penguji = $jadwal->pluck('pembimbing')->filter()->unique('id')->values();
        $sekolah = Sekolah::latest('id')->first();

        $pdf = Pdf::loadView('sidang.jadwal.dokumen_pdf', compact(
            'jenis', 'judul', 'tanggal', 'ruangan', 'jadwal', 'penguji', 'sekolah'
        ))->setPaper('A4', 'portrait');

        $namaRuangan = preg_replace('/[^a-z0-9]+/i', '-', strtolower($ruangan->nama_ruangan));
        $namaPembimbing = !empty($data['pembimbing_id'])
            ? '-' . trim(preg_replace('/[^a-z0-9]+/i', '-', strtolower($jadwal->first()->pembimbing?->nama_pembimbing ?? 'pembimbing')), '-')
            : '';
        $filename = $jenis . '-' . $tanggal->format('Y-m-d') . '-' . trim($namaRuangan, '-') . $namaPembimbing . '.pdf';

        return $request->input('output') === 'print'
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }

    public function documentForm(Request $request, string $jenis)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        abort_unless(in_array($jenis, ['berita-acara', 'hadir-penguji', 'hadir-siswa'], true), 404);

        $dokumen = [
            'berita-acara' => [
                'judul' => 'Berita Acara Sidang',
                'deskripsi' => 'Berita acara pelaksanaan sidang PKL berdasarkan tanggal dan ruangan.',
                'ikon' => 'fas fa-file-signature',
            ],
            'hadir-siswa' => [
                'judul' => 'Daftar Peserta Sidang',
                'deskripsi' => 'Daftar peserta sidang beserta jadwal dan kolom tanda tangan.',
                'ikon' => 'fas fa-users',
            ],
            'hadir-penguji' => [
                'judul' => 'Daftar Penguji Sidang',
                'deskripsi' => 'Daftar penguji sidang beserta NIP, jabatan, dan kolom tanda tangan.',
                'ikon' => 'fas fa-user-tie',
            ],
        ][$jenis];

        $filters = $request->validate([
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => ['nullable', 'date', 'after_or_equal:tanggal_dari'],
            'ruangan_sidang_id' => ['nullable', 'integer', 'exists:ruangan_sidangs,id'],
            'pembimbing_id' => ['nullable', 'integer', 'exists:pembimbings,id'],
        ]);

        $jadwalDokumen = JadwalSidang::with(['pembimbing:id,nama_pembimbing', 'ruangan:id,nama_ruangan,lokasi'])
            ->where('jenis', 'sidang')
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '!=', 'dibatalkan'))
            ->when($filters['tanggal_dari'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal', '>=', $tanggal))
            ->when($filters['tanggal_sampai'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal', '<=', $tanggal))
            ->when($filters['ruangan_sidang_id'] ?? null, fn ($query, $ruanganId) => $query->where('ruangan_sidang_id', $ruanganId))
            ->when($filters['pembimbing_id'] ?? null, fn ($query, $pembimbingId) => $query->where('pembimbing_id', $pembimbingId))
            ->orderBy('tanggal')
            ->orderBy('ruangan_sidang_id')
            ->orderBy('pembimbing_id')
            ->get();

        $dokumenRows = $jadwalDokumen->groupBy(fn ($item) => implode('|', [
            $item->tanggal->format('Y-m-d'),
            $item->ruangan_sidang_id,
            $item->pembimbing_id,
        ]))->map(function ($items) {
            $first = $items->first();
            return (object) [
                'tanggal' => $first->tanggal,
                'ruangan' => $first->ruangan,
                'pembimbing' => $first->pembimbing,
                'jumlah_peserta' => $items->count(),
            ];
        })->values();

        return view('sidang.jadwal.dokumen_form', [
            'jenis' => $jenis,
            'dokumen' => $dokumen,
            'ruangan' => RuanganSidang::orderBy('nama_ruangan')->get(),
            'pembimbingList' => Pembimbing::orderBy('nama_pembimbing')->get(['id', 'nama_pembimbing']),
            'dokumenRows' => $dokumenRows,
            'filters' => $filters,
        ]);
    }

    private function intervalBentrok($row, Carbon $mulai, Carbon $akhir): bool
    {
        $tanggal = $mulai->toDateString();
        $rowMulai = Carbon::parse($tanggal . ' ' . $row->jam_mulai);
        $rowAkhir = Carbon::parse($tanggal . ' ' . $row->jam_selesai);
        if ($row->jenis === 'sidang') $rowAkhir->addMinutes((int) $row->jeda_menit);
        return $rowMulai->lt($akhir) && $rowAkhir->gt($mulai);
    }

    public function siapGenerate()
    {
        $role = auth()->user()->role;
        abort_unless(in_array($role, ['panitia', 'pembimbing'], true) || RoleRegistry::has($role), 403);

        $period = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->firstOrFail();
        $students = Siswa::with(['kelas', 'kelompokBimbingan.pembimbing', 'kelompokBimbingan.pembimbings', 'pembimbingBimbingan'])
            ->whereIn('id', $this->allBimbinganSiswaIds())
            ->orderBy('kelas_id')
            ->orderBy('nama_siswa')
            ->get();

        if ($role === 'pembimbing') {
            $students = $students->whereIn('id', $this->siswaBimbinganIds($this->pembimbingId()))->values();
        }

        $eligibility = $this->sidangEligibility($students, $period);
        $scheduledIds = JadwalSidang::where('jenis', 'sidang')
            ->where('status', '!=', 'dibatalkan')
            ->whereIn('siswa_id', $students->pluck('id'))
            ->pluck('siswa_id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        $rows = $students->map(function ($siswa) use ($eligibility, $scheduledIds) {
            $hasPembimbing = (bool) $this->pembimbingUntukSiswa($siswa);
            $sudahDijadwalkan = $scheduledIds->has((int) $siswa->id);
            $reasons = [];
            if (isset($eligibility[$siswa->id])) $reasons[] = $eligibility[$siswa->id];
            if (!$hasPembimbing) $reasons[] = 'belum memiliki guru pembimbing';

            return [
                'siswa' => $siswa,
                'status' => $sudahDijadwalkan ? 'sudah_dijadwalkan' : ($reasons ? 'belum_siap' : 'siap'),
                'siap' => !$reasons && !$sudahDijadwalkan,
                'sudah_dijadwalkan' => $sudahDijadwalkan,
                'alasan' => $sudahDijadwalkan
                    ? 'Sudah mendapatkan jadwal sidang'
                    : ($reasons ? implode(' dan ', $reasons) : 'Siap digenerate'),
            ];
        });

        return view('sidang.siap-generate', compact('period', 'rows'));
    }

    public function data(Request $request)
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['panitia', 'pembimbing', 'siswa'], true) || RoleRegistry::has($user->role), 403);

        $allowedIds = $user->role === 'siswa'
            ? collect([$this->currentSiswa()->id])
            : ($user->role === 'pembimbing' ? $this->siswaBimbinganIds($this->pembimbingId()) : $this->allBimbinganSiswaIds());
        $filter = $request->validate([
            'jenis' => ['nullable', Rule::in(['bimbingan', 'sidang'])],
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => ['nullable', 'date'],
            'pembimbing_id' => ['nullable', 'integer'],
            'ruangan_sidang_id' => ['nullable', 'integer'],
        ]);
        // Jadwal bimbingan PKL dikelola sepenuhnya oleh modul Bimbingan PKL.
        $jenisList = ['sidang'];

        $tanggalDari = !empty($filter['tanggal_dari']) ? Carbon::parse($filter['tanggal_dari'])->toDateString() : null;
        $tanggalSampai = !empty($filter['tanggal_sampai']) ? Carbon::parse($filter['tanggal_sampai'])->toDateString() : null;
        if ($tanggalDari && $tanggalSampai && $tanggalDari > $tanggalSampai) {
            [$tanggalDari, $tanggalSampai] = [$tanggalSampai, $tanggalDari];
        }
        // Pembimbing hanya melihat siswanya sendiri, dan siswa hanya dirinya: filter pembimbing hanya untuk panitia/pimpinan.
        $pembimbingFilter = in_array($user->role, ['pembimbing', 'siswa'], true) ? null : ($filter['pembimbing_id'] ?? null);
        $ruanganFilter = $filter['ruangan_sidang_id'] ?? null;

        $students = Siswa::with(['kelas', 'pembimbingBimbingan', 'kelompokBimbingan.pembimbing', 'kelompokBimbingan.pembimbings'])
            ->whereIn('id', $allowedIds)
            ->orderBy('kelas_id')->orderBy('nama_siswa')->get();
        // Bimbingan bisa lebih dari satu kali per siswa: setiap jadwal tampil
        // sebagai baris sendiri. Siswa tanpa jadwal tetap tampil satu baris kosong.
        $schedules = JadwalSidang::with(['pembimbing', 'ruangan'])
            ->whereIn('siswa_id', $allowedIds)
            ->where('jenis', 'sidang')
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get()
            ->groupBy(fn ($item) => $item->siswa_id . ':' . $item->jenis);
        $siapSidangIds = collect();
        if ($user->role === 'pembimbing') {
            $period = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->first();
            if ($period) {
                $siapSidangIds = $students->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->diff(
                        collect(array_keys($this->sidangEligibility($students, $period)))
                            ->map(fn ($id) => (int) $id)
                    )
                    ->values();
            }
        }
        $scheduledSidangIds = $schedules->flatten()->where('jenis', 'sidang')
            ->where('status', '!=', 'dibatalkan')->pluck('siswa_id')->map(fn ($id) => (int) $id);
        $rows = $students->flatMap(function ($siswa) use ($jenisList, $schedules) {
            return collect($jenisList)->flatMap(function ($jenis) use ($siswa, $schedules) {
                $defaultPembimbing = $siswa->kelompokBimbingan->first()?->pembimbing
                    ?? $siswa->kelompokBimbingan->first()?->pembimbings?->first()
                    ?? $siswa->pembimbingBimbingan->first();
                $list = $schedules->get($siswa->id . ':' . $jenis, collect());
                if ($list->isEmpty()) {
                    $list = collect([null]);
                }

                return $list->map(function ($jadwal) use ($siswa, $jenis, $defaultPembimbing) {
                    $pembimbing = $jadwal?->pembimbing ?? $defaultPembimbing;

                    return (object) [
                        'id' => $jadwal?->id,
                        'siswa_id' => $siswa->id,
                        'siswa' => $siswa,
                        'pembimbing' => $pembimbing,
                        'pembimbing_id' => $jadwal?->pembimbing_id ?? $pembimbing?->id,
                        'ruangan' => $jadwal?->ruangan,
                        'ruangan_sidang_id' => $jadwal?->ruangan_sidang_id,
                        'jenis' => $jenis,
                        'tanggal' => $jadwal?->tanggal,
                        'jam_mulai' => $jadwal?->jam_mulai,
                        'jam_selesai' => $jadwal?->jam_selesai,
                         'catatan' => $jadwal?->catatan,
                         'terkunci' => (bool) ($jadwal?->terkunci),
                        'status' => $jadwal?->status ?? 'terjadwal',
                        'siap_sidang' => true,
                    ];
                });
            });
        })->values();
        $rows = $rows->map(function ($item) use ($user, $siapSidangIds, $scheduledSidangIds) {
            $item->siap_sidang = $user->role !== 'pembimbing'
                || $scheduledSidangIds->contains((int) $item->siswa_id)
                || $siapSidangIds->contains((int) $item->siswa_id);
            return $item;
        });

        // Baris siswa yang belum dijadwalkan tidak punya tanggal/ruangan, jadi ikut tersaring oleh filter tersebut.
        if ($tanggalDari || $tanggalSampai || $pembimbingFilter || $ruanganFilter) {
            $rows = $rows->filter(function ($item) use ($tanggalDari, $tanggalSampai, $pembimbingFilter, $ruanganFilter) {
                $tanggal = $item->tanggal?->format('Y-m-d');

                if (($tanggalDari || $tanggalSampai) && !$tanggal) {
                    return false;
                }
                if ($tanggalDari && $tanggal < $tanggalDari) {
                    return false;
                }
                if ($tanggalSampai && $tanggal > $tanggalSampai) {
                    return false;
                }
                if ($pembimbingFilter && (int) $item->pembimbing_id !== (int) $pembimbingFilter) {
                    return false;
                }
                if ($ruanganFilter && (int) $item->ruangan_sidang_id !== (int) $ruanganFilter) {
                    return false;
                }

                return true;
            })->values();
        }

        return DataTables::of($rows)
            ->addIndexColumn()
            ->addColumn('pilih', fn ($item) => '<input type="checkbox" class="row-check" data-id="' . ($item->id ?? '') . '" data-siswa_id="' . $item->siswa_id . '" data-terkunci="' . ($item->terkunci ? 1 : 0) . '" data-siap_sidang="' . ($item->siap_sidang ? 1 : 0) . '"' . (($item->terkunci && $user->role !== 'panitia') || ($user->role === 'pembimbing' && !$item->siap_sidang) ? ' disabled' : '') . '>')
            ->addColumn('nama_siswa', fn ($item) => optional($item->siswa)->nama_siswa ?? '-')
            ->addColumn('kelas', fn ($item) => optional(optional($item->siswa)->kelas)->nama_kelas ?? '-')
            ->addColumn('nama_pembimbing', fn ($item) => optional($item->pembimbing)->nama_pembimbing ?? '-')
            ->addColumn('nama_ruangan', fn ($item) => optional($item->ruangan)->nama_ruangan ?? '-')
            ->editColumn('tanggal', fn ($item) => $item->tanggal
                ? $item->tanggal->locale('id')->translatedFormat('d F Y')
                : '-')
            ->addColumn('jam', fn ($item) => $item->jam_mulai ? substr($item->jam_mulai, 0, 5) . ' - ' . substr($item->jam_selesai, 0, 5) : '-')
            ->addColumn('status_jadwal', fn ($item) => $item->status === 'dibatalkan'
                ? '<span class="badge badge-danger">Dibatalkan</span>'
                : ($item->terkunci
                ? '<span class="badge badge-success">Terkunci</span>'
                : '<span class="badge badge-secondary">Terbuka</span>'))
            ->addColumn('aksi', function ($item) use ($user) {
                if (!in_array($user->role, ['panitia', 'pembimbing', 'siswa'], true)) {
                    return '';
                }

                if ($item->status === 'dibatalkan') {
                    return '<span class="text-muted">-</span>';
                }

                if ($item->jenis === 'bimbingan' && $item->id && in_array($user->role, ['pembimbing', 'siswa'], true)) {
                    $label = $user->role === 'pembimbing' ? 'Keluarkan Siswa' : 'Batalkan Bimbingan';
                    return '<button type="button" class="btn btn-outline-danger btn-sm btnCancelBimbingan" title="' . $label . '"
                        data-id="' . $item->id . '" data-label="' . e($label) . '">
                        <i class="fas fa-user-times mr-1"></i>' . $label . '
                    </button>';
                }

                $resetSiswa = $user->role === 'panitia' && $item->id
                    ? '<button type="button" class="btn btn-outline-danger btn-sm btnResetSiswa" title="Reset semua jadwal siswa ini"
                        data-siswa_id="' . $item->siswa_id . '" data-nama="' . e(optional($item->siswa)->nama_siswa ?? 'siswa') . '">
                        <i class="fas fa-user-times"></i>
                    </button>'
                    : '';

                if ($item->jenis === 'sidang' && $item->id && in_array($user->role, ['panitia', 'pembimbing'], true)) {
                    $edit = $user->role === 'panitia'
                        ? '<button type="button" class="btn btn-outline-primary btn-sm btnAturPerOrang" title="Edit Jadwal"
                            data-id="' . $item->id . '"
                            data-siswa_id="' . $item->siswa_id . '"
                            data-pembimbing_id="' . ($item->pembimbing_id ?? '') . '"
                            data-ruangan_sidang_id="' . ($item->ruangan_sidang_id ?? '') . '"
                            data-jenis="sidang"
                            data-tanggal="' . optional($item->tanggal)->format('Y-m-d') . '"
                            data-jam_mulai="' . substr((string) $item->jam_mulai, 0, 5) . '"
                            data-jam_selesai="' . substr((string) $item->jam_selesai, 0, 5) . '"
                            data-catatan="' . htmlentities($item->catatan ?? '') . '">
                            <i class="fas fa-pen"></i>
                        </button>'
                        : '';
                    return '<div class="btn-group btn-aksi">' . $edit . $resetSiswa . '<button type="button" class="btn btn-outline-danger btn-sm btnBatalSidang" title="Batalkan jadwal" data-id="' . $item->id . '"><i class="fas fa-calendar-times"></i></button></div>';
                }

                if ($item->terkunci) {
                    $editPanitia = $user->role === 'panitia' && $item->id
                        ? '<button type="button" class="btn btn-outline-primary btn-sm btnAturPerOrang" title="Edit Jadwal"
                                data-id="' . $item->id . '"
                                data-siswa_id="' . $item->siswa_id . '"
                                data-pembimbing_id="' . ($item->pembimbing_id ?? '') . '"
                                data-ruangan_sidang_id="' . ($item->ruangan_sidang_id ?? '') . '"
                                data-jenis="' . $item->jenis . '"
                                data-tanggal="' . optional($item->tanggal)->format('Y-m-d') . '"
                                data-jam_mulai="' . substr((string) $item->jam_mulai, 0, 5) . '"
                                data-jam_selesai="' . substr((string) $item->jam_selesai, 0, 5) . '"
                                data-catatan="' . htmlentities($item->catatan ?? '') . '">
                                <i class="fas fa-pen"></i>
                            </button>'
                        : '';
                    $bukaKunci = $user->role === 'panitia' && $item->id
                        ? '<button type="button" class="btn btn-outline-warning btn-sm btnBukaKunci" title="Buka Kunci Waktu"
                                data-id="' . $item->id . '">
                                <i class="fas fa-unlock"></i> Buka Kunci
                            </button>'
                        : '<span class="badge badge-success"><i class="fas fa-lock mr-1"></i>Terkunci</span>';

                    return '<div class="btn-group btn-aksi">' . $editPanitia . $resetSiswa . $bukaKunci . '</div>';
                }

                $hapus = $item->id
                    ? '<button type="button" class="btn btn-outline-danger btn-sm btnHapus" title="Hapus"
                            data-id="' . $item->id . '">
                            <i class="fas fa-trash"></i>
                        </button>'
                    : '';

                // Bimbingan boleh lebih dari satu kali: beri tombol tambah jadwal baru.
                $tambah = ($item->id && $item->jenis === 'bimbingan')
                    ? '<button type="button" class="btn btn-outline-success btn-sm btnAturPerOrang" title="Tambah Jadwal Bimbingan Baru"
                            data-id=""
                            data-siswa_id="' . $item->siswa_id . '"
                            data-pembimbing_id="' . ($item->pembimbing_id ?? '') . '"
                            data-jenis="bimbingan">
                            <i class="fas fa-plus"></i>
                        </button>'
                    : '';

                return '
                    <div class="btn-group btn-aksi">
                        <button type="button" class="btn btn-outline-primary btn-sm btnAturPerOrang" title="Atur Jadwal"
                            data-id="' . $item->id . '"
                            data-siswa_id="' . $item->siswa_id . '"
                            data-pembimbing_id="' . ($item->pembimbing_id ?? '') . '"
                            data-ruangan_sidang_id="' . ($item->ruangan_sidang_id ?? '') . '"
                            data-jenis="' . $item->jenis . '"
                            data-tanggal="' . optional($item->tanggal)->format('Y-m-d') . '"
                            data-jam_mulai="' . substr((string) $item->jam_mulai, 0, 5) . '"
                            data-jam_selesai="' . substr((string) $item->jam_selesai, 0, 5) . '"
                            data-catatan="' . htmlentities($item->catatan ?? '') . '">
                            <i class="fas fa-pen"></i>
                        </button>
                        ' . $tambah . $resetSiswa . $hapus . '
                    </div>';
            })
            ->rawColumns(['aksi', 'status_jadwal', 'pilih'])
            ->make(true);
    }

    public function store(Request $request)
    {
        abort_if($request->input('jenis') !== 'sidang', 410, 'Jadwal bimbingan PKL sekarang dikelola melalui menu Bimbingan PKL.');
        if (auth()->user()->role === 'pembimbing') {
            if ($request->input('jenis') === 'sidang' && !$request->boolean('bulk')) {
                return $this->storeSidang($request);
            }
            return $this->storeByPembimbing($request);
        }

        abort_unless(auth()->user()->role === 'panitia', 403);
        $data = $this->validateJadwal($request);
        abort_unless($this->allBimbinganSiswaIds()->contains((int) $data['siswa_id']), 422, 'Siswa belum terdaftar dalam kelompok bimbingan pembekalan PKL.');
        if ($data['jenis'] === 'sidang') {
            $period = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->firstOrFail();
            $eligibility = $this->sidangEligibility(collect([Siswa::findOrFail($data['siswa_id'])]), $period);
            abort_if($eligibility, 422, 'Siswa belum dapat dijadwalkan sidang: ' . implode(', ', array_values($eligibility)) . '.');
        }
        $data['pembimbing_id'] = $this->pembimbingUntukSiswa(Siswa::with(['kelompokBimbingan.pembimbing', 'kelompokBimbingan.pembimbings', 'pembimbingBimbingan'])->findOrFail($data['siswa_id']));
        if ($data['jenis'] === 'sidang') {
            $mulai = Carbon::parse($data['tanggal'] . ' ' . $data['jam_mulai']);
            $selesai = $mulai->copy()->addMinutes(JadwalSidang::DURASI_SIDANG_MENIT);
            $diluar = JamKerjaSidang::validasiSlot($mulai, $selesai);
            abort_if($diluar, 422, $diluar);
            $bentrok = $this->cariBentrokSidang(
                $mulai,
                $selesai->copy()->addMinutes(JadwalSidang::ISTIRAHAT_SIDANG_MENIT),
                $data['pembimbing_id'],
                $data['ruangan_sidang_id'] ?? null,
                JadwalSidang::where('siswa_id', $data['siswa_id'])->where('jenis', 'sidang')->pluck('id')->all()
            );
            abort_if($bentrok, 422, $bentrok);

            $sameDaySchedules = JadwalSidang::where('pkl_period_id', PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->value('id'))
                ->where('jenis', 'sidang')
                ->where('status', '!=', 'dibatalkan')
                ->whereDate('tanggal', $mulai->toDateString())
                ->get(['pembimbing_id', 'ruangan_sidang_id']);
            $teacherRoom = $sameDaySchedules->firstWhere('pembimbing_id', $data['pembimbing_id']);
            abort_if(
                $teacherRoom && (int) $teacherRoom->ruangan_sidang_id !== (int) $data['ruangan_sidang_id'],
                422,
                'Guru tersebut sudah ditempatkan di ruangan lain pada tanggal yang sama.'
            );
            $roomTeacher = $sameDaySchedules->firstWhere('ruangan_sidang_id', $data['ruangan_sidang_id']);
            abort_if(
                $roomTeacher && (int) $roomTeacher->pembimbing_id !== (int) $data['pembimbing_id'],
                422,
                'Ruangan tersebut sudah digunakan guru lain pada tanggal yang sama.'
            );

            $data['terkunci'] = true;
            $data['jeda_menit'] = JadwalSidang::ISTIRAHAT_SIDANG_MENIT;
            $data['jam_selesai'] = $selesai->format('H:i');
        }
        JadwalSidang::updateOrCreate(['siswa_id' => $data['siswa_id'], 'jenis' => $data['jenis']], $data);
        return response()->json(['success' => true]);
    }

    public function storeSidang(Request $request)
    {
        abort_unless(auth()->user()->role === 'pembimbing', 403);
        $data = $request->validate([
            'siswa_id' => ['required', 'exists:siswa,id'],
            'jadwal_id' => ['nullable', 'integer', 'exists:jadwal_sidangs,id'],
            'ruangan_sidang_id' => ['required', 'exists:ruangan_sidangs,id'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);
        $pembimbingId = $this->pembimbingId();
        abort_unless($this->siswaBimbinganIds($pembimbingId)->contains((int) $data['siswa_id']), 403, 'Siswa bukan siswa bimbingan Anda.');
        $period = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->firstOrFail();
        $siswa = Siswa::findOrFail($data['siswa_id']);
        $eligibility = $this->sidangEligibility(collect([$siswa]), $period);
        abort_if($eligibility, 422, 'Siswa belum dapat dijadwalkan sidang: ' . implode(', ', array_values($eligibility)) . '.');
        if (!empty($data['jadwal_id'])) {
            abort_unless(JadwalSidang::whereKey($data['jadwal_id'])->where('pembimbing_id', $pembimbingId)->where('jenis', 'sidang')->exists(), 403);
        }
        $schedule = $this->scheduleService->save($data, $pembimbingId, auth()->id(), $data['jadwal_id'] ?? null);
        return response()->json(['success' => true, 'message' => 'Jadwal sidang berhasil disimpan.', 'id' => $schedule->id]);
    }

    public function cancelSidang(Request $request, JadwalSidang $jadwal)
    {
        abort_unless(in_array(auth()->user()->role, ['panitia', 'pembimbing'], true), 403);
        if (auth()->user()->role === 'pembimbing') abort_unless((int) $jadwal->pembimbing_id === $this->pembimbingId(), 403);
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:2000']]);
        $this->scheduleService->cancel($jadwal, auth()->id(), $data['alasan']);
        return response()->json(['success' => true, 'message' => 'Jadwal sidang dibatalkan. Slot kembali tersedia.']);
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $jadwal = JadwalSidang::findOrFail($id);
        abort_if($jadwal->status === 'dibatalkan', 422, 'Jadwal yang dibatalkan tidak dapat diubah.');
        $data = $this->validateJadwal($request);
        $data['siswa_id'] = $jadwal->siswa_id;
        $data['pembimbing_id'] = $data['pembimbing_id'] ?: $jadwal->pembimbing_id;
        if ($data['jenis'] === 'sidang') {
            $period = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->firstOrFail();
            $eligibility = $this->sidangEligibility(collect([Siswa::findOrFail($jadwal->siswa_id)]), $period);
            abort_if($eligibility, 422, 'Siswa belum dapat dijadwalkan sidang: ' . implode(', ', array_values($eligibility)) . '.');
            abort_if(empty($data['ruangan_sidang_id']), 422, 'Ruangan wajib dipilih untuk jadwal sidang.');
            $mulai = Carbon::parse($data['tanggal'] . ' ' . $data['jam_mulai']);
            $selesai = $mulai->copy()->addMinutes(JadwalSidang::DURASI_SIDANG_MENIT);
            $diluar = JamKerjaSidang::validasiSlot($mulai, $selesai);
            abort_if($diluar, 422, $diluar);
            $bentrok = $this->cariBentrokSidang(
                $mulai,
                $selesai->copy()->addMinutes(JadwalSidang::ISTIRAHAT_SIDANG_MENIT),
                $data['pembimbing_id'],
                $data['ruangan_sidang_id'] ?? null,
                [$jadwal->id]
            );
            abort_if($bentrok, 422, $bentrok);

            $data['terkunci'] = true;
            $data['jeda_menit'] = JadwalSidang::ISTIRAHAT_SIDANG_MENIT;
            $data['jam_selesai'] = $selesai->format('H:i');
        }
        $jadwal->update($data);

        return response()->json(['success' => true]);
    }

    /**
     * Panitia membuka kunci waktu/ruangan jadwal agar bisa diubah atau dihapus.
     * Jadwal yang dibuka tetap menahan ruangan dan pembimbingnya sampai diubah atau dihapus,
     * dan terkunci lagi otomatis begitu jadwal sidang disimpan ulang.
     */
    public function bukaKunci(Request $request)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $dibuka = JadwalSidang::whereIn('id', $data['ids'])->where('terkunci', true)->update(['terkunci' => false]);
        abort_if($dibuka === 0, 422, 'Tidak ada jadwal terkunci yang dibuka.');

        return response()->json([
            'success' => true,
            'message' => "{$dibuka} jadwal berhasil dibuka kuncinya. Silakan ubah atau hapus jadwalnya.",
        ]);
    }

    public function destroy($id)
    {
        $role = auth()->user()->role;
        abort_unless(in_array($role, ['panitia', 'pembimbing'], true), 403);

        $jadwal = JadwalSidang::findOrFail($id);
        abort_if($jadwal->terkunci, 422, 'Jadwal yang sudah terkunci tidak dapat dihapus.');

        if ($role === 'pembimbing') {
            abort_unless(
                $jadwal->jenis === 'bimbingan'
                    && $this->siswaBimbinganIds($this->pembimbingId())->contains((int) $jadwal->siswa_id),
                403,
                'Anda hanya dapat menghapus jadwal bimbingan siswa bimbingan Anda.'
            );
        }

        $jadwal->delete();

        return response()->json(['success' => true]);
    }

    public function cancelBimbingan($id)
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['pembimbing', 'siswa'], true), 403);

        $jadwal = JadwalSidang::findOrFail($id);
        abort_if($jadwal->jenis !== 'bimbingan', 422, 'Hanya jadwal bimbingan PKL yang dapat dibatalkan.');
        abort_if($jadwal->status === 'dibatalkan', 422, 'Jadwal bimbingan sudah dibatalkan.');

        if ($user->role === 'pembimbing') {
            abort_unless(
                (int) $jadwal->pembimbing_id === $this->pembimbingId()
                    && $this->siswaBimbinganIds($this->pembimbingId())->contains((int) $jadwal->siswa_id),
                403,
                'Anda hanya dapat mengeluarkan siswa dari jadwal bimbingan Anda.'
            );
        } else {
            abort_unless((int) $jadwal->siswa_id === (int) $this->currentSiswa()->id, 403);
        }

        $jadwal->delete();

        return response()->json([
            'success' => true,
            'message' => $user->role === 'pembimbing'
                ? 'Siswa berhasil dikeluarkan dari jadwal bimbingan.'
                : 'Jadwal bimbingan berhasil dibatalkan.',
        ]);
    }

    public function bulkDestroy(Request $request)
    {
        $role = auth()->user()->role;
        abort_unless(in_array($role, ['panitia', 'pembimbing'], true), 403);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $query = JadwalSidang::whereIn('id', $data['ids'])
            ->where(fn ($q) => $q->where('terkunci', false)->orWhereNull('terkunci'));

        if ($role === 'pembimbing') {
            $query->where('jenis', 'bimbingan')
                ->whereIn('siswa_id', $this->siswaBimbinganIds($this->pembimbingId()));
        }

        $dihapus = $query->delete();
        $dilewati = count($data['ids']) - $dihapus;

        return response()->json([
            'success' => true,
            'message' => "{$dihapus} jadwal berhasil dihapus."
                . ($dilewati > 0 ? " {$dilewati} jadwal dilewati (terkunci atau bukan milik Anda)." : ''),
        ]);
    }

    public function resetAll(Request $request)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $data = $request->validate([
            'jenis' => ['nullable', Rule::in(['bimbingan', 'sidang'])],
        ]);
        $periodId = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->value('id');

        $query = JadwalSidang::where('status', '!=', 'dibatalkan')
            ->when($data['jenis'] ?? null, fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->where(function ($q) use ($periodId) {
                $q->where('pkl_period_id', $periodId)->orWhereNull('pkl_period_id');
            });
        $dihapus = $query->delete();

        return response()->json([
            'success' => true,
            'message' => $dihapus . ' jadwal berhasil direset' . (($data['jenis'] ?? null) ? ' untuk jenis ' . $data['jenis'] : '') . '.',
        ]);
    }

    public function resetStudent(Request $request)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $data = $request->validate([
            'siswa_id' => ['required', 'integer', 'exists:siswa,id'],
            'jenis' => ['nullable', Rule::in(['bimbingan', 'sidang'])],
        ]);
        $periodId = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->value('id');

        $dihapus = JadwalSidang::where('siswa_id', $data['siswa_id'])
            ->where('status', '!=', 'dibatalkan')
            ->when($data['jenis'] ?? null, fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->where(function ($q) use ($periodId) {
                $q->where('pkl_period_id', $periodId)->orWhereNull('pkl_period_id');
            })
            ->delete();

        return response()->json([
            'success' => true,
            'message' => $dihapus . ' jadwal siswa berhasil direset.',
        ]);
    }

    public function generate(Request $request)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $data = $request->validate([
            'jenis' => ['required', Rule::in(['sidang'])],
            'tanggal_mulai' => 'required|date|after_or_equal:today',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'durasi_menit' => 'required|integer|min:10|max:240',
            'jeda_menit' => 'nullable|integer|min:0|max:120',
            'ruangan_ids' => 'nullable|required_if:jenis,sidang|array|min:1',
            'ruangan_ids.*' => 'nullable|exists:ruangan_sidangs,id',
            'lewati_akhir_pekan' => 'nullable|boolean',
            'timpa_jadwal' => 'nullable|boolean',
            'pembimbing_id' => ['nullable', 'integer', 'exists:pembimbings,id'],
            'progress_token' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        $jenis = $data['jenis'];
        $lewatiAkhirPekan = (bool) ($data['lewati_akhir_pekan'] ?? true);

        if ($jenis === 'sidang') {
            abort_if(
                $data['jam_mulai'] < JamKerjaSidang::MULAI || $data['jam_selesai'] > JamKerjaSidang::SELESAI,
                422,
                'Jam sidang harus berada dalam jam kerja sekolah ' . JamKerjaSidang::MULAI . '–' . JamKerjaSidang::SELESAI . '.'
            );
        }

        $period = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->firstOrFail();
        $ruanganIds = collect($data['ruangan_ids'] ?? [null])->map(fn ($id) => $id ? (int) $id : null)->values();
        $tanggalAwal = Carbon::parse($data['tanggal_mulai'])->startOfDay();
        $tanggalAkhir = $tanggalAwal->copy()->addDays(365);
        $jamMulaiHari = $data['jam_mulai'];
        $jamAkhirHari = $data['jam_selesai'];
        $durasi = $jenis === 'sidang' ? JadwalSidang::DURASI_SIDANG_MENIT : (int) $data['durasi_menit'];
        $jeda = (int) ($data['jeda_menit'] ?? 0);
        $dibuat = 0;
        $dilewatiBelumSiap = [];
        $tanggalTerakhir = null;
        $progressKey = $this->generationProgressKey($data['progress_token']);
        Cache::put($progressKey, [
            'status' => 'preparing',
            'percentage' => 2,
            'processed' => 0,
            'total' => 0,
            'message' => 'Menyiapkan data siswa dan jadwal...',
        ], now()->addMinutes(30));

        try {
            DB::transaction(function () use ($data, $jenis, $period, $ruanganIds, $tanggalAwal, $tanggalAkhir, $jamMulaiHari, $jamAkhirHari, $durasi, $jeda, $lewatiAkhirPekan, $progressKey, &$dibuat, &$tanggalTerakhir, &$dilewatiBelumSiap) {
            if ($jenis === 'sidang') {
                RuanganSidang::whereIn('id', $ruanganIds->filter())->lockForUpdate()->get();
            }

            if (!empty($data['timpa_jadwal'])) {
                JadwalSidang::where('jenis', $jenis)
                    ->where(fn ($q) => $q->where('pkl_period_id', $period->id)->orWhereNull('pkl_period_id'))
                    ->when($data['pembimbing_id'] ?? null, fn ($query, $pembimbingId) => $query->where('pembimbing_id', $pembimbingId))
                    ->delete();
            }

            $sudahTerjadwal = JadwalSidang::where('jenis', $jenis)
                ->where('status', '!=', 'dibatalkan')
                ->pluck('siswa_id');
            $siswaList = Siswa::with(['kelompokBimbingan.pembimbing', 'kelompokBimbingan.pembimbings', 'pembimbingBimbingan'])
                ->whereIn('id', $this->allBimbinganSiswaIds())
                ->whereNotIn('id', $sudahTerjadwal)
                ->orderBy('kelas_id')
                ->orderBy('nama_siswa')
                ->get();

            if (!empty($data['pembimbing_id'])) {
                $pembimbingId = (int) $data['pembimbing_id'];
                $siswaList = $siswaList->filter(
                    fn ($siswa) => (int) $this->pembimbingUntukSiswa($siswa) === $pembimbingId
                )->values();
            }

            if ($jenis === 'sidang') {
                $kesiapan = $this->sidangEligibility($siswaList, $period);
                $siswaList = $siswaList->filter(function ($siswa) use ($kesiapan, &$dilewatiBelumSiap) {
                    $reason = $kesiapan[$siswa->id] ?? null;
                    if ($reason) {
                        $dilewatiBelumSiap[$siswa->id] = $siswa->nama_siswa . ' (' . $reason . ')';
                        return false;
                    }
                    return true;
                })->values();
            }

            abort_if($siswaList->isEmpty(), 422, $jenis === 'sidang' && $dilewatiBelumSiap
                ? 'Tidak ada siswa yang siap dijadwalkan. Bimbingan harus selesai, checklist 12 item lengkap, dan penilaian jurnal September–November harus final serta lengkap. Siswa dilewati: ' . implode(', ', array_values($dilewatiBelumSiap)) . '.'
                : 'Semua siswa sudah memiliki jadwal ' . $jenis . '.');

            $tanpaPembimbing = $siswaList->filter(fn ($siswa) => !$this->pembimbingUntukSiswa($siswa));
            abort_if($tanpaPembimbing->isNotEmpty(), 422, 'Ada siswa yang belum memiliki guru pembimbing: ' . $tanpaPembimbing->pluck('nama_siswa')->take(5)->implode(', ') . '.');

            $total = $siswaList->count();
            Cache::put($progressKey, [
                'status' => 'running',
                'percentage' => 5,
                'processed' => 0,
                'total' => $total,
                'message' => "Mulai menyusun jadwal untuk {$total} siswa..."
                    . (count($dilewatiBelumSiap) ? ' ' . count($dilewatiBelumSiap) . ' siswa belum memenuhi syarat bimbingan/jurnal dan dilewati.' : ''),
            ], now()->addMinutes(30));

            $terpakai = JadwalSidang::where('status', '!=', 'dibatalkan')
                ->where('jenis', $jenis)
                ->where(fn ($query) => $query->where('pkl_period_id', $period->id)->orWhereNull('pkl_period_id'))
                ->whereDate('tanggal', '>=', $tanggalAwal->toDateString())
                ->whereDate('tanggal', '<=', $tanggalAkhir->toDateString())
                ->lockForUpdate()
                ->get();

            // Satu ruangan pada satu hari hanya dipakai oleh satu pembimbing.
            // Nilai -1 menandakan data lama pada ruangan/hari tersebut sudah
            // berisi lebih dari satu pembimbing sehingga tidak boleh ditambah.
            $roomDayOwners = [];
            foreach ($terpakai as $existing) {
                if (!$existing->ruangan_sidang_id) continue;
                $dateKey = $existing->tanggal->format('Y-m-d');
                $roomId = (int) $existing->ruangan_sidang_id;
                $teacherId = (int) $existing->pembimbing_id;
                $currentOwner = $roomDayOwners[$roomId][$dateKey] ?? null;
                $roomDayOwners[$roomId][$dateKey] = $currentOwner === null || $currentOwner === $teacherId
                    ? $teacherId
                    : -1;
            }

            $studentsByTeacher = $siswaList->groupBy(fn ($siswa) => $this->pembimbingUntukSiswa($siswa));

            foreach ($studentsByTeacher as $pembimbingId => $teacherStudents) {
                $pembimbingId = (int) $pembimbingId;
                $teacher = Pembimbing::with('jurusan')->find($pembimbingId);
                abort_unless($teacher, 422, 'Data guru pembimbing tidak ditemukan.');
                $assignedRoomId = null;
                $tanggal = null;
                $mulai = null;

                // Jika pembimbing sudah mempunyai jadwal, lanjutkan pada
                // ruangan yang sama. Jika belum, cari ruangan/hari paling awal.
                $existingRoomId = $jenis === 'sidang'
                    ? $terpakai->where('pembimbing_id', $pembimbingId)
                        ->whereNotNull('ruangan_sidang_id')
                        ->pluck('ruangan_sidang_id')
                        ->first()
                    : null;
                $preferredRooms = $this->preferredGenerationRooms($teacher, $ruanganIds);
                $candidateRooms = $existingRoomId
                    ? collect([(int) $existingRoomId])->merge($preferredRooms)->unique()->values()
                    : $preferredRooms;

                for ($offsetHari = 0; $offsetHari <= $tanggalAwal->diffInDays($tanggalAkhir) && !$tanggal; $offsetHari++) {
                    $candidateDate = $tanggalAwal->copy()->addDays($offsetHari);
                    if ($lewatiAkhirPekan && $candidateDate->isWeekend()) continue;

                    foreach ($candidateRooms as $candidateRoomId) {
                        $dateKey = $candidateDate->toDateString();
                        $owner = $candidateRoomId ? ($roomDayOwners[(int) $candidateRoomId][$dateKey] ?? null) : null;
                        if ($owner !== null && $owner !== $pembimbingId) continue;

                        $candidateStart = Carbon::parse($dateKey . ' ' . $jamMulaiHari);
                        $sameTeacherDay = $terpakai->filter(fn ($jadwal) =>
                            (int) $jadwal->pembimbing_id === $pembimbingId
                            && (int) $jadwal->ruangan_sidang_id === (int) $candidateRoomId
                            && $jadwal->tanggal->format('Y-m-d') === $dateKey
                        );
                        if ($sameTeacherDay->isNotEmpty()) {
                            $lastSchedule = $sameTeacherDay->sortByDesc('jam_selesai')->first();
                            $candidateStart = Carbon::parse($dateKey . ' ' . $lastSchedule->jam_selesai)
                                ->addMinutes((int) $lastSchedule->jeda_menit);
                        }
                        if ($jenis === 'sidang') $candidateStart = JamKerjaSidang::geser($candidateStart, $durasi);
                        $candidateEnd = $candidateStart->copy()->addMinutes($durasi);
                        if ($candidateEnd->format('H:i') > $jamAkhirHari) continue;
                        if ($this->generationSlotConflicts($terpakai, $candidateDate, $candidateStart, $candidateEnd->copy()->addMinutes($jeda), $pembimbingId, $candidateRoomId)) continue;

                        $assignedRoomId = $candidateRoomId;
                        $tanggal = $candidateDate;
                        $mulai = $candidateStart;
                        break;
                    }
                }

                abort_unless($tanggal, 422, 'Sistem tidak menemukan slot sidang untuk pembimbing '
                    . ($teacher->nama_pembimbing ?? ('#' . $pembimbingId))
                    . ' dalam 365 hari ke depan. Periksa ruangan yang dipilih dan jadwal sidang yang masih aktif.');

                foreach ($teacherStudents as $siswa) {
                    $berhasil = false;

                    for ($attempt = 0; $attempt <= $tanggalAwal->diffInDays($tanggalAkhir) && !$berhasil; $attempt++) {
                        if ($tanggal->gt($tanggalAkhir)) {
                            break;
                        }
                        if ($lewatiAkhirPekan && $tanggal->isWeekend()) {
                            $tanggal->addDay();
                            $mulai = Carbon::parse($tanggal->toDateString() . ' ' . $jamMulaiHari);
                            continue;
                        }

                        $dateKey = $tanggal->toDateString();
                        $owner = $assignedRoomId ? ($roomDayOwners[(int) $assignedRoomId][$dateKey] ?? null) : null;
                        if ($owner !== null && $owner !== $pembimbingId) {
                            $tanggal->addDay();
                            $mulai = Carbon::parse($tanggal->toDateString() . ' ' . $jamMulaiHari);
                            continue;
                        }

                        if ($jenis === 'sidang') $mulai = JamKerjaSidang::geser($mulai, $durasi);
                        $selesai = $mulai->copy()->addMinutes($durasi);
                        $akhirBlok = $selesai->copy()->addMinutes($jeda);

                        // Hari penuh atau ada jadwal lama di tengah rangkaian:
                        // lanjutkan seluruh sisa kelompok ke hari berikutnya,
                        // bukan melompat ke jam kosong lain pada hari yang sama.
                        if ($selesai->format('H:i') > $jamAkhirHari
                            || $this->generationSlotConflicts($terpakai, $tanggal, $mulai, $akhirBlok, $pembimbingId, $assignedRoomId)) {
                            $tanggal->addDay();
                            $mulai = Carbon::parse($tanggal->toDateString() . ' ' . $jamMulaiHari);
                            continue;
                        }

                        $jadwal = JadwalSidang::create([
                            'pkl_period_id' => $period->id,
                            'siswa_id' => $siswa->id,
                            'pembimbing_id' => $pembimbingId,
                            'ruangan_sidang_id' => $assignedRoomId,
                            'jenis' => $jenis,
                            'terkunci' => $jenis === 'sidang',
                            'jeda_menit' => $jeda,
                            'tanggal' => $dateKey,
                            'jam_mulai' => $mulai->format('H:i'),
                            'jam_selesai' => $selesai->format('H:i'),
                            'status' => 'terjadwal',
                            'active_slot_key' => $jenis === 'sidang' ? implode('|', [$period->id, $assignedRoomId, $dateKey, $mulai->format('H:i')]) : null,
                            'dibuat_oleh' => auth()->id(),
                            'catatan' => 'Dibuat otomatis oleh sistem',
                        ]);
                        $terpakai->push($jadwal);
                        if ($assignedRoomId) $roomDayOwners[(int) $assignedRoomId][$dateKey] = $pembimbingId;
                        $dibuat++;
                        $tanggalTerakhir = $tanggal->copy();
                        $mulai = $selesai->copy()->addMinutes($jeda);
                        $berhasil = true;
                    }

                    abort_unless($tanggal->lte($tanggalAkhir), 422, 'Rentang tanggal selesai sebelum semua siswa terjadwal. Siswa berikutnya yang belum mendapat slot: ' . $siswa->nama_siswa . '.');
                abort_unless($berhasil, 422, 'Sistem tidak menemukan rangkaian jadwal untuk ' . $siswa->nama_siswa . ' dalam rentang tanggal yang dipilih.');

                    Cache::put($progressKey, [
                        'status' => 'running',
                        'percentage' => min(95, 5 + (int) floor(($dibuat / $total) * 90)),
                        'processed' => $dibuat,
                        'total' => $total,
                        'message' => "Menjadwalkan {$dibuat} dari {$total} siswa...",
                    ], now()->addMinutes(30));
                }
            }
            });
        } catch (Throwable $exception) {
            Cache::put($progressKey, [
                'status' => 'failed',
                'percentage' => 0,
                'processed' => $dibuat,
                'total' => 0,
                'message' => $exception->getMessage(),
            ], now()->addMinutes(10));
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage() ?: 'Jadwal tidak dapat digenerate pada rentang tanggal tersebut.',
            ], 422);
        }

        Cache::put($progressKey, [
            'status' => 'completed',
            'percentage' => 100,
            'processed' => $dibuat,
            'total' => $dibuat,
            'message' => "Selesai membuat {$dibuat} jadwal.",
        ], now()->addMinutes(10));

        return response()->json([
            'success' => true,
                'message' => "Berhasil membuat {$dibuat} jadwal {$jenis} otomatis dari {$tanggalAwal->format('d/m/Y')} sampai {$tanggalTerakhir?->format('d/m/Y')} tanpa bentrok guru dan ruangan."
                    . (count($dilewatiBelumSiap) ? ' ' . count($dilewatiBelumSiap) . ' siswa dilewati karena bimbingan atau jurnal belum memenuhi syarat.' : ''),
        ]);
    }

    public function generationProgress(string $token)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        abort_unless((bool) preg_match('/^[A-Za-z0-9_-]{1,100}$/', $token), 422);

        return response()->json(Cache::get($this->generationProgressKey($token), [
            'status' => 'waiting',
            'percentage' => 0,
            'processed' => 0,
            'total' => 0,
            'message' => 'Menunggu proses dimulai...',
        ]));
    }

    private function generationProgressKey(string $token): string
    {
        return 'sidang-generation:' . auth()->id() . ':' . hash('sha256', $token);
    }

    private function generationSlotConflicts($schedules, Carbon $tanggal, Carbon $mulai, Carbon $akhir, int $pembimbingId, ?int $ruanganId): bool
    {
        return $schedules->contains(function ($jadwal) use ($tanggal, $mulai, $akhir, $pembimbingId, $ruanganId) {
            if (!$jadwal->tanggal || $jadwal->tanggal->format('Y-m-d') !== $tanggal->toDateString()) {
                return false;
            }

            $sameTeacher = (int) $jadwal->pembimbing_id === $pembimbingId;
            $sameRoom = $ruanganId !== null && (int) $jadwal->ruangan_sidang_id === $ruanganId;
            if (!$sameTeacher && !$sameRoom) return false;

            $awalLama = Carbon::parse($tanggal->toDateString() . ' ' . $jadwal->jam_mulai);
            $akhirLama = Carbon::parse($tanggal->toDateString() . ' ' . $jadwal->jam_selesai)
                ->addMinutes((int) $jadwal->jeda_menit);

            return $awalLama->lt($akhir) && $akhirLama->gt($mulai);
        });
    }

    private function preferredGenerationRooms(Pembimbing $teacher, $selectedRoomIds)
    {
        $rooms = RuanganSidang::whereIn('id', $selectedRoomIds->filter())->get()->keyBy('id');
        $ordered = $selectedRoomIds->map(fn ($id) => $id === null ? null : (int) $id)->unique()->values();
        $isProductive = $teacher->jenis_guru === 'guru_produktif';
        $isAdaptive = $teacher->jenis_guru === 'adaptif_normatif';

        if (!$isProductive && !$isAdaptive) return $ordered;

        $gor = $ordered->filter(fn ($id) => $this->isRoomNamed($rooms->get($id)?->nama_ruangan, ['gor']))->values();
        $workshops = $ordered->filter(fn ($id) => $this->isRoomNamed($rooms->get($id)?->nama_ruangan, ['lab', 'bengkel']))->values();

        if ($isAdaptive) {
            // Guru adaptif-normatif diprioritaskan ke GOR. Bila GOR telah
            // ditempati kelompok lain pada hari tersebut, algoritma akan
            // mencoba lab/bengkel berikutnya.
            return $gor->merge($workshops)->merge($ordered->diff($gor)->diff($workshops))->values();
        }

        $jurusan = strtolower(trim((string) ($teacher->jurusan?->kode_jurusan ?: $teacher->jurusan?->nama_jurusan)));
        $productiveRoom = $ordered->filter(function ($id) use ($rooms, $jurusan) {
            $roomName = strtolower((string) $rooms->get($id)?->nama_ruangan);
            if ($jurusan === '') return false;

            $aliases = match (true) {
                str_contains($jurusan, 'tkj') || str_contains($jurusan, 'teknik komputer') => ['tkj', 'rps'],
                str_contains($jurusan, 'tkr') || str_contains($jurusan, 'kendaraan ringan') => ['tkr'],
                str_contains($jurusan, 'dkv') || str_contains($jurusan, 'desain komunikasi') => ['dkv'],
                str_contains($jurusan, 'mplb') || str_contains($jurusan, 'manajemen perkantoran') => ['mp', 'mplb'],
                default => [],
            };
            if (collect($aliases)->contains(fn ($alias) => str_contains($roomName, $alias))) return true;

            // Nama ruang seperti "RPS TKJ", "Bengkel TKR", "Lab DKV",
            // atau "Lab MP" akan mengikuti jurusan guru produktif.
            $tokens = preg_split('/[^a-z0-9]+/i', $jurusan, -1, PREG_SPLIT_NO_EMPTY);
            return collect($tokens)->contains(fn ($token) => strlen($token) >= 2 && str_contains($roomName, $token));
        })->values();
        $otherWorkspaces = $workshops->diff($productiveRoom)->values();

        // Ruang jurusan sendiri paling utama, lalu lab/bengkel lain sebagai
        // cadangan apabila ruang utama penuh, kemudian ruang lain terpilih.
        return $productiveRoom->merge($otherWorkspaces)->merge($ordered->diff($productiveRoom)->diff($otherWorkspaces))->values();
    }

    private function isRoomNamed(?string $name, array $keywords): bool
    {
        $normalized = strtolower((string) $name);
        return collect($keywords)->contains(fn ($keyword) => str_contains($normalized, strtolower($keyword)));
    }

    private function validateJadwal(Request $request): array
    {
        return $request->validate([
            'siswa_id' => 'required|exists:siswa,id',
            'pembimbing_id' => 'nullable|exists:pembimbings,id',
            'ruangan_sidang_id' => 'nullable|exists:ruangan_sidangs,id',
            'jenis' => ['required', Rule::in(['bimbingan', 'sidang'])],
            'tanggal' => 'required|date',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'catatan' => 'nullable|string',
        ]);
    }

    private function storeByPembimbing(Request $request)
    {
        if ($request->boolean('bulk')) {
            return $this->storeBulkBimbingan($request);
        }

        $jenis = $request->input('jenis');
        abort_unless(in_array($jenis, ['bimbingan', 'sidang'], true), 422, 'Jenis jadwal tidak valid.');

        $data = $request->validate([
            'jenis' => ['required', Rule::in(['bimbingan', 'sidang'])],
            'jadwal_id' => ['nullable', 'exists:jadwal_sidangs,id'],
            'siswa_id' => ['required', 'exists:siswa,id'],
            'ruangan_sidang_id' => [$jenis === 'sidang' ? 'required' : 'nullable', 'exists:ruangan_sidangs,id'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'durasi_menit' => [$jenis === 'bimbingan' ? 'required' : 'nullable', 'integer', 'min:1', 'max:480'],
            'jeda_menit' => ['nullable', 'integer', 'min:0', 'max:120'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $pembimbingId = $this->pembimbingId();
        $siswaIds = $this->siswaBimbinganIds($pembimbingId);
        abort_unless($siswaIds->contains((int) $data['siswa_id']), 422, 'Siswa bukan bagian dari bimbingan pembekalan Anda.');
        if ($jenis === 'sidang') {
            $period = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->firstOrFail();
            $eligibility = $this->sidangEligibility(collect([Siswa::findOrFail($data['siswa_id'])]), $period);
            abort_if($eligibility, 422, 'Siswa belum dapat dijadwalkan sidang: ' . implode(', ', array_values($eligibility)) . '.');
        }

        $tanggal = Carbon::parse($data['tanggal']);
        $mulai = Carbon::parse($data['tanggal'] . ' ' . $data['jam_mulai']);
        $durasi = $jenis === 'sidang' ? JadwalSidang::DURASI_SIDANG_MENIT : (int) $data['durasi_menit'];
        $jeda = $jenis === 'sidang' ? JadwalSidang::ISTIRAHAT_SIDANG_MENIT : (int) ($data['jeda_menit'] ?? 0);
        $ruanganId = $data['ruangan_sidang_id'] ?? null;
        $selesai = $mulai->copy()->addMinutes($durasi);
        $jadwalId = $data['jadwal_id'] ?? null;

        // Jadwal lama yang diedit harus milik siswa & jenis yang sama.
        $jadwalLama = $jadwalId
            ? JadwalSidang::where('id', $jadwalId)
                ->where('siswa_id', $data['siswa_id'])
                ->where('jenis', $jenis)
                ->first()
            : null;
        abort_if($jadwalLama?->terkunci, 422, 'Jadwal yang sudah terkunci tidak dapat diubah.');

        if ($jenis === 'sidang' && !$jadwalLama && JadwalSidang::where('jenis', 'sidang')
            ->where('siswa_id', $data['siswa_id'])
            ->exists()) {
            abort(422, 'Siswa sudah memiliki jadwal sidang yang terkunci.');
        }

        if ($jenis === 'sidang') {
            $diluar = JamKerjaSidang::validasiSlot($mulai, $selesai);
            abort_if($diluar, 422, $diluar);
            $bentrok = $this->cariBentrokSidang(
                $mulai,
                $selesai->copy()->addMinutes(JadwalSidang::ISTIRAHAT_SIDANG_MENIT),
                $pembimbingId,
                $ruanganId,
                array_filter([$jadwalLama?->id])
            );
            abort_if($bentrok, 422, $bentrok);
        } else {
            $bentrok = $this->cariBentrokSidang($mulai, $selesai, $pembimbingId, $ruanganId, array_filter([$jadwalLama?->id]));
            abort_if($bentrok, 422, $bentrok);
        }

        $values = [
            'siswa_id' => (int) $data['siswa_id'],
            'pembimbing_id' => $pembimbingId,
            'ruangan_sidang_id' => $ruanganId,
            'jenis' => $jenis,
            'terkunci' => $jenis === 'sidang',
            'jeda_menit' => $jeda,
            'tanggal' => $tanggal->toDateString(),
            'jam_mulai' => $mulai->format('H:i'),
            'jam_selesai' => $selesai->format('H:i'),
            'catatan' => $data['catatan'] ?? null,
        ];

        if ($jadwalLama) {
            $jadwalLama->update($values);
        } elseif ($jenis === 'sidang') {
            JadwalSidang::updateOrCreate(['siswa_id' => (int) $data['siswa_id'], 'jenis' => 'sidang'], $values);
        } else {
            // Bimbingan boleh lebih dari satu jadwal, termasuk beberapa sesi di hari yang sama.
            JadwalSidang::updateOrCreate(
                [
                    'siswa_id' => (int) $data['siswa_id'],
                    'jenis' => 'bimbingan',
                    'tanggal' => $tanggal->toDateString(),
                    'jam_mulai' => $mulai->format('H:i'),
                ],
                $values
            );
        }

        return response()->json([
            'success' => true,
            'message' => $jenis === 'sidang'
                ? 'Jadwal sidang berhasil dibuat dan dikunci (' . JadwalSidang::DURASI_SIDANG_MENIT . ' menit, lalu istirahat ' . JadwalSidang::ISTIRAHAT_SIDANG_MENIT . ' menit).'
                : 'Jadwal bimbingan berhasil disimpan.',
        ]);
    }

    /**
     * Jadwal bimbingan massal oleh pembimbing: berlaku untuk seluruh siswa
     * bimbingannya, bisa satu hari atau rentang beberapa hari.
     */
    private function storeBulkBimbingan(Request $request)
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['bimbingan'])],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'ruangan_sidang_id' => ['nullable', 'exists:ruangan_sidangs,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'siswa_ids' => ['nullable', 'array'],
            'siswa_ids.*' => ['integer'],
        ]);

        $pembimbingId = $this->pembimbingId();
        $siswaIds = $this->siswaBimbinganIds($pembimbingId);
        abort_if($siswaIds->isEmpty(), 422, 'Belum ada siswa yang ditugaskan kepada Anda.');

        // Jika ada siswa terpilih, jadwal hanya berlaku untuk mereka; kosong = semua siswa bimbingan.
        $terpilih = collect($data['siswa_ids'] ?? [])->map(fn ($id) => (int) $id)->unique();
        if ($terpilih->isNotEmpty()) {
            $siswaIds = $siswaIds->map(fn ($id) => (int) $id)->intersect($terpilih)->values();
            abort_if($siswaIds->isEmpty(), 422, 'Siswa terpilih bukan bagian dari bimbingan Anda.');
        }

        $tanggalMulai = Carbon::parse($data['tanggal_mulai']);
        $tanggalSelesai = Carbon::parse($data['tanggal_selesai']);
        $jumlahHari = $tanggalMulai->diffInDays($tanggalSelesai) + 1;
        $dibuat = 0;

        DB::transaction(function () use ($data, $siswaIds, $pembimbingId, $tanggalMulai, $tanggalSelesai, &$dibuat) {
            for ($hari = $tanggalMulai->copy(); $hari->lte($tanggalSelesai); $hari->addDay()) {
                $bentrok = $this->cariBentrokSidang(
                    Carbon::parse($hari->toDateString() . ' ' . $data['jam_mulai']),
                    Carbon::parse($hari->toDateString() . ' ' . $data['jam_selesai']),
                    $pembimbingId,
                    $data['ruangan_sidang_id'] ?? null,
                    [],
                    true
                );
                abort_if($bentrok, 422, $hari->format('d/m/Y') . ': ' . $bentrok);

                foreach ($siswaIds as $siswaId) {
                    JadwalSidang::updateOrCreate(
                        [
                            'siswa_id' => $siswaId,
                            'jenis' => 'bimbingan',
                            'tanggal' => $hari->toDateString(),
                            'jam_mulai' => $data['jam_mulai'],
                        ],
                        [
                            'pembimbing_id' => $pembimbingId,
                            'ruangan_sidang_id' => $data['ruangan_sidang_id'] ?? null,
                            'terkunci' => false,
                            'jeda_menit' => 0,
                            'jam_mulai' => $data['jam_mulai'],
                            'jam_selesai' => $data['jam_selesai'],
                            'catatan' => $data['catatan'] ?? null,
                        ]
                    );
                    $dibuat++;
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Jadwal bimbingan diterapkan ke {$siswaIds->count()} siswa selama {$jumlahHari} hari ({$dibuat} jadwal).",
        ]);
    }

    /**
     * Pembimbing mengatur sidang untuk siswa bimbingannya sekaligus: tiap siswa
     * mendapat DURASI_SIDANG_MENIT berurutan, lalu ruangan dan pembimbing dikunci
     * sampai istirahat ISTIRAHAT_SIDANG_MENIT setelah siswa terakhir selesai.
     */
    public function aturSidang(Request $request)
    {
        abort_unless(auth()->user()->role === 'pembimbing', 403);

        $data = $request->validate([
            'ruangan_sidang_id' => ['required', 'exists:ruangan_sidangs,id'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'siswa_ids' => ['nullable', 'array'],
            'siswa_ids.*' => ['integer'],
        ]);

        $pembimbingId = $this->pembimbingId();
        $siswaIds = $this->siswaBelumSidang($pembimbingId);

        $terpilih = collect($data['siswa_ids'] ?? [])->map(fn ($id) => (int) $id)->unique();
        if ($terpilih->isNotEmpty()) {
            $siswaIds = $siswaIds->intersect($terpilih)->values();
        }
        abort_if($siswaIds->isEmpty(), 422, 'Tidak ada siswa bimbingan Anda yang belum dijadwalkan sidang.');

        $siswaList = Siswa::whereIn('id', $siswaIds)->orderBy('kelas_id')->orderBy('nama_siswa')->get(['id']);
        $period = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->firstOrFail();
        $eligibility = $this->sidangEligibility($siswaList, $period);
        abort_if($eligibility, 422, 'Siswa belum dapat mengikuti sidang: ' . implode(', ', array_values($eligibility)) . '. Bimbingan harus selesai, checklist 12 item lengkap, dan penilaian jurnal September–November harus final serta lengkap.');
        $jumlah = $siswaList->count();
        $ruanganId = (int) $data['ruangan_sidang_id'];

        $mulai = Carbon::parse($data['tanggal'] . ' ' . $data['jam_mulai']);
        $durasi = JadwalSidang::DURASI_SIDANG_MENIT;
        $awalKerja = JamKerjaSidang::pada($mulai, JamKerjaSidang::MULAI);
        $akhirKerja = JamKerjaSidang::pada($mulai, JamKerjaSidang::SELESAI);

        abort_if(
            $mulai->lt($awalKerja) || $mulai->gte($akhirKerja),
            422,
            'Waktu mulai harus di dalam jam kerja sekolah ' . JamKerjaSidang::MULAI . '–' . JamKerjaSidang::SELESAI . '.'
        );

        // Slot yang menabrak istirahat (09.00–09.30) atau shalat dzuhur (12.00–12.30) dimajukan otomatis.
        $slots = JamKerjaSidang::susun($mulai, $jumlah, $durasi);
        $selesai = end($slots)[1];

        if ($selesai->gt($akhirKerja)) {
            $muat = collect($slots)->filter(fn ($slot) => $slot[1]->lte($akhirKerja))->count();
            abort(422, "Waktu sidang {$jumlah} siswa berakhir pukul {$selesai->format('H:i')}, melewati jam kerja sekolah "
                . '(' . JamKerjaSidang::SELESAI . "). Pada waktu mulai ini hanya muat {$muat} siswa. "
                . 'Pilih waktu mulai lebih awal, atau pilih sebagian siswa saja lalu tambah hari untuk sisanya.');
        }

        $terkunciSampai = $selesai->copy()->addMinutes(JadwalSidang::ISTIRAHAT_SIDANG_MENIT);

        DB::transaction(function () use ($siswaList, $slots, $jumlah, $mulai, $terkunciSampai, $pembimbingId, $ruanganId, $data) {
            // Kunci baris ruangan agar dua pembimbing tidak bisa menyimpan slot yang sama bersamaan.
            RuanganSidang::whereKey($ruanganId)->lockForUpdate()->first();

            $bentrok = $this->cariBentrokSidang($mulai, $terkunciSampai, $pembimbingId, $ruanganId);
            abort_if($bentrok, 422, $bentrok);

            foreach ($siswaList->values() as $urutan => $siswa) {
                [$mulaiSiswa, $selesaiSiswa] = $slots[$urutan];

                JadwalSidang::create([
                    'siswa_id' => $siswa->id,
                    'pembimbing_id' => $pembimbingId,
                    'ruangan_sidang_id' => $ruanganId,
                    'jenis' => 'sidang',
                    'terkunci' => true,
                    'jeda_menit' => $urutan === $jumlah - 1 ? JadwalSidang::ISTIRAHAT_SIDANG_MENIT : 0,
                    'tanggal' => $mulai->toDateString(),
                    'jam_mulai' => $mulaiSiswa->format('H:i'),
                    'jam_selesai' => $selesaiSiswa->format('H:i'),
                    'catatan' => $data['catatan'] ?? null,
                ]);
            }
        });

        $ruangan = RuanganSidang::find($ruanganId);
        $awalSidang = $slots[0][0];

        return response()->json([
            'success' => true,
            'message' => "Sidang {$jumlah} siswa dijadwalkan di {$ruangan->nama_ruangan}, "
                . $mulai->locale('id')->translatedFormat('d F Y') . ' pukul ' . $awalSidang->format('H:i') . '–' . $selesai->format('H:i')
                . '. Waktu dan ruangan terkunci sampai ' . $terkunciSampai->format('H:i')
                . ' (istirahat ' . JadwalSidang::ISTIRAHAT_SIDANG_MENIT . ' menit).',
        ]);
    }

    private function siswaBelumSidang(int $pembimbingId)
    {
        $sudah = JadwalSidang::where('jenis', 'sidang')->pluck('siswa_id')->map(fn ($id) => (int) $id);

        return $this->siswaBimbinganIds($pembimbingId)
            ->map(fn ($id) => (int) $id)
            ->diff($sudah)
            ->values();
    }

    private function siswaSiapSidang(int $pembimbingId)
    {
        $period = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->firstOrFail();
        $students = Siswa::with(['kelompokBimbingan.pembimbing', 'kelompokBimbingan.pembimbings', 'pembimbingBimbingan'])
            ->whereIn('id', $this->siswaBimbinganIds($pembimbingId))->get();
        $ineligible = $this->sidangEligibility($students, $period);
        $scheduled = JadwalSidang::where('jenis', 'sidang')->where('status', '!=', 'dibatalkan')
            ->whereIn('siswa_id', $students->pluck('id'))->pluck('siswa_id');

        return $students->pluck('id')->diff(array_keys($ineligible))->diff($scheduled)->values();
    }

    /**
     * Sidang hanya boleh dibuat untuk siswa yang sudah menyelesaikan bimbingan,
     * checklist bimbingan penuh, serta penilaian jurnal September-November
     * yang sudah lengkap dan difinalisasi oleh pembimbing.
     * Mengembalikan daftar alasan per siswa yang belum memenuhi syarat.
     */
    private function sidangEligibility($students, PklPeriod $period): array
    {
        $studentIds = collect($students)->pluck('id')->map(fn ($id) => (int) $id)->values();
        if ($studentIds->isEmpty()) return [];

        $checklists = BimbinganChecklist::where('pkl_period_id', $period->id)
            ->whereIn('siswa_id', $studentIds)
            ->get()
            ->keyBy('siswa_id');
        $journalMonths = JurnalScore::where('pkl_period_id', $period->id)
            ->whereIn('siswa_id', $studentIds)
            ->where('tahun', 2026)
            ->whereIn('bulan', [9, 10, 11])
            ->where('status', 'final')
            ->whereNotNull('nilai')
            ->get()
            ->groupBy('siswa_id');
        $completedGuidance = BimbinganLog::where('pkl_period_id', $period->id)
            ->whereIn('siswa_id', $studentIds)
            ->where('status', 'selesai')
            ->select('siswa_id')
            ->distinct()
            ->pluck('siswa_id')
            ->flip();

        $names = collect($students)->keyBy('id')->map(fn ($student) => $student->nama_siswa ?? ('Siswa #' . $student->id));
        $ineligible = [];
        foreach ($studentIds as $studentId) {
            $reasons = [];
            $items = $checklists->get($studentId)?->items ?? [];
            foreach (BimbinganService::CHECKLIST_ITEMS as $itemId => $_label) {
                if (!filter_var($items[$itemId] ?? $items[(string) $itemId] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    $reasons[] = 'checklist belum lengkap';
                    break;
                }
            }
            if (!$completedGuidance->has($studentId)) {
                $reasons[] = 'bimbingan belum selesai';
            }
            if ($journalMonths->get($studentId, collect())->pluck('bulan')->unique()->count() < 3) {
                $reasons[] = 'jurnal September–November belum final/lengkap';
            }
            if ($reasons) {
                $ineligible[$studentId] = $names->get($studentId) . ': ' . implode(' dan ', $reasons);
            }
        }

        return $ineligible;
    }

    /**
     * Cari jadwal yang bentrok dengan rentang [$mulai, $akhir) di ruangan atau pembimbing yang sama.
     * Jadwal sidang tersimpan ikut menahan waktu istirahat (jeda_menit) setelah jam selesainya.
     * Mengembalikan pesan kesalahan, atau null bila aman.
     */
    private function cariBentrokSidang(Carbon $mulai, Carbon $akhir, ?int $pembimbingId, ?int $ruanganId, array $kecualiIds = [], bool $hanyaSidang = false): ?string
    {
        if (!$pembimbingId && !$ruanganId) {
            return null;
        }

        $tanggal = $mulai->toDateString();
        $rows = JadwalSidang::with(['ruangan', 'pembimbing'])
            ->whereDate('tanggal', $tanggal)
            ->whereNotNull('jam_mulai')
            ->when($hanyaSidang, fn ($query) => $query->where('jenis', 'sidang'))
            ->when($kecualiIds, fn ($query) => $query->whereNotIn('id', $kecualiIds))
            ->where(function ($query) use ($pembimbingId, $ruanganId) {
                if ($pembimbingId) {
                    $query->orWhere('pembimbing_id', $pembimbingId);
                }
                if ($ruanganId) {
                    $query->orWhere('ruangan_sidang_id', $ruanganId);
                }
            })
            ->get();

        foreach ($rows as $row) {
            $rowMulai = Carbon::parse($tanggal . ' ' . $row->jam_mulai);
            $rowAkhir = Carbon::parse($tanggal . ' ' . $row->jam_selesai);
            if ($row->jenis === 'sidang') {
                $rowAkhir->addMinutes((int) $row->jeda_menit);
            }

            if ($rowMulai->lt($akhir) && $rowAkhir->gt($mulai)) {
                $pemilik = $ruanganId && (int) $row->ruangan_sidang_id === $ruanganId
                    ? 'Ruangan ' . ($row->ruangan->nama_ruangan ?? '-')
                    : 'Pembimbing ' . ($row->pembimbing->nama_pembimbing ?? '-');

                $istirahat = $row->jenis === 'sidang' && (int) $row->jeda_menit > 0 ? ' (termasuk istirahat)' : '';

                return "{$pemilik} sudah terpakai pada {$rowMulai->format('H:i')}–{$rowAkhir->format('H:i')}"
                    . $istirahat . '. Pilih waktu atau ruangan lain.';
            }
        }

        return null;
    }

    private function siswaBimbinganIds(int $pembimbingId)
    {
        $fromGroups = DB::table('kelompok_bimbingan_siswa as kbs')
            ->join('kelompok_bimbingan as kb', 'kb.id', '=', 'kbs.kelompok_bimbingan_id')
            ->where(function ($query) use ($pembimbingId) {
                $query->where('kb.pembimbing_id', $pembimbingId)
                    ->orWhereExists(function ($subQuery) use ($pembimbingId) {
                        $subQuery->select(DB::raw(1))
                            ->from('kelompok_bimbingan_pembimbing as kbp')
                            ->whereColumn('kbp.kelompok_bimbingan_id', 'kb.id')
                            ->where('kbp.pembimbing_id', $pembimbingId);
                    });
            })
            ->distinct()
            ->pluck('kbs.siswa_id');

        $direct = Pembimbing::find($pembimbingId)?->siswaBimbingan()->pluck('siswa.id') ?? collect();

        return $fromGroups->merge($direct)->unique()->values();
    }

    /**
     * Siswa yang sudah mempunyai penugasan bimbingan pada pembekalan PKL.
     * Jadwal tidak dibuat untuk siswa di luar penugasan tersebut.
     */
    private function allBimbinganSiswaIds()
    {
        return Siswa::query()
            ->whereHas('kelompokBimbingan')
            ->orWhereHas('pembimbingBimbingan')
            ->pluck('id');
    }

    private function pembimbingUntukSiswa(Siswa $siswa): ?int
    {
        $kelompok = $siswa->kelompokBimbingan->first();
        if (!$kelompok) {
            return $siswa->pembimbingBimbingan->first()?->id;
        }

        return $kelompok->pembimbing_id
            ?? optional($kelompok->pembimbings->first())->id;
    }

    private function currentSiswa(): Siswa
    {
        $siswa = Siswa::where('nis', (string) auth()->user()->username)->first();
        abort_if(!$siswa, 403, 'Data siswa untuk akun ini tidak ditemukan.');

        return $siswa;
    }

    private function pembimbingId(): int
    {
        $id = Pembimbing::where('nip_pembimbing', (string) auth()->user()->username)->value('id');
        abort_if(!$id, 403, 'Data pembimbing untuk akun ini tidak ditemukan.');

        return (int) $id;
    }
}
