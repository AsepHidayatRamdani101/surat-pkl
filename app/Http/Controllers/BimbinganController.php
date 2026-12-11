<?php

namespace App\Http\Controllers;

use App\Models\BimbinganBooking;
use App\Models\BimbinganLog;
use App\Models\BimbinganSlot;
use App\Models\Pembimbing;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Services\BimbinganService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BimbinganController extends Controller
{
    public function __construct(private BimbinganService $service) {}

    public function index(Request $request)
    {
        $user = auth()->user();
        $role = $user->role;
        abort_unless(in_array($role, ['panitia', 'pembimbing', 'siswa'], true), 403);
        $period = $this->service->activePeriod();

        if ($role === 'pembimbing') {
            $pembimbing = $this->currentPembimbing();
            $slots = BimbinganSlot::with(['bookings.siswa.kelas'])
                ->where('pkl_period_id', $period->id)
                ->where('pembimbing_id', $pembimbing->id)
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->orderBy('tanggal')->orderBy('jam_mulai')->paginate(10)->withQueryString();

            return view('bimbingan.guru.index', compact('period', 'slots', 'pembimbing'));
        }

        if ($role === 'siswa') {
            $siswa = $this->currentSiswa();
            $slots = BimbinganSlot::with(['pembimbing', 'bookings' => fn ($q) => $q
                    ->where('siswa_id', $siswa->id)
                    ->whereIn('status', ['terpilih', 'selesai'])])
                ->where('pkl_period_id', $period->id)
                ->whereIn('status', ['terbuka', 'penuh'])
                ->whereDate('tanggal', '>=', now()->toDateString())
                ->whereHas('pembimbing', fn ($q) => $q->whereIn('id', $this->assignedPembimbingIds($siswa)))
                ->orderBy('tanggal')->orderBy('jam_mulai')->paginate(10)->withQueryString();

            $history = BimbinganLog::with('pembimbing')
                ->where('siswa_id', $siswa->id)->where('pkl_period_id', $period->id)
                ->where('status', 'selesai')->latest('tanggal')->latest()->paginate(10, ['*'], 'riwayat_page');

            return view('bimbingan.siswa.index', compact('period', 'slots', 'history', 'siswa'));
        }

        $filters = $request->validate([
            'pembimbing_id' => ['nullable', 'integer', 'exists:pembimbings,id'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(['terbuka', 'penuh'])],
        ]);

        $slots = BimbinganSlot::with(['pembimbing', 'bookings.siswa.kelas'])
            ->where('pkl_period_id', $period->id)
            ->when(! empty($filters['pembimbing_id']), fn ($q) => $q->where('pembimbing_id', $filters['pembimbing_id']))
            ->when(! empty($filters['tanggal']), fn ($q) => $q->whereDate('tanggal', $filters['tanggal']))
            ->when($request->filled('kelas_id'), fn ($q) => $q->whereHas('bookings.siswa', fn ($siswa) => $siswa->where('kelas_id', $request->integer('kelas_id'))))
            ->when($request->filled('jurusan_id'), fn ($q) => $q->whereHas('bookings.siswa.kelas', fn ($kelas) => $kelas->where('jurusan_id', $request->integer('jurusan_id'))))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->orderBy('tanggal')->orderBy('jam_mulai')->paginate(15)->withQueryString();
        $pembimbingList = Pembimbing::orderBy('nama_pembimbing')->get(['id', 'nama_pembimbing']);
        $unattendedQuery = Siswa::query()
            ->where(function ($q) {
                $q->whereHas('pembimbingBimbingan')->orWhereHas('kelompokBimbingan');
            })
            ->whereDoesntHave('bimbinganBookings', fn ($q) => $q
                ->whereIn('status', ['terpilih', 'selesai'])
                ->whereHas('slot', fn ($slot) => $slot->where('pkl_period_id', $period->id)));
        $unattendedCount = (clone $unattendedQuery)->count();
        $unattendedStudents = $unattendedQuery->with('kelas')->orderBy('nama_siswa')->limit(50)->get();

        $monitoring = [
            'total_slot' => BimbinganSlot::where('pkl_period_id', $period->id)->count(),
            'terbuka' => BimbinganSlot::where('pkl_period_id', $period->id)->where('status', 'terbuka')->count(),
            'penuh' => BimbinganSlot::where('pkl_period_id', $period->id)->where('status', 'penuh')->count(),
            'peserta' => BimbinganBooking::whereIn('status', ['terpilih', 'selesai'])
                ->whereHas('slot', fn ($q) => $q->where('pkl_period_id', $period->id))
                ->distinct()->count('siswa_id'),
            'belum' => $unattendedCount,
        ];

        return view('bimbingan.admin.index', compact('period', 'slots', 'pembimbingList', 'unattendedStudents', 'monitoring'));
    }

    public function downloadDocument(Request $request, string $jenis)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        abort_unless(in_array($jenis, ['berita-acara', 'hadir-pembimbing', 'hadir-siswa'], true), 404);

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'pembimbing_id' => ['required', 'integer', 'exists:pembimbings,id'],
            'tempat' => ['required', 'string', 'max:150'],
        ]);

        $tanggal = Carbon::parse($data['tanggal']);
        $pembimbing = Pembimbing::findOrFail($data['pembimbing_id']);
        $slots = BimbinganSlot::with(['bookings' => fn ($query) => $query
                ->whereIn('status', ['terpilih', 'selesai'])
                ->with('siswa.kelas')])
            ->where('pkl_period_id', $this->service->activePeriod()->id)
            ->where('pembimbing_id', $pembimbing->id)
            ->whereDate('tanggal', $tanggal->toDateString())
            ->whereIn('status', ['terbuka', 'penuh'])
            ->orderBy('jam_mulai')
            ->get();

        abort_if($slots->isEmpty(), 422, 'Tidak ada jadwal bimbingan pada tanggal dan guru tersebut.');

        $bookings = $slots->flatMap(fn ($slot) => $slot->bookings->map(function ($booking) use ($slot) {
            $booking->slot_jam_mulai = $slot->jam_mulai;
            $booking->slot_jam_selesai = $slot->jam_selesai;
            return $booking;
        }))->unique('siswa_id')->values();
        $judul = [
            'berita-acara' => 'Berita Acara Bimbingan PKL',
            'hadir-pembimbing' => 'Daftar Pembimbing PKL',
            'hadir-siswa' => 'Daftar Peserta Bimbingan PKL',
        ][$jenis];
        $tempat = $data['tempat'];
        $sekolah = Sekolah::latest('id')->first();

        $pdf = Pdf::loadView('bimbingan.dokumen_pdf', compact(
            'jenis', 'judul', 'tanggal', 'pembimbing', 'slots', 'bookings', 'tempat', 'sekolah'
        ))->setPaper('A4', 'portrait');

        $namaGuru = trim(preg_replace('/[^a-z0-9]+/i', '-', strtolower($pembimbing->nama_pembimbing)), '-');
        $filename = $jenis . '-bimbingan-' . $tanggal->format('Y-m-d') . '-' . $namaGuru . '.pdf';

        return $request->input('output') === 'print'
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }

    public function documentForm(string $jenis)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        abort_unless(in_array($jenis, ['berita-acara', 'hadir-pembimbing', 'hadir-siswa'], true), 404);

        $dokumen = [
            'berita-acara' => [
                'judul' => 'Berita Acara Bimbingan',
                'deskripsi' => 'Berita acara pelaksanaan bimbingan PKL berdasarkan tanggal dan guru pembimbing.',
                'ikon' => 'fas fa-file-signature',
            ],
            'hadir-siswa' => [
                'judul' => 'Daftar Peserta Bimbingan',
                'deskripsi' => 'Daftar peserta bimbingan beserta jadwal dan kolom tanda tangan.',
                'ikon' => 'fas fa-users',
            ],
            'hadir-pembimbing' => [
                'judul' => 'Daftar Pembimbing',
                'deskripsi' => 'Daftar pembimbing beserta NIP, jabatan, dan kolom tanda tangan.',
                'ikon' => 'fas fa-user-tie',
            ],
        ][$jenis];

        return view('bimbingan.dokumen_form', [
            'jenis' => $jenis,
            'dokumen' => $dokumen,
            'pembimbingList' => Pembimbing::orderBy('nama_pembimbing')->get(['id', 'nama_pembimbing']),
        ]);
    }

    public function storeSlot(Request $request)
    {
        abort_unless(auth()->user()->role === 'pembimbing', 403);
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kuota' => ['required', 'integer', 'min:1', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
        $period = $this->service->activePeriod();
        $pembimbing = $this->currentPembimbing();
        $created = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $period, $pembimbing) {
            \App\Models\Pembimbing::whereKey($pembimbing->id)->lockForUpdate()->firstOrFail();
            $overlap = BimbinganSlot::where('pkl_period_id', $period->id)->where('pembimbing_id', $pembimbing->id)
                ->whereDate('tanggal', $data['tanggal'])->whereIn('status', ['terbuka', 'penuh'])
                ->where('jam_mulai', '<', $data['jam_selesai'])->where('jam_selesai', '>', $data['jam_mulai'])->exists();
            if ($overlap) return false;
            return BimbinganSlot::create($data + ['pkl_period_id' => $period->id, 'pembimbing_id' => $pembimbing->id]);
        });
        if (!$created) {
            return back()->withErrors(['tanggal' => 'Jadwal bimbingan bertabrakan dengan slot Anda yang lain.'])->withInput();
        }
        return back()->with('success', 'Jadwal bimbingan berhasil dibuka.');
    }

    public function updateSlot(Request $request, BimbinganSlot $slot)
    {
        abort_unless(auth()->user()->role === 'pembimbing', 403);
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kuota' => ['required', 'integer', 'min:1', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
        $period = $this->service->activePeriod();
        $pembimbing = $this->currentPembimbing();

        abort_unless((int) $slot->pembimbing_id === (int) $pembimbing->id, 403);
        abort_unless((int) $slot->pkl_period_id === (int) $period->id, 422, 'Jadwal bukan bagian dari periode PKL aktif.');

        $result = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $slot, $period, $pembimbing) {
            $slot = BimbinganSlot::whereKey($slot->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $slot->pembimbing_id === (int) $pembimbing->id, 403);
            abort_unless((int) $slot->pkl_period_id === (int) $period->id, 422);

            $activeBookings = $slot->bookings()
                ->whereIn('status', ['terpilih', 'selesai'])
                ->lockForUpdate()
                ->count();
            if ((int) $data['kuota'] < $activeBookings) {
                return ['field' => 'kuota', 'error' => "Kuota tidak boleh kurang dari {$activeBookings} siswa yang sudah terdaftar."];
            }

            $overlap = BimbinganSlot::where('pkl_period_id', $period->id)
                ->where('pembimbing_id', $pembimbing->id)
                ->where('id', '!=', $slot->id)
                ->whereDate('tanggal', $data['tanggal'])
                ->whereIn('status', ['terbuka', 'penuh'])
                ->where('jam_mulai', '<', $data['jam_selesai'])
                ->where('jam_selesai', '>', $data['jam_mulai'])
                ->exists();
            if ($overlap) {
                return ['field' => 'tanggal', 'error' => 'Jadwal bimbingan bertabrakan dengan slot Anda yang lain.'];
            }

            $slot->update($data + [
                'status' => $activeBookings >= (int) $data['kuota'] ? 'penuh' : 'terbuka',
            ]);

            return ['slot' => $slot];
        });

        if (isset($result['error'])) {
            return back()->withErrors([$result['field'] => $result['error']])->withInput();
        }

        return back()->with('success', 'Jadwal bimbingan berhasil diperbarui.');
    }

    public function book(Request $request, BimbinganSlot $slot)
    {
        abort_unless(auth()->user()->role === 'siswa', 403);
        abort_unless((int) $slot->pkl_period_id === (int) $this->service->activePeriod()->id, 422);
        $this->service->book($slot, $this->currentSiswa());
        return back()->with('success', 'Anda berhasil mendaftar pada jadwal bimbingan.');
    }

    public function cancelBooking(BimbinganBooking $booking)
    {
        $role = auth()->user()->role;
        abort_unless(in_array($role, ['pembimbing', 'siswa'], true), 403);

        if ($role === 'pembimbing') {
            $actorId = (int) $this->currentPembimbing()->id;
        } else {
            $actorId = (int) $this->currentSiswa()->id;
        }

        $this->service->cancelBooking($booking, $role, $actorId);

        return back()->with('success', $role === 'pembimbing'
            ? 'Siswa berhasil dikeluarkan dari jadwal bimbingan.'
            : 'Jadwal bimbingan berhasil dibatalkan.');
    }

    public function students(BimbinganSlot $slot)
    {
        abort_unless(in_array(auth()->user()->role, ['pembimbing', 'panitia'], true), 403);
        $pembimbing = auth()->user()->role === 'pembimbing' ? $this->currentPembimbing() : null;
        if ($pembimbing) {
            abort_unless((int) $slot->pembimbing_id === (int) $pembimbing->id, 403);
        }
        $slot->load('bookings.siswa.kelas');
        return view('bimbingan.guru.students', compact('slot', 'pembimbing'));
    }

    public function history(Request $request)
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['panitia', 'pembimbing', 'siswa'], true), 403);
        $period = $this->service->activePeriod();
        $query = BimbinganLog::with(['siswa.kelas', 'pembimbing', 'booking.slot'])
            ->where('pkl_period_id', $period->id)
            ->where('status', 'selesai');
        if ($user->role === 'pembimbing') $query->where('pembimbing_id', $this->currentPembimbing()->id);
        if ($user->role === 'siswa') $query->where('siswa_id', $this->currentSiswa()->id);
        $logs = $query->latest('tanggal')->latest()->paginate(15)->withQueryString();
        return view('bimbingan.history', compact('period', 'logs'));
    }

    public function createLog(Request $request, BimbinganBooking $booking)
    {
        abort_unless(auth()->user()->role === 'pembimbing', 403);
        $pembimbing = $this->currentPembimbing();
        $booking->load('slot', 'siswa.kelas');
        abort_unless($booking->slot->pembimbing_id === $pembimbing->id, 403);
        $period = $this->service->activePeriod();
        $checklist = $this->service->checklistFor($booking->siswa, $period, $pembimbing->id);
        $previousLogs = BimbinganLog::where('siswa_id', $booking->siswa_id)
            ->where('pkl_period_id', $period->id)
            ->orderBy('nomor_pertemuan')
            ->get(['nomor_pertemuan', 'tanggal']);
        // Jika siswa sudah memiliki catatan dari bimbingan sebelumnya,
        // gunakan catatan pertama sebagai catatan utama agar bimbingan kedua
        // tidak gagal karena nomor pertemuan unik.
        $log = $booking->logs()->latest('id')->first()
            ?: BimbinganLog::where('siswa_id', $booking->siswa_id)
                ->where('pkl_period_id', $period->id)
                ->orderBy('nomor_pertemuan')
                ->orderBy('id')
                ->first();
        return view('bimbingan.guru.log-form', compact('booking', 'pembimbing', 'checklist', 'previousLogs', 'log'));
    }

    public function storeLog(Request $request, BimbinganBooking $booking)
    {
        abort_unless(auth()->user()->role === 'pembimbing', 403);
        $data = $request->validate([
            'materi' => ['required', 'string', 'max:5000'],
            'hasil_konsultasi' => ['nullable', 'string', 'max:5000'],
            'catatan_pembimbing' => ['nullable', 'string', 'max:5000'],
            'tindak_lanjut' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'selesai'])],
            'checklist' => ['nullable', 'array'],
            'checklist.*' => ['integer', 'between:1,12'],
        ]);
        $pembimbing = $this->currentPembimbing();
        $period = $this->service->activePeriod();
        $this->service->saveChecklist($booking->siswa, $period, $pembimbing->id, $data['checklist'] ?? [], auth()->id());
        $this->service->createLog($booking, $data, $pembimbing->id);
        return redirect()->route('bimbingan.history')->with('success', 'Catatan bimbingan berhasil disimpan dan diperbarui.');
    }

    public function updateLogStatus(Request $request, BimbinganLog $log)
    {
        abort_unless(auth()->user()->role === 'pembimbing', 403);
        abort_unless($log->pembimbing_id === $this->currentPembimbing()->id, 403);
        $data = $request->validate(['status' => ['required', Rule::in(['draft', 'selesai'])]]);
        $log->update(['status' => $data['status'], 'dipublikasikan_at' => $data['status'] === 'selesai' ? now() : null]);
        return back()->with('success', 'Status catatan bimbingan diperbarui.');
    }

    private function currentSiswa(): Siswa
    {
        return Siswa::where('nis', (string) auth()->user()->username)->firstOrFail();
    }

    private function currentPembimbing(): Pembimbing
    {
        return Pembimbing::where('nip_pembimbing', (string) auth()->user()->username)->firstOrFail();
    }

    private function assignedPembimbingIds(Siswa $siswa)
    {
        return $siswa->pembimbingBimbingan()->pluck('pembimbings.id')
            ->merge($siswa->kelompokBimbingan()->with('pembimbing', 'pembimbings')->get()->flatMap(fn ($g) => collect([$g->pembimbing_id])->merge($g->pembimbings->pluck('id'))))
            ->filter()->unique()->values();
    }
}
