<?php

namespace App\Http\Controllers;

use App\Models\JadwalSidang;
use App\Models\KriteriaSidang;
use App\Models\LaporanSidang;
use App\Models\NilaiSidang;
use App\Models\Pembimbing;
use App\Models\Sekolah;
use App\Models\SertifikatSidang;
use App\Models\SertifikatSetting;
use App\Models\SertifikatFont;
use App\Models\SertifikatAspek;
use App\Models\SertifikatPenilaian;
use App\Models\Siswa;
use App\Services\SidangAssessmentCalculator;
use App\Support\SidangAccess;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SidangController extends Controller
{
    // ===== Laporan PKL untuk sidang (siswa upload PDF/PPT) =====

    public function laporan()
    {
        abort_unless(auth()->user()->role === 'siswa', 403);

        $siswa = $this->currentSiswa();
        $laporan = LaporanSidang::where('siswa_id', $siswa->id)->first();

        return view('sidang.laporan.index', compact('siswa', 'laporan'));
    }

    public function laporanAdmin()
    {
        $role = auth()->user()->role;
        abort_unless(in_array($role, ['panitia', 'pembimbing'], true), 403);

        $warning = null;
        $laporan = collect();
        $pembimbingList = Pembimbing::query()->orderBy('nama_pembimbing')->get(['id', 'nama_pembimbing']);

        try {
            if (!Schema::hasTable('laporan_sidangs')) {
                $warning = 'Tabel laporan sidang belum tersedia. Jalankan migration di server.';
            } else {
                $query = LaporanSidang::with([
                    'siswa.kelas',
                    'siswa.kelompokBimbingan.pembimbing',
                    'siswa.kelompokBimbingan.pembimbings',
                    'siswa.pembimbingBimbingan',
                ])
                    ->latest('updated_at');

                if ($role === 'pembimbing') {
                    $pembimbingId = $this->pembimbingId();
                    $query->whereHas('siswa', function ($siswaQuery) use ($pembimbingId) {
                        $siswaQuery->whereHas('kelompokBimbingan', function ($kelompokQuery) use ($pembimbingId) {
                            $kelompokQuery->where('kelompok_bimbingan.pembimbing_id', $pembimbingId)
                                ->orWhereHas('pembimbings', fn ($builder) => $builder->where('pembimbings.id', $pembimbingId));
                        })->orWhereHas('pembimbingBimbingan', fn ($builder) => $builder->where('pembimbings.id', $pembimbingId))
                            ->orWhereHas('jadwalSidangPembimbing', fn ($builder) => $builder->where('pembimbing_id', $pembimbingId));
                    });
                }

                $laporan = $query->get();
                $laporan->each(function ($item) {
                    $item->pembimbing_names = collect()
                        ->merge($item->siswa?->kelompokBimbingan?->flatMap(function ($kelompok) {
                            return collect([$kelompok->pembimbing])->merge($kelompok->pembimbings);
                        }) ?? [])
                        ->merge($item->siswa?->pembimbingBimbingan ?? [])
                        ->filter()
                        ->unique('id')
                        ->pluck('nama_pembimbing')
                        ->sort()
                        ->values();
                });
            }
        } catch (Throwable $exception) {
            report($exception);
            $warning = 'Data laporan belum dapat dimuat. Pastikan migration database sudah dijalankan.';
        }

        return view('sidang.laporan.admin', [
            'laporan' => $laporan,
            'canDelete' => $role === 'panitia',
            'warning' => $warning,
            'pembimbingList' => $pembimbingList,
        ]);
    }

    public function laporanAdminDownload(LaporanSidang $laporan)
    {
        $this->authorizeLaporanMonitoring($laporan);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($laporan->file_path), 404, 'Berkas laporan tidak ditemukan di penyimpanan.');

        $extension = pathinfo($laporan->file_path, PATHINFO_EXTENSION) ?: $laporan->tipe_file;
        $studentName = $laporan->siswa?->nama_siswa ?: 'siswa';

        return $disk->download(
            $laporan->file_path,
            Str::slug($studentName . '-' . $laporan->judul) . '.' . $extension
        );
    }

    public function laporanAdminDestroy(LaporanSidang $laporan)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $disk = Storage::disk('public');
        $disk->delete($laporan->file_path);
        $laporan->delete();

        return redirect()->route('sidang.laporan.admin')
            ->with('success', 'Berkas laporan sidang berhasil dihapus.');
    }

    private function authorizeLaporanMonitoring(LaporanSidang $laporan): void
    {
        $role = auth()->user()->role;
        abort_unless(in_array($role, ['panitia', 'pembimbing'], true), 403);

        if ($role === 'pembimbing') {
            abort_unless(
                SidangAccess::pembimbingCanAccessSiswa($this->pembimbingId(), (int) $laporan->siswa_id),
                403
            );
        }
    }

    public function laporanStore(Request $request)
    {
        abort_unless(auth()->user()->role === 'siswa', 403);

        $data = $request->validate([
            'judul' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
            'file' => 'required|file|mimes:pdf,ppt,pptx|max:20480',
        ]);

        $siswa = $this->currentSiswa();
        $lama = LaporanSidang::where('siswa_id', $siswa->id)->first();
        $oldPath = $lama?->file_path;

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $disk = Storage::disk('public');
        $directory = 'laporan-sidang';
        $fileName = $siswa->id . '-' . Str::uuid() . '.' . $ext;
        $path = null;

        try {
            if (!$disk->exists($directory) && !$disk->makeDirectory($directory)) {
                throw new \RuntimeException('Direktori laporan tidak dapat dibuat.');
            }

            $path = $disk->putFileAs($directory, $file, $fileName);
            if (!$path || !$disk->exists($path)) {
                throw new \RuntimeException('Berkas laporan tidak berhasil ditulis ke penyimpanan.');
            }

            DB::transaction(function () use ($lama, $siswa, $data, $path, $ext) {
                $payload = [
                    'judul' => $data['judul'],
                    'keterangan' => $data['keterangan'] ?? null,
                    'file_path' => $path,
                    'tipe_file' => $ext,
                ];

                $lama
                    ? $lama->update($payload)
                    : LaporanSidang::create(['siswa_id' => $siswa->id] + $payload);
            });
        } catch (Throwable $exception) {
            if ($path) {
                $disk->delete($path);
            }
            report($exception);
            throw ValidationException::withMessages([
                'file' => 'Berkas tidak dapat disimpan. Silakan coba kembali atau hubungi administrator.',
            ]);
        }

        if ($oldPath && $oldPath !== $path) {
            $disk->delete($oldPath);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Laporan PKL berhasil diupload.',
            ]);
        }

        return redirect()->route('sidang.laporan')->with('success', 'Laporan PKL berhasil diupload.');
    }

    public function laporanDownload()
    {
        [$laporan, $disk] = $this->laporanFileSiswa();
        $extension = pathinfo($laporan->file_path, PATHINFO_EXTENSION) ?: $laporan->tipe_file;
        $fileName = Str::slug($laporan->judul) . '.' . $extension;

        return $disk->download($laporan->file_path, $fileName);
    }

    public function laporanPresentasi()
    {
        [$laporan, $disk] = $this->laporanFileSiswa();
        $extension = strtolower(pathinfo($laporan->file_path, PATHINFO_EXTENSION) ?: $laporan->tipe_file);
        $fileUrl = URL::temporarySignedRoute(
            'sidang.laporan.presentasi.file',
            now()->addHours(2),
            ['laporan' => $laporan->id]
        );

        return view('sidang.laporan.presentasi', [
            'laporan' => $laporan,
            'extension' => $extension,
            'fileUrl' => $fileUrl,
            'officeViewerUrl' => $extension === 'pdf' ? null : 'https://view.officeapps.live.com/op/embed.aspx?src='
                . rawurlencode($fileUrl),
        ]);
    }

    public function laporanPresentasiFile(LaporanSidang $laporan)
    {
        $disk = Storage::disk('public');
        abort_unless($disk->exists($laporan->file_path), 404);
        $extension = strtolower(pathinfo($laporan->file_path, PATHINFO_EXTENSION));
        $mime = $extension === 'pptx'
            ? 'application/vnd.openxmlformats-officedocument.presentationml.presentation'
            : 'application/vnd.ms-powerpoint';

        return response()->file($disk->path($laporan->file_path), [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="presentasi.' . $extension . '"',
        ]);
    }

    private function laporanFileSiswa(): array
    {
        abort_unless(auth()->user()->role === 'siswa', 403);
        $laporan = LaporanSidang::where('siswa_id', $this->currentSiswa()->id)->firstOrFail();
        $disk = Storage::disk('public');
        abort_unless($disk->exists($laporan->file_path), 404, 'Berkas laporan tidak ditemukan di penyimpanan.');

        return [$laporan, $disk];
    }

    // ===== Penilaian sidang (pembimbing & panitia) =====

    public function penilaian()
    {
        abort_unless(in_array(auth()->user()->role, ['panitia', 'pembimbing'], true) || \App\Support\RoleRegistry::has(auth()->user()->role), 403);

        $kriteria = KriteriaSidang::with('rubriks')->orderBy('urutan')->orderBy('id')->get();

        return view('sidang.penilaian.index', [
            'kriteriaList' => $kriteria,
            'role' => auth()->user()->role,
        ]);
    }

    public function penilaianData()
    {
        abort_unless(in_array(auth()->user()->role, ['panitia', 'pembimbing'], true) || \App\Support\RoleRegistry::has(auth()->user()->role), 403);

        $siswaQuery = Siswa::with('kelas')->orderBy('nama_siswa');

        if (auth()->user()->role === 'pembimbing') {
            $pembimbingId = $this->pembimbingId();
            $siswaQuery->where(function ($query) use ($pembimbingId) {
                $query->whereHas('kelompokBimbingan', function ($builder) use ($pembimbingId) {
                    $builder->where(function ($kelompokQuery) use ($pembimbingId) {
                        $kelompokQuery->where('kelompok_bimbingan.pembimbing_id', $pembimbingId)
                            ->orWhereHas('pembimbings', fn ($q) => $q->where('pembimbings.id', $pembimbingId));
                    });
                })->orWhereHas('pembimbingBimbingan', fn ($q) => $q->where('pembimbings.id', $pembimbingId))
                    ->orWhereHas('jadwalSidangPembimbing', fn ($q) => $q->where('pembimbing_id', $pembimbingId));
            });
        }

        $siswaList = $siswaQuery->get();
        $siswaIds = $siswaList->pluck('id');

        $nilai = Schema::hasTable('nilai_sidangs')
            ? NilaiSidang::whereIn('siswa_id', $siswaIds)->get()->groupBy('siswa_id') : collect();
        $laporan = Schema::hasTable('laporan_sidangs')
            ? LaporanSidang::whereIn('siswa_id', $siswaIds)->get()->keyBy('siswa_id') : collect();
        $sertifikat = Schema::hasTable('sertifikat_sidangs')
            ? SertifikatSidang::whereIn('siswa_id', $siswaIds)->get()->keyBy('siswa_id') : collect();
        $absensiPembekalan = Schema::hasTable('absensi_pembekalans')
            ? DB::table('absensi_pembekalans')->whereIn('siswa_id', $siswaIds)
                ->selectRaw('siswa_id, status, count(*) as total')->groupBy('siswa_id', 'status')
                ->get()->groupBy('siswa_id') : collect();
        $tugasPembekalan = Schema::hasTable('nilai_tugas_pembekalans') && Schema::hasTable('jawaban_tugas_siswas')
            ? DB::table('nilai_tugas_pembekalans as n')->join('jawaban_tugas_siswas as j', 'j.id', '=', 'n.jawaban_tugas_siswa_id')
                ->whereIn('j.siswa_id', $siswaIds)->selectRaw('j.siswa_id, count(*) as jumlah, avg(n.nilai) as rata')
                ->groupBy('j.siswa_id')->get()->keyBy('siswa_id') : collect();
        $sikapPembekalan = Schema::hasTable('nilai_sikap_pembekalans')
            ? DB::table('nilai_sikap_pembekalans')->whereIn('siswa_id', $siswaIds)
                ->select('siswa_id', 'nilai_sikap')->get()->groupBy('siswa_id') : collect();
        // Statistik pelaksanaan menggunakan absensi selfie sebagai sumber utama.
        // Hadir dihitung per tanggal dari selfie datang agar datang dan pulang
        // pada hari yang sama tidak dihitung dua kali.
        $absensiPkl = Schema::hasTable('absensi_selfie_pkls')
            ? DB::table('absensi_selfie_pkls')->whereIn('siswa_id', $siswaIds)
                ->selectRaw("siswa_id,
                    COUNT(DISTINCT CASE WHEN jenis = 'datang' THEN tanggal END) as hadir,
                    COUNT(DISTINCT CASE WHEN jenis = 'pulang' THEN tanggal END) as pulang,
                    COUNT(DISTINCT CASE WHEN jenis = 'datang' AND status_waktu = 'terlambat' THEN tanggal END) as terlambat")
                ->groupBy('siswa_id')->get()->keyBy('siswa_id') : collect();
        $resumePkl = Schema::hasTable('resume_pkl_bulanans')
            ? DB::table('resume_pkl_bulanans')->whereIn('siswa_id', $siswaIds)
                ->selectRaw('siswa_id, count(*) as total')->groupBy('siswa_id')->pluck('total', 'siswa_id') : collect();
        $jurnalPkl = Schema::hasTable('upload_absensi_jurnal_pkls')
            ? DB::table('upload_absensi_jurnal_pkls')->whereIn('siswa_id', $siswaIds)
                ->selectRaw('siswa_id, count(*) as total')->groupBy('siswa_id')->pluck('total', 'siswa_id') : collect();
        $nilaiPraktik = Schema::hasTable('sertifikat_penilaians')
            ? DB::table('sertifikat_penilaians')->whereIn('siswa_id', $siswaIds)->whereNotNull('nilai')
                ->selectRaw('siswa_id, avg(nilai) as rata')->groupBy('siswa_id')->pluck('rata', 'siswa_id') : collect();
        $totalKriteria = KriteriaSidang::count();

        $rows = $siswaList->map(function ($siswa) use ($nilai, $laporan, $sertifikat, $absensiPembekalan, $tugasPembekalan, $sikapPembekalan, $absensiPkl, $resumePkl, $jurnalPkl, $nilaiPraktik, $totalKriteria) {
            $nilaiSiswa = $nilai->get($siswa->id, collect());
            $laporanSiswa = $laporan->get($siswa->id);
            $pembekalanAbsensi = ($absensiPembekalan->get($siswa->id) ?? collect())->pluck('total', 'status');
            $pklAbsensi = $absensiPkl->get($siswa->id);
            $tugas = $tugasPembekalan->get($siswa->id);
            $sikap = $sikapPembekalan->get($siswa->id, collect());
            $sikapLabels = ['sangat_baik' => 'Sangat Baik', 'baik' => 'Baik', 'cukup' => 'Cukup', 'perlu_bimbingan' => 'Perlu Bimbingan'];

            return [
                'id' => $siswa->id,
                'nama_siswa' => $siswa->nama_siswa,
                'kelas' => optional($siswa->kelas)->nama_kelas,
                'laporan' => $laporanSiswa ? [
                    'judul' => $laporanSiswa->judul,
                    'tipe_file' => $laporanSiswa->tipe_file,
                    'url' => asset('storage/' . $laporanSiswa->file_path),
                ] : null,
                'kriteria_dinilai' => $nilaiSiswa->count(),
                'total_kriteria' => $totalKriteria,
                'nilai' => $nilaiSiswa->mapWithKeys(fn ($item) => [
                    $item->kriteria_sidang_id => ['nilai' => (float) $item->nilai, 'catatan' => $item->catatan],
                ]),
                'nilai_akhir' => $this->assessmentCalculator()->calculate($nilaiSiswa),
                'sertifikat' => $sertifikat->has($siswa->id),
                'statistik' => [
                    'pembekalan' => [
                        'hadir' => (int) ($pembekalanAbsensi['hadir'] ?? 0) + (int) ($pembekalanAbsensi['terlambat'] ?? 0),
                        'izin' => (int) ($pembekalanAbsensi['izin'] ?? 0),
                        'sakit' => (int) ($pembekalanAbsensi['sakit'] ?? 0),
                        'alpa' => (int) ($pembekalanAbsensi['alpa'] ?? 0),
                        'tugas_dinilai' => $tugas ? (int) $tugas->jumlah : 0,
                        'tugas_rata' => $tugas ? round((float) $tugas->rata, 2) : null,
                        'sikap' => $sikap->isNotEmpty() ? ($sikapLabels[$sikap->last()->nilai_sikap] ?? '-') : null,
                    ],
                    'pelaksanaan' => [
                        'hadir' => (int) ($pklAbsensi->hadir ?? 0),
                        'pulang' => (int) ($pklAbsensi->pulang ?? 0),
                        'terlambat' => (int) ($pklAbsensi->terlambat ?? 0),
                        'resume' => (int) ($resumePkl[$siswa->id] ?? 0),
                        'jurnal' => (int) ($jurnalPkl[$siswa->id] ?? 0),
                        'nilai_praktik' => isset($nilaiPraktik[$siswa->id]) ? round((float) $nilaiPraktik[$siswa->id], 2) : null,
                    ],
                ],
            ];
        });

        return response()->json(['data' => $rows->values()]);
    }

    public function penilaianStore(Request $request)
    {
        abort_unless(in_array(auth()->user()->role, ['panitia', 'pembimbing'], true), 403);

        $data = $request->validate([
            'siswa_id' => 'required|exists:siswa,id',
            'nilai' => 'required|array|min:1',
            'nilai.*.kriteria_sidang_id' => 'required|exists:kriteria_sidangs,id',
            'nilai.*.nilai' => 'required|numeric|min:0|max:100',
            'nilai.*.catatan' => 'nullable|string',
        ]);

        $pembimbingId = auth()->user()->role === 'pembimbing' ? $this->pembimbingId() : null;

        if ($pembimbingId !== null) {
            abort_unless(
                SidangAccess::pembimbingCanAccessSiswa($pembimbingId, (int) $data['siswa_id']),
                403,
                'Anda tidak memiliki akses untuk menilai siswa tersebut.'
            );
        }

        $criteria = KriteriaSidang::whereIn(
            'id',
            collect($data['nilai'])->pluck('kriteria_sidang_id')->unique()
        )->get()->keyBy('id');

        DB::transaction(function () use ($data, $pembimbingId, $criteria) {
            foreach ($data['nilai'] as $item) {
                $criterion = $criteria->get((int) $item['kriteria_sidang_id']);
                $nilai = NilaiSidang::firstOrNew([
                    'siswa_id' => $data['siswa_id'],
                    'kriteria_sidang_id' => $item['kriteria_sidang_id'],
                ]);

                // Preserve the original rubric used for an existing assessment.
                // A deliberate re-assessment can still be represented by a new period later.
                if ($nilai->nama_kriteria_snapshot === null) {
                    $nilai->nama_kriteria_snapshot = $criterion?->nama_kriteria;
                }
                if ($nilai->bobot_snapshot === null) {
                    $nilai->bobot_snapshot = $criterion?->bobot;
                }
                $nilai->pembimbing_id = $pembimbingId;
                $nilai->nilai = $item['nilai'];
                $nilai->catatan = $item['catatan'] ?? null;
                $nilai->save();
            }
        });

        return response()->json(['success' => true]);
    }

    // ===== Nilai sidang (siswa) =====

    public function nilaiSiswa()
    {
        abort_unless(auth()->user()->role === 'siswa', 403);

        $siswa = $this->currentSiswa();
        $kriteria = KriteriaSidang::with('rubriks')->orderBy('urutan')->orderBy('id')->get();
        $nilai = NilaiSidang::where('siswa_id', $siswa->id)->get()->keyBy('kriteria_sidang_id');
        $sertifikat = SertifikatSidang::where('siswa_id', $siswa->id)->first();
        $nilaiAkhir = $this->assessmentCalculator()->calculate($nilai->values());

        return view('sidang.nilai.index', [
            'siswa' => $siswa,
            'kriteriaList' => $kriteria,
            'nilai' => $nilai,
            'nilaiAkhir' => $nilaiAkhir,
            'predikat' => $nilaiAkhir !== null ? $this->predikat($nilaiAkhir) : null,
            'sertifikat' => $sertifikat,
        ]);
    }

    // ===== Sertifikat sidang =====

    public function generateSertifikat(Request $request)
    {
        abort_unless(auth()->user()->role === 'panitia', 403);

        $data = $request->validate([
            'siswa_ids' => 'required|array|min:1',
            'siswa_ids.*' => 'exists:siswa,id',
        ]);

        $totalKriteria = KriteriaSidang::count();
        if ($totalKriteria === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada kriteria sidang. Input kriteria terlebih dahulu.',
            ], 422);
        }

        $berhasil = 0;
        $dilewati = [];

        DB::transaction(function () use ($data, $totalKriteria, &$berhasil, &$dilewati) {
            foreach ($data['siswa_ids'] as $siswaId) {
                $siswa = Siswa::findOrFail($siswaId);
                $nilai = NilaiSidang::where('siswa_id', $siswaId)->lockForUpdate()->get();

                if ($nilai->count() < $totalKriteria) {
                    $dilewati[] = $siswa->nama_siswa
                        . ' (' . $nilai->count() . '/' . $totalKriteria . ' kriteria dinilai)';
                    continue;
                }

                $nilaiAkhir = $this->assessmentCalculator()->calculate($nilai);

                SertifikatSidang::updateOrCreate(
                    ['siswa_id' => $siswaId],
                    [
                        'nomor_sertifikat' => 'SSD/' . $siswa->nis . '/' . now()->format('Y'),
                        'nilai_akhir' => $nilaiAkhir,
                        'predikat' => $this->predikat($nilaiAkhir),
                        'generated_at' => now(),
                        'generated_by' => auth()->id(),
                    ]
                );
                $berhasil++;
            }
        });

        $pesan = "Berhasil generate {$berhasil} sertifikat.";
        if ($dilewati) {
            $pesan .= ' Dilewati (nilai belum lengkap): ' . implode('; ', $dilewati);
        }

        return response()->json(['success' => $berhasil > 0, 'message' => $pesan], $berhasil > 0 ? 200 : 422);
    }

    public function cetakSertifikat($siswaId = null)
    {
        $data = $this->buildSertifikatData($siswaId);

        return view('sidang.sertifikat.cetak', $data);
    }

    public function downloadSertifikat($siswaId = null)
    {
        $data = $this->buildSertifikatData($siswaId, true);

        // Dompdf tidak selalu dapat memproses asset eksternal/HTML yang sama seperti
        // browser. Semua asset sudah di-embed oleh buildSertifikatData(); batasi opsi
        // remote agar sertifikat tetap dapat diunduh di server produksi.
        $pdf = Pdf::setOption([
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'defaultFont' => 'DejaVu Sans',
        ])->loadView('sidang.sertifikat.pdf', $data)->setPaper('A4', 'landscape');

        return $pdf->download('sertifikat-sidang-' . $data['siswa']->nis . '.pdf');
    }

    private function buildSertifikatData($siswaId, bool $embedAssets = false): array
    {
        $user = auth()->user();
        $sertifikat = null;

        if ($user->role === 'siswa') {
            $siswa = $this->currentSiswa();
        } else {
            abort_unless(in_array($user->role, ['panitia', 'pembimbing'], true), 403);
            abort_if(!$siswaId, 404);
            // Tautan lama memakai ID siswa, sedangkan beberapa halaman admin
            // memakai ID record sertifikat. Dukung keduanya agar tidak gagal
            // ketika sertifikat dibuka dari hasil generate.
            $siswa = Siswa::find($siswaId);
            $sertifikat = $siswa
                ? SertifikatSidang::where('siswa_id', $siswa->id)->first()
                : null;

            if (!$sertifikat) {
                $sertifikat = SertifikatSidang::with('siswa')->findOrFail($siswaId);
                $siswa = $sertifikat->siswa;
                abort_if(!$siswa, 404);
            }

            if ($user->role === 'pembimbing') {
                abort_unless(
                    SidangAccess::pembimbingCanAccessSiswa($this->pembimbingId(), (int) $siswa->id),
                    403,
                    'Anda tidak memiliki akses ke sertifikat siswa tersebut.'
                );
            }
        }

        $siswa->loadMissing('kelas.jurusan');
        $sertifikat ??= SertifikatSidang::where('siswa_id', $siswa->id)->firstOrFail();
        if ($sertifikat->nilai_akhir !== null) {
            // Selaraskan sertifikat lama dengan aturan predikat terbaru saat dibuka/diunduh.
            $sertifikat->predikat = $this->assessmentCalculator()
                ->predicate((float) $sertifikat->nilai_akhir);
        }
        $sertifikat->generated_at ??= $sertifikat->created_at ?? now();

        $kriteria = KriteriaSidang::orderBy('urutan')->orderBy('id')->get();
        $nilai = NilaiSidang::where('siswa_id', $siswa->id)->get()->keyBy('kriteria_sidang_id');

        $rincian = $kriteria->map(function ($item) use ($nilai) {
            $nilaiItem = $nilai->get($item->id);

            return [
                'nama' => $nilaiItem?->nama_kriteria_snapshot ?? $item->nama_kriteria,
                'bobot' => $nilaiItem?->bobot_snapshot ?? $item->bobot,
                'nilai' => $nilaiItem ? (float) $nilaiItem->nilai : null,
            ];
        })->concat($nilai->filter(fn ($item) => !$kriteria->contains('id', $item->kriteria_sidang_id))
            ->map(fn ($item) => [
                'nama' => $item->nama_kriteria_snapshot ?? 'Kriteria dihapus',
                'bobot' => $item->bobot_snapshot ?? 0,
                'nilai' => (float) $item->nilai,
            ]))->values();

        $sekolah = Sekolah::latest('id')->first();
        $sertifikatSetting = SertifikatSetting::current();
        $customFonts = SertifikatFont::whereIn('name', $sertifikatSetting->usedCustomFontNames())
            ->orderBy('id')->get()->unique('name')->values();
        $customFont = $customFonts->firstWhere('name', $sertifikatSetting->font_family);
        // Sertifikat Sidang memakai background depan yang sama dengan Pembekalan,
        // tetapi isi dan rincian penilaiannya tetap khusus Sidang.
        $frontAsset = $embedAssets
            ? $sertifikatSetting->backgroundFrontPembekalanDataUri()
            : $sertifikatSetting->backgroundFrontPembekalanUrl();
        $backAsset = $embedAssets ? $sertifikatSetting->backgroundBackDataUri() : $sertifikatSetting->backgroundBackUrl();
        $aspeksSertifikat = SertifikatAspek::where('jurusan_id', $siswa->kelas?->jurusan_id)->orderBy('urutan')->orderBy('id')->get();
        $nilaiSertifikat = SertifikatPenilaian::where('siswa_id', $siswa->id)->get()->keyBy('sertifikat_aspek_id');
        $relatifJikaAda = fn (?string $path) => $path && is_file(public_path($path)) ? $path : null;

        return [
            'siswa' => $siswa,
            'sertifikat' => $sertifikat,
            'rincian' => $rincian,
            'tanggalCetak' => now()->locale('id'),
            'kepalaSekolah' => optional($sekolah)->nama_kepala_sekolah ?? 'MOH. ROFIK ZEN, S.Pd., M.M.Pd.',
            'nipKepalaSekolah' => optional($sekolah)->nip_kepala_sekolah ?? '196906131994121002',
            'ttdPath' => $relatifJikaAda($sekolah?->ttd_kepala_sekolah_path ? 'storage/' . $sekolah->ttd_kepala_sekolah_path : null),
            'capPath' => $relatifJikaAda($sekolah?->cap_sekolah_path ? 'storage/' . $sekolah->cap_sekolah_path : null),
            'logoPath' => $relatifJikaAda('logo.png'),
            'fontFamily' => $sertifikatSetting->font_family,
            'backgroundDataUri' => $frontAsset,
            'backgroundFrontDataUri' => $frontAsset,
            'backgroundFrontPembekalanDataUri' => $frontAsset,
            'backgroundBackDataUri' => $backAsset,
            'customFontDataUri' => null,
            'customFontName' => $customFont?->name ?? $sertifikatSetting->custom_font_name,
            'customFontFaces' => $customFonts->map(fn ($font) => [
                'name' => $font->name,
                'src' => $embedAssets ? $font->dataUri() : $font->url(),
            ])->filter(fn ($font) => !empty($font['src']))->values(),
            'designLayout' => $sertifikatSetting->sidangLayout(),
            // Variabel ini dipakai bersama oleh partial desain sertifikat. Sediakan
            // nilai eksplisit agar mode strict/error handler produksi tidak mengubah
            // variabel yang belum didefinisikan menjadi HTTP 500.
            'certificateType' => 'sidang',
            'sertifikatSidang' => $sertifikat,
            'totalNilaiSertifikat' => $sertifikat->nilai_akhir,
            'backDesignLayout' => $sertifikatSetting->sidangBackLayout(),
            'perusahaan' => null,
            'alamatPerusahaanLengkap' => null,
            'namaPemilik' => null,
            'nipPemilik' => null,
            'tempatPkl' => null,
            // Halaman penilaian belakang sertifikat Sidang harus mengikuti
            // kriteria/aspek Sidang, bukan aspek sertifikat PKL biasa.
            'assessmentRows' => $rincian->map(fn ($item) => [
                'aspek' => $item['nama'],
                'nilai' => $item['nilai'],
                'predikat' => $item['nilai'] !== null
                    ? $this->assessmentCalculator()->predicate((float) $item['nilai'])
                    : null,
            ]),
        ];
    }

    // ===== Helpers =====

    private function assessmentCalculator(): SidangAssessmentCalculator
    {
        return app(SidangAssessmentCalculator::class);
    }

    private function predikat(float $nilai): string
    {
        return $this->assessmentCalculator()->predicate($nilai);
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
