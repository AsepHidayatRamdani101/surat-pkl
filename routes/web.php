<?php

use App\Http\Controllers\JurusanController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KelengkapanSiswaItemController;
use App\Http\Controllers\KelompokBimbinganController;
use App\Http\Controllers\CekKelengkapanSiswaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\PembimbingController;
use App\Http\Controllers\PembimbingPerusahaanController;
use App\Http\Controllers\PerusahaanController;
use App\Http\Controllers\PembekalanController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\TugasPembekalanController;
use App\Http\Controllers\AbsensiPembekalanController;
use App\Http\Controllers\PembinaanPembekalanController;
use App\Http\Controllers\AbsensiSelfiePklController;
use App\Http\Controllers\JadwalSidangController;
use App\Http\Controllers\KriteriaSidangController;
use App\Http\Controllers\PklController;
use App\Http\Controllers\RuanganSidangController;
use App\Http\Controllers\SidangController;
use App\Http\Controllers\JawabanTugasSiswaController;
use App\Http\Controllers\NilaiTugasPembekalanController;
use App\Http\Controllers\NilaiSikapPembekalanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\SekolahController;
use App\Http\Controllers\SertifikatController;
use App\Http\Controllers\SertifikatSettingController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\SuratIzinOrtuController;
use App\Http\Controllers\TempatPklController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\BimbinganController;
use App\Http\Controllers\JurnalAssessmentController;
use App\Http\Controllers\PklFinalGradeController;
use App\Http\Controllers\MessageTemplateController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth'])->name('dashboard');
Route::get('/ganti-peran/{peran}', [\App\Http\Controllers\PeranController::class, 'ganti'])->middleware(['auth'])->name('peran.ganti');

Route::middleware(['auth', 'can:wali_kelas'])->prefix('wali-kelas')->group(function () {
    Route::get('/nilai', [\App\Http\Controllers\WaliKelasController::class, 'index'])->name('wali-kelas.nilai');
    Route::get('/nilai/export', [\App\Http\Controllers\WaliKelasController::class, 'export'])->name('wali-kelas.export');
});
Route::get('/dashboard/siswa/absensi', [DashboardController::class, 'siswaAbsensi'])->middleware(['auth'])->name('dashboard.siswa.absensi');
Route::get('/dashboard/siswa/materi', [DashboardController::class, 'siswaMateri'])->middleware(['auth'])->name('dashboard.siswa.materi');
Route::get('/dashboard/siswa/materi/{materi}', [DashboardController::class, 'siswaMateriDetail'])->middleware(['auth'])->name('dashboard.siswa.materi.detail');
Route::get('/dashboard/siswa/tugas', [DashboardController::class, 'siswaTugas'])->middleware(['auth'])->name('dashboard.siswa.tugas');
Route::get('/dashboard/siswa/kerjakan-tugas', [DashboardController::class, 'siswaKerjakanTugas'])->middleware(['auth'])->name('dashboard.siswa.kerjakan-tugas');
Route::post('/dashboard/siswa/kerjakan-tugas', [DashboardController::class, 'siswaKerjakanTugasStore'])->middleware(['auth'])->name('dashboard.siswa.kerjakan-tugas.store');
Route::get('/dashboard/siswa/nilai', [DashboardController::class, 'siswaNilai'])->middleware(['auth'])->name('dashboard.siswa.nilai');
Route::get('/dashboard/siswa/sikap', [DashboardController::class, 'siswaSikap'])->middleware(['auth'])->name('dashboard.siswa.sikap');
Route::post('/dashboard/siswa/bimbingan/{id}/submit-tugas', [DashboardController::class, 'submitTugas'])->middleware(['auth'])->name('dashboard.siswa.submit-tugas');
Route::get('/dashboard/siswa/cetak-sertifikat', [DashboardController::class, 'cetakSertifikatPembekalan'])->middleware(['auth'])->name('dashboard.siswa.cetak-sertifikat');
Route::get('/dashboard/siswa/cetak-sertifikat/download', [DashboardController::class, 'downloadSertifikatPembekalan'])->middleware(['auth'])->name('dashboard.siswa.download-sertifikat');

// Sertifikat pelaksanaan PKL (siswa)
Route::middleware(['auth', 'can:siswa'])->group(function () {
    Route::get('/sertifikat/pelaksanaan/form', [SertifikatController::class, 'siswaForm'])->name('sertifikat.pelaksanaan.form');
    Route::post('/sertifikat/pelaksanaan/form', [SertifikatController::class, 'siswaFormStore'])->name('sertifikat.pelaksanaan.form.store');
    Route::get('/sertifikat/pelaksanaan/cetak', [SertifikatController::class, 'siswaCetakPelaksanaan'])->name('sertifikat.pelaksanaan.cetak');
    Route::get('/sertifikat/pelaksanaan/download', [SertifikatController::class, 'siswaDownloadPelaksanaan'])->name('sertifikat.pelaksanaan.download');
});

// Data sertifikat PKL (admin/panitia & pembimbing sekolah/monitoring)
Route::middleware(['auth'])->group(function () {
    Route::get('/sertifikat/data', [SertifikatController::class, 'dataIndex'])->name('sertifikat.data.index');
    Route::post('/sertifikat/data/{siswa}/kirim-wa', [SertifikatController::class, 'kirimWaPengisian'])->name('sertifikat.data.kirim-wa');
    Route::post('/sertifikat/data/kirim-wa-massal', [SertifikatController::class, 'kirimWaPengisianMassal'])->name('sertifikat.data.kirim-wa-massal');
});

// Cetak sertifikat PKL (admin/panitia)
Route::middleware(['auth', 'can:panitia'])->group(function () {
    Route::get('/sertifikat/pengaturan', [SertifikatSettingController::class, 'edit'])->name('sertifikat.setting.edit');
    Route::get('/sertifikat/pengaturan/pembekalan', [SertifikatSettingController::class, 'edit'])
        ->defaults('template', 'pembekalan')
        ->name('sertifikat.setting.pembekalan.edit');
    Route::get('/sertifikat/pengaturan/sidang', [SertifikatSettingController::class, 'edit'])
        ->defaults('template', 'sidang')
        ->name('sertifikat.setting.sidang.edit');
    Route::put('/sertifikat/pengaturan', [SertifikatSettingController::class, 'update'])->name('sertifikat.setting.update');
    Route::delete('/sertifikat/pengaturan/background', [SertifikatSettingController::class, 'removeBackground'])->name('sertifikat.setting.remove-background');
    Route::delete('/sertifikat/pengaturan/font/{font}', [SertifikatSettingController::class, 'removeFont'])->name('sertifikat.setting.remove-font');
    Route::post('/sertifikat/pengaturan/aspek', [SertifikatSettingController::class, 'storeAspek'])->name('sertifikat.setting.aspek.store');
    Route::delete('/sertifikat/pengaturan/aspek/{aspek}', [SertifikatSettingController::class, 'destroyAspek'])->name('sertifikat.setting.aspek.destroy');
    Route::get('/sertifikat/admin', [SertifikatController::class, 'adminIndex'])->name('sertifikat.admin.index');
    Route::get('/sertifikat/admin/{siswa}/penilaian', [SertifikatController::class, 'editPenilaian'])->name('sertifikat.admin.penilaian.edit');
    Route::put('/sertifikat/admin/{siswa}/penilaian', [SertifikatController::class, 'updatePenilaian'])->name('sertifikat.admin.penilaian.update');
    Route::get('/sertifikat/admin/{siswa}/pembekalan/cetak', [SertifikatController::class, 'adminCetakPembekalan'])->name('sertifikat.admin.pembekalan.cetak');
    Route::get('/sertifikat/admin/{siswa}/pembekalan/download', [SertifikatController::class, 'adminDownloadPembekalan'])->name('sertifikat.admin.pembekalan.download');
    Route::get('/sertifikat/admin/{siswa}/pelaksanaan/cetak', [SertifikatController::class, 'adminCetakPelaksanaan'])->name('sertifikat.admin.pelaksanaan.cetak');
    Route::get('/sertifikat/admin/{siswa}/pelaksanaan/data/edit', [SertifikatController::class, 'adminEditDataPelaksanaan'])->name('sertifikat.admin.pelaksanaan.data.edit');
    Route::put('/sertifikat/admin/{siswa}/pelaksanaan/data', [SertifikatController::class, 'adminUpdateDataPelaksanaan'])->name('sertifikat.admin.pelaksanaan.data.update');
    Route::get('/sertifikat/admin/{siswa}/pelaksanaan/download', [SertifikatController::class, 'adminDownloadPelaksanaan'])->name('sertifikat.admin.pelaksanaan.download');
    Route::get('/sertifikat/admin/{siswa}/pelaksanaan/nilai-saja', [SertifikatController::class, 'adminPrintPelaksanaanValues'])->name('sertifikat.admin.pelaksanaan.nilai-saja');
});
Route::post('/dashboard/pembimbing/bimbingan/{id}/update-nilai', [DashboardController::class, 'updateNilaiTugasPembimbing'])->middleware(['auth'])->name('dashboard.pembimbing.update-nilai');
Route::post('/dashboard/pembimbing/bimbingan/{id}/update-evaluasi', [DashboardController::class, 'updateEvaluasiSiswaPembimbing'])->middleware(['auth'])->name('dashboard.pembimbing.update-evaluasi');
Route::get('/dashboard/panitia/top-guru/export-excel', [DashboardController::class, 'exportTopGuruPanitiaExcel'])->middleware(['auth'])->name('dashboard.panitia.top-guru.export-excel');
Route::get('/dashboard/panitia/top-guru/export-pdf', [DashboardController::class, 'exportTopGuruPanitiaPdf'])->middleware(['auth'])->name('dashboard.panitia.top-guru.export-pdf');

Route::middleware('auth')->group(function () {
    Route::get('/sidang/laporan/admin', [SidangController::class, 'laporanAdmin'])->name('sidang.laporan.admin');
    Route::get('/sidang/laporan/admin/{laporan}/download', [SidangController::class, 'laporanAdminDownload'])->name('sidang.laporan.admin.download');
    Route::delete('/sidang/laporan/admin/{laporan}', [SidangController::class, 'laporanAdminDestroy'])->name('sidang.laporan.admin.destroy');
    Route::get('/bimbingan', [BimbinganController::class, 'index'])->name('bimbingan.index');
    Route::get('/bimbingan/riwayat', [BimbinganController::class, 'history'])->name('bimbingan.history');
    Route::get('/bimbingan/dokumen/{jenis}/form', [BimbinganController::class, 'documentForm'])->name('bimbingan.dokumen.form');
    Route::get('/bimbingan/dokumen/{jenis}', [BimbinganController::class, 'downloadDocument'])->name('bimbingan.dokumen');
    Route::post('/bimbingan/slot', [BimbinganController::class, 'storeSlot'])->name('bimbingan.slot.store');
    Route::put('/bimbingan/slot/{slot}', [BimbinganController::class, 'updateSlot'])->name('bimbingan.slot.update');
     Route::post('/bimbingan/slot/{slot}/book', [BimbinganController::class, 'book'])->name('bimbingan.slot.book');
     Route::get('/bimbingan/slot/{slot}/siswa', [BimbinganController::class, 'students'])->name('bimbingan.slot.students');
     Route::delete('/bimbingan/booking/{booking}', [BimbinganController::class, 'cancelBooking'])->name('bimbingan.booking.cancel');
    Route::get('/bimbingan/booking/{booking}/catatan/create', [BimbinganController::class, 'createLog'])->name('bimbingan.log.create');
    Route::post('/bimbingan/booking/{booking}/catatan', [BimbinganController::class, 'storeLog'])->name('bimbingan.log.store');
    Route::patch('/bimbingan/catatan/{log}/status', [BimbinganController::class, 'updateLogStatus'])->name('bimbingan.log.status');

    Route::get('/jurnal', [JurnalAssessmentController::class, 'index'])->name('jurnal.index');
    Route::get('/jurnal/izin-guru', [JurnalAssessmentController::class, 'teacherPermissions'])->name('jurnal.teacher-permissions');
    Route::put('/jurnal/izin-guru', [JurnalAssessmentController::class, 'updateTeacherPermissions'])->name('jurnal.teacher-permissions.update');
    Route::post('/jurnal/siswa/kirim', [JurnalAssessmentController::class, 'studentSubmit'])->name('jurnal.student.submit');
    Route::get('/jurnal/siswa/{siswa}/edit', [JurnalAssessmentController::class, 'edit'])->name('jurnal.edit');
    Route::post('/jurnal/siswa/{siswa}', [JurnalAssessmentController::class, 'save'])->name('jurnal.save');
    Route::post('/jurnal/siswa/{siswa}/approve', [JurnalAssessmentController::class, 'approve'])->name('jurnal.approve');
    Route::get('/jurnal/admin/siswa/{siswa}', [JurnalAssessmentController::class, 'adminShow'])->name('jurnal.admin.show');
    Route::get('/jurnal/admin/siswa/{siswa}/unlock', [JurnalAssessmentController::class, 'unlockForm'])->name('jurnal.unlock.form');
    Route::post('/jurnal/admin/siswa/{siswa}/unlock', [JurnalAssessmentController::class, 'unlock'])->name('jurnal.unlock');
    Route::get('/jurnal/export', [JurnalAssessmentController::class, 'export'])->name('jurnal.export');
    Route::get('/jurnal/aspek', [JurnalAssessmentController::class, 'aspects'])->name('jurnal.aspects');
    Route::post('/jurnal/aspek', [JurnalAssessmentController::class, 'aspectStore'])->name('jurnal.aspects.store');
    Route::put('/jurnal/aspek/{aspect}', [JurnalAssessmentController::class, 'aspectUpdate'])->name('jurnal.aspects.update');
    Route::delete('/jurnal/aspek/{aspect}', [JurnalAssessmentController::class, 'aspectDestroy'])->name('jurnal.aspects.destroy');

    Route::get('/penilaian-akhir', [PklFinalGradeController::class, 'index'])->name('penilaian-akhir.index');
    Route::post('/penilaian-akhir/konfigurasi', [PklFinalGradeController::class, 'storeConfig'])->name('penilaian-akhir.konfigurasi.store');
    Route::post('/penilaian-akhir/preview', [PklFinalGradeController::class, 'preview'])->name('penilaian-akhir.preview');
    Route::post('/penilaian-akhir/hitung-ulang', [PklFinalGradeController::class, 'recalculateAll'])->name('penilaian-akhir.hitung-ulang');
    Route::get('/penilaian-akhir/siswa/{siswa}', [PklFinalGradeController::class, 'show'])->name('penilaian-akhir.siswa.show');
    Route::post('/penilaian-akhir/siswa/{siswa}/hitung', [PklFinalGradeController::class, 'recalculateOne'])->name('penilaian-akhir.siswa.hitung');
    Route::post('/penilaian-akhir/siswa/{siswa}/finalisasi', [PklFinalGradeController::class, 'finalize'])->name('penilaian-akhir.siswa.finalisasi');
    Route::get('/penilaian-akhir/saya', [PklFinalGradeController::class, 'mine'])->name('penilaian-akhir.saya');

    Route::get('/evaluasi/jurnal', [JurnalAssessmentController::class, 'index'])->name('evaluasi.jurnal');
    Route::view('/evaluasi/laporan-ppt', 'evaluasi.penilaian_laporan_ppt')->name('evaluasi.laporan-ppt');

    Route::get('/absensi-selfie', [AbsensiSelfiePklController::class, 'index'])->name('absensi-selfie.index');
    Route::get('/absensi-selfie/data', [AbsensiSelfiePklController::class, 'data'])->name('absensi-selfie.data');
    Route::get('/absensi-selfie/monitoring', [AbsensiSelfiePklController::class, 'monitoring'])->name('absensi-selfie.monitoring');
    Route::get('/absensi-selfie/monitoring/detail', [AbsensiSelfiePklController::class, 'monitoringDetail'])->name('absensi-selfie.monitoring.detail');

    // Sidang PKL
    Route::get('/sidang/ruangan', [RuanganSidangController::class, 'index'])->name('sidang.ruangan');
    Route::get('/sidang/ruangan/data', [RuanganSidangController::class, 'data'])->name('sidang.ruangan.data');
    Route::post('/sidang/ruangan', [RuanganSidangController::class, 'store'])->name('sidang.ruangan.store');
    Route::put('/sidang/ruangan/{id}', [RuanganSidangController::class, 'update'])->name('sidang.ruangan.update');
    Route::delete('/sidang/ruangan/{id}', [RuanganSidangController::class, 'destroy'])->name('sidang.ruangan.destroy');

    Route::get('/sidang/kriteria', [KriteriaSidangController::class, 'index'])->name('sidang.kriteria');
    Route::get('/sidang/kriteria/data', [KriteriaSidangController::class, 'data'])->name('sidang.kriteria.data');
    Route::post('/sidang/kriteria', [KriteriaSidangController::class, 'store'])->name('sidang.kriteria.store');
    Route::put('/sidang/kriteria/{id}', [KriteriaSidangController::class, 'update'])->name('sidang.kriteria.update');
    Route::delete('/sidang/kriteria/{id}', [KriteriaSidangController::class, 'destroy'])->name('sidang.kriteria.destroy');

     Route::get('/sidang/jadwal', [JadwalSidangController::class, 'index'])->name('sidang.jadwal');
     Route::get('/sidang/siap-generate', [JadwalSidangController::class, 'siapGenerate'])->name('sidang.siap-generate');
     Route::get('/sidang/bimbingan', fn () => redirect()->route('bimbingan.index'))->name('sidang.bimbingan');
    Route::get('/sidang/jadwal/data', [JadwalSidangController::class, 'data'])->name('sidang.jadwal.data');
    Route::get('/sidang/jadwal/availability', [JadwalSidangController::class, 'availability'])->name('sidang.jadwal.availability');
    Route::get('/sidang/jadwal/dokumen/{jenis}/form', [JadwalSidangController::class, 'documentForm'])->name('sidang.jadwal.dokumen.form');
    Route::get('/sidang/jadwal/dokumen/{jenis}', [JadwalSidangController::class, 'downloadDocument'])->name('sidang.jadwal.dokumen');
    Route::post('/sidang/jadwal', [JadwalSidangController::class, 'store'])->name('sidang.jadwal.store');
    Route::post('/sidang/jadwal/sidang', [JadwalSidangController::class, 'storeSidang'])->name('sidang.jadwal.sidang.store');
    Route::post('/sidang/jadwal/{jadwal}/batal', [JadwalSidangController::class, 'cancelSidang'])->name('sidang.jadwal.cancel');
    Route::post('/sidang/jadwal/generate', [JadwalSidangController::class, 'generate'])->name('sidang.jadwal.generate');
    Route::get('/sidang/jadwal/generate/progress/{token}', [JadwalSidangController::class, 'generationProgress'])->name('sidang.jadwal.generate.progress');
     Route::post('/sidang/jadwal/atur-sidang', [JadwalSidangController::class, 'aturSidang'])->name('sidang.jadwal.atur-sidang');
     Route::delete('/sidang/jadwal/{id}/bimbingan', [JadwalSidangController::class, 'cancelBimbingan'])->name('sidang.jadwal.bimbingan.cancel');
     Route::post('/sidang/jadwal/buka-kunci', [JadwalSidangController::class, 'bukaKunci'])->name('sidang.jadwal.buka-kunci');
    Route::put('/sidang/jadwal/{id}', [JadwalSidangController::class, 'update'])->name('sidang.jadwal.update');
  Route::post('/sidang/jadwal/bulk-delete', [JadwalSidangController::class, 'bulkDestroy'])->name('sidang.jadwal.bulk-delete');
  Route::post('/sidang/jadwal/reset-all', [JadwalSidangController::class, 'resetAll'])->name('sidang.jadwal.reset-all');
  Route::post('/sidang/jadwal/reset-student', [JadwalSidangController::class, 'resetStudent'])->name('sidang.jadwal.reset-student');
  Route::delete('/sidang/jadwal/{id}', [JadwalSidangController::class, 'destroy'])->name('sidang.jadwal.destroy');

     Route::get('/sidang/laporan', [SidangController::class, 'laporan'])->name('sidang.laporan');
     Route::post('/sidang/laporan', [SidangController::class, 'laporanStore'])->name('sidang.laporan.store');
     Route::get('/sidang/laporan/download', [SidangController::class, 'laporanDownload'])->name('sidang.laporan.download');
     Route::get('/sidang/laporan/presentasi', [SidangController::class, 'laporanPresentasi'])->name('sidang.laporan.presentasi');

    Route::get('/sidang/penilaian', [SidangController::class, 'penilaian'])->name('sidang.penilaian');
    Route::get('/sidang/penilaian/data', [SidangController::class, 'penilaianData'])->name('sidang.penilaian.data');
    Route::post('/sidang/penilaian', [SidangController::class, 'penilaianStore'])->name('sidang.penilaian.store');

    Route::get('/sidang/nilai', [SidangController::class, 'nilaiSiswa'])->name('sidang.nilai');

    Route::post('/sidang/sertifikat/generate', [SidangController::class, 'generateSertifikat'])->name('sidang.sertifikat.generate');
    Route::get('/sidang/sertifikat/cetak/{siswaId?}', [SidangController::class, 'cetakSertifikat'])->name('sidang.sertifikat.cetak');
    Route::get('/sidang/sertifikat/download/{siswaId?}', [SidangController::class, 'downloadSertifikat'])->name('sidang.sertifikat.download');
    Route::post('/absensi-selfie', [AbsensiSelfiePklController::class, 'store'])->name('absensi-selfie.store');

    Route::get('/pkl/jurnal-rekap', [PklController::class, 'jurnalRekap'])->name('pkl.jurnal-rekap');
    Route::post('/pkl/jurnal-rekap', [PklController::class, 'simpanJurnalRekap'])->name('pkl.jurnal-rekap.store');
    Route::post('/pkl/jurnal-rekap/bulk', [PklController::class, 'simpanJurnalRekapBulk'])->name('pkl.jurnal-rekap.bulk');

    Route::get('/pkl/{module}', [PklController::class, 'index'])->name('pkl.index');
    Route::get('/pkl/{module}/data', [PklController::class, 'data'])->name('pkl.data');
    Route::post('/pkl/{module}', [PklController::class, 'store'])->name('pkl.store');
    Route::put('/pkl/{module}/{id}', [PklController::class, 'update'])->name('pkl.update');
    Route::delete('/pkl/{module}/{id}', [PklController::class, 'destroy'])->name('pkl.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';

Route::get('/sidang/laporan/presentasi/file/{laporan}', [SidangController::class, 'laporanPresentasiFile'])
    ->middleware('signed')
    ->name('sidang.laporan.presentasi.file');

Route::middleware(['auth'])->group(function () {
    Route::view('/tempat-pkl', 'tempat_pkl');
    Route::view('/surat-izin', 'surat_izin');
    Route::view('/upload-kesediaan', 'tempat_pkl.upload_kesediaan');
    Route::view('/daftar-tempat', 'daftar_tempat');
});

Route::middleware(['auth'])->group(function () {

    // Halaman utama
    Route::get('/surat-izin-ortu', [SuratIzinOrtuController::class, 'index'])->name('surat-izin-ortu.index');

    // Untuk DataTables AJAX
    Route::get('/izin-ortu/data', [SuratIzinOrtuController::class, 'data'])->name('izin-ortu.data');

    // Simpan data (tambah)
    Route::post('/izin-ortu', [SuratIzinOrtuController::class, 'store'])->name('izin-ortu.store');

    // Edit data
    Route::get('/izin-ortu/{id}/edit', [SuratIzinOrtuController::class, 'edit'])->name('izin-ortu.edit');

    // Update data
    Route::put('/izin-ortu/{id}', [SuratIzinOrtuController::class, 'update'])->name('izin-ortu.update');

    // Hapus data
    Route::delete('/izin-ortu/{id}', [SuratIzinOrtuController::class, 'destroy'])->name('izin-ortu.destroy');

    Route::get('/izin-ortu/cetak/{id}', [SuratIzinOrtuController::class, 'cetak'])->name('izin-ortu.cetak');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/tempat-pkl', [TempatPklController::class, 'index'])->name('tempat-pkl.index');
    Route::get('/tempat-pkl/data', [TempatPklController::class, 'data'])->name('tempat-pkl.data');
    Route::post('/tempat-pkl', [TempatPklController::class, 'store'])->name('tempat-pkl.store');
    Route::get('/tempat-pkl/{id}/edit', [TempatPklController::class, 'edit']);
    Route::put('/tempat-pkl/{id}', [TempatPklController::class, 'update']);
    Route::put('/tempat-pkl/{id}/editPembimbing', [TempatPklController::class, 'editPembimbing'])->name('tempat-pkl.edit-pembimbing');
    Route::get('/tempat-pkl/cetak', [TempatPklController::class, 'index_cetak'])->name('tempat-pkl.index_cetak');
    Route::get('/tempat-pkl/set-tanggal', [TempatPklController::class, 'setTanggal'])->name('tempat-pkl.set-tanggal');
    Route::delete('/tempat-pkl/{id}', [TempatPklController::class, 'destroy'])->name('tempat-pkl.destroy');
    Route::get('/tempat-pkl/{id}/cetak', [TempatPklController::class, 'cetak'])->name('tempat-pkl.cetak');
    Route::get('/tempat-pkl/upload_kesediaan', [TempatPklController::class, 'upload_kesediaan'])->name('upload-kesediaan');
    Route::put('/tempat-pkl/update_kesediaan/{id}', [TempatPklController::class, 'update_kesediaan'])->name('update-kesediaan');
    Route::get('/tempat-pkl/cetak-amplop/{id}', [TempatPklController::class, 'cetakAmplop'])->name('tempat-pkl.cetak-amplop');
    Route::get('/tempat-pkl/cetak-amplop-word/{id}', [TempatPklController::class, 'cetakAmplopWord'])->name('tempat-pkl.cetak-amplop-word');
    Route::get('/tempat-pkl/export-excel', [TempatPklController::class, 'exportExcel'])->name('tempat-pkl.export-excel');

    Route::get('/sekolah', [SekolahController::class, 'index'])->name('sekolah.index');
    Route::get('/sekolah/data', [SekolahController::class, 'data'])->name('sekolah.data');
    Route::post('/sekolah', [SekolahController::class, 'store'])->name('sekolah.store');
    Route::get('/sekolah/{id}/edit', [SekolahController::class, 'edit'])->name('sekolah.edit');
    Route::put('/sekolah/{id}', [SekolahController::class, 'update'])->name('sekolah.update');
    Route::delete('/sekolah/{id}', [SekolahController::class, 'destroy'])->name('sekolah.destroy');
    Route::delete('/sekolah', [SekolahController::class, 'destroyMultiple'])->name('sekolah.destroyMultiple');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/siswa', [SiswaController::class, 'index'])->name('siswa.index');
    Route::get('/siswa/data', [SiswaController::class, 'data'])->name('siswa.data');
    Route::post('/siswa/generate-accounts', [SiswaController::class, 'generateAccounts'])->name('siswa.generate-accounts');
    Route::post('/siswa', [SiswaController::class, 'store'])->name('siswa.store');
    Route::get('/siswa/{id}/edit', [SiswaController::class, 'edit'])->name('siswa.edit');
    Route::put('/siswa/{id}', [SiswaController::class, 'update'])->name('siswa.update');
    Route::delete('/siswa/{id}', [SiswaController::class, 'destroy'])->name('siswa.destroy');
    Route::delete('/siswa', [SiswaController::class, 'destroyMultiple'])->name('siswa.destroyMultiple');
    Route::post('/siswa/import', [SiswaController::class, 'import'])->name('siswa.import');
    Route::get('/siswa/export-pdf', [SiswaController::class, 'exportPdf'])->name('siswa.export-pdf');
    Route::get('/siswa/download/template', [SiswaController::class, 'downloadTemplate'])->name('siswa.downloadTemplate');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/perusahaan', [PerusahaanController::class, 'index'])->name('perusahaan.index');
    Route::get('/perusahaan/data', [PerusahaanController::class, 'data'])->name('perusahaan.data');
    Route::get('/perusahaan/rekap-wilayah', [PerusahaanController::class, 'rekapWilayah'])->name('perusahaan.rekap-wilayah');
    Route::get('/perusahaan/export-excel', [PerusahaanController::class, 'exportExcel'])->name('perusahaan.export-excel');
    Route::get('/perusahaan/{id}/wilayah', [PerusahaanController::class, 'wilayahPerusahaan'])->name('perusahaan.wilayah');
    Route::get('/wilayah/provinsi', [PerusahaanController::class, 'provinsi'])->name('wilayah.provinsi');
    Route::get('/wilayah/kabupaten/{provinceId}', [PerusahaanController::class, 'kabupatenKota'])->name('wilayah.kabupaten');
    Route::get('/wilayah/kecamatan/{regencyId}', [PerusahaanController::class, 'kecamatan'])->name('wilayah.kecamatan');
    Route::get('/wilayah/desa/{districtId}', [PerusahaanController::class, 'desa'])->name('wilayah.desa');
    Route::post('/perusahaan', [PerusahaanController::class, 'store'])->name('perusahaan.store');
    Route::get('/perusahaan/{id}/edit', [PerusahaanController::class, 'edit'])->name('perusahaan.edit');
    Route::put('/perusahaan/{id}', [PerusahaanController::class, 'update'])->name('perusahaan.update');
    Route::delete('/perusahaan/{id}', [PerusahaanController::class, 'destroy'])->name('perusahaan.destroy');
    Route::delete('/perusahaan', [PerusahaanController::class, 'destroyMultiple'])->name('perusahaan.destroyMultiple');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/kelompok-bimbingan', [KelompokBimbinganController::class, 'index'])->name('kelompok-bimbingan.index');
    Route::get('/kelompok-bimbingan/penentuan', function () {
        return redirect()->route('kelompok-bimbingan.index');
    })->name('kelompok-bimbingan.penentuan');
    Route::post('/kelompok-bimbingan/generate-kelompok', [KelompokBimbinganController::class, 'generateKelompokKosong'])->name('kelompok-bimbingan.generate-kelompok');
    Route::post('/kelompok-bimbingan/otomatis', [KelompokBimbinganController::class, 'generateAutomatic'])->name('kelompok-bimbingan.generate-automatic');
    Route::post('/kelompok-bimbingan/manual', [KelompokBimbinganController::class, 'storeManual'])->name('kelompok-bimbingan.store-manual');
    Route::get('/kelompok-bimbingan/export-excel', [KelompokBimbinganController::class, 'exportExcel'])->name('kelompok-bimbingan.export-excel');
    Route::get('/kelompok-bimbingan/export-pdf', [KelompokBimbinganController::class, 'exportPdf'])->name('kelompok-bimbingan.export-pdf');
    Route::post('/kelompok-bimbingan/{id}/tambah-anggota', [KelompokBimbinganController::class, 'addAnggota'])->name('kelompok-bimbingan.add-anggota');
    Route::post('/kelompok-bimbingan/{id}/keluarkan-siswa', [KelompokBimbinganController::class, 'removeAnggota'])->name('kelompok-bimbingan.remove-anggota');
    Route::delete('/kelompok-bimbingan/reset', [KelompokBimbinganController::class, 'reset'])->name('kelompok-bimbingan.reset');
    Route::delete('/kelompok-bimbingan/{id}', [KelompokBimbinganController::class, 'destroy'])->name('kelompok-bimbingan.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/pembimbing', [PembimbingController::class, 'index'])->name('pembimbing.index');
    Route::get('/pembimbing/data', [PembimbingController::class, 'data'])->name('pembimbing.data');
    Route::post('/pembimbing/generate-accounts', [PembimbingController::class, 'generateAccounts'])->name('pembimbing.generate-accounts');
    Route::post('/pembimbing', [PembimbingController::class, 'store'])->name('pembimbing.store');
    Route::get('/pembimbing/{id}/edit', [PembimbingController::class, 'edit'])->name('pembimbing.edit');
    Route::put('/pembimbing/{id}', [PembimbingController::class, 'update'])->name('pembimbing.update');
    Route::delete('/pembimbing/{id}', [PembimbingController::class, 'destroy'])->name('pembimbing.destroy');
    Route::get('/pembimbing/export-excel', [PembimbingController::class, 'exportExcel'])->name('pembimbing.export-excel');
    Route::get('/pembimbing/export-pdf', [PembimbingController::class, 'exportPdf'])->name('pembimbing.export-pdf');
    Route::get('/pembimbing/download-template', [PembimbingController::class, 'downloadTemplate'])->name('pembimbing.download-template');
    Route::post('/pembimbing/import', [PembimbingController::class, 'import'])->name('pembimbing.import');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/pembimbing-perusahaan', [PembimbingPerusahaanController::class, 'index'])->name('pembimbing-perusahaan.index');
    Route::get('/pembimbing-perusahaan/data', [PembimbingPerusahaanController::class, 'data'])->name('pembimbing-perusahaan.data');
    Route::post('/pembimbing-perusahaan', [PembimbingPerusahaanController::class, 'store'])->name('pembimbing-perusahaan.store');
    Route::get('/pembimbing-perusahaan/{id}/edit', [PembimbingPerusahaanController::class, 'edit'])->name('pembimbing-perusahaan.edit');
    Route::put('/pembimbing-perusahaan/{id}', [PembimbingPerusahaanController::class, 'update'])->name('pembimbing-perusahaan.update');
    Route::delete('/pembimbing-perusahaan/{id}', [PembimbingPerusahaanController::class, 'destroy'])->name('pembimbing-perusahaan.destroy');
    Route::get('/pembimbing-perusahaan/cetak/{id}', [PembimbingPerusahaanController::class, 'cetak'])->name('pembimbing-perusahaan.cetak');
    Route::get('/pembimbing-perusahaan/export-excel', [PembimbingPerusahaanController::class, 'exportExcel'])->name('pembimbing-perusahaan.export-excel');
    Route::post('/pembimbing-perusahaan/import', [PembimbingPerusahaanController::class, 'import'])->name('pembimbing-perusahaan.import');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/pembekalan/materi', [MateriController::class, 'index'])->name('pembekalan.materi');
    Route::post('/pembekalan/materi', [MateriController::class, 'store'])->middleware('can:panitia')->name('pembekalan.materi.store');
    Route::put('/pembekalan/materi/{materi}', [MateriController::class, 'update'])->middleware('can:panitia')->name('pembekalan.materi.update');
    Route::delete('/pembekalan/materi/{materi}', [MateriController::class, 'destroy'])->middleware('can:panitia')->name('pembekalan.materi.destroy');
    Route::get('/pembekalan/tugas', [TugasPembekalanController::class, 'pageIndex'])->name('pembekalan.tugas');
    Route::post('/pembekalan/tugas', [TugasPembekalanController::class, 'pageStore'])->middleware('can:panitia')->name('pembekalan.tugas.store');
    Route::put('/pembekalan/tugas/{tugasPembekalan}', [TugasPembekalanController::class, 'pageUpdate'])->middleware('can:panitia')->name('pembekalan.tugas.update');
    Route::delete('/pembekalan/tugas/{tugasPembekalan}', [TugasPembekalanController::class, 'pageDestroy'])->middleware('can:panitia')->name('pembekalan.tugas.destroy');
    Route::get('/pembekalan/absensi', [AbsensiPembekalanController::class, 'pageIndex'])->name('pembekalan.absensi');
    Route::get('/pembekalan/absensi/input', [AbsensiPembekalanController::class, 'pageInput'])->name('pembekalan.absensi.input');
    Route::get('/pembekalan/absensi/input/students', [AbsensiPembekalanController::class, 'pageInputStudents'])->name('pembekalan.absensi.input.students');
    Route::get('/pembekalan/absensi/riwayat', [AbsensiPembekalanController::class, 'pageRiwayat'])->name('pembekalan.absensi.riwayat');
    Route::get('/pembekalan/absensi/detail', [AbsensiPembekalanController::class, 'pageDetailAbsensi'])->name('pembekalan.absensi.detail');
    Route::get('/pembekalan/absensi/formulir', [AbsensiPembekalanController::class, 'pageFormulir'])->name('pembekalan.absensi.formulir');
    Route::get('/pembekalan/absensi/formulir/pdf', [AbsensiPembekalanController::class, 'pageFormulirPdf'])->name('pembekalan.absensi.formulir.pdf');
    Route::get('/api/pembekalan/absensi/dashboard-cards', [AbsensiPembekalanController::class, 'getDashboardCardCounts'])->name('api.absensi.dashboard-cards');
    Route::get('/api/pembekalan/kelengkapan/dashboard-cards', [CekKelengkapanSiswaController::class, 'getDashboardCardCounts'])->name('api.kelengkapan.dashboard-cards');
    Route::get('/api/pembekalan/sikap/dashboard-cards', [NilaiSikapPembekalanController::class, 'getDashboardCardCounts'])->name('api.sikap.dashboard-cards');
    Route::get('/pembekalan/kelengkapan-siswa', [CekKelengkapanSiswaController::class, 'index'])->name('pembekalan.kelengkapan');
    Route::get('/pembekalan/kelengkapan-siswa/input/students', [CekKelengkapanSiswaController::class, 'inputStudents'])->name('pembekalan.kelengkapan.input.students');
    Route::post('/pembekalan/kelengkapan-siswa/bulk', [CekKelengkapanSiswaController::class, 'bulkStore'])->name('pembekalan.kelengkapan.bulk-store');
    Route::get('/pembekalan/kelengkapan-master', [KelengkapanSiswaItemController::class, 'index'])->middleware('can:panitia')->name('pembekalan.kelengkapan.master');
    Route::post('/pembekalan/kelengkapan-master', [KelengkapanSiswaItemController::class, 'store'])->middleware('can:panitia')->name('pembekalan.kelengkapan.master.store');
    Route::put('/pembekalan/kelengkapan-master/{kelengkapanSiswaItem}', [KelengkapanSiswaItemController::class, 'update'])->middleware('can:panitia')->name('pembekalan.kelengkapan.master.update');
    Route::delete('/pembekalan/kelengkapan-master/{kelengkapanSiswaItem}', [KelengkapanSiswaItemController::class, 'destroy'])->middleware('can:panitia')->name('pembekalan.kelengkapan.master.destroy');
    Route::get('/pembekalan/pembinaan', [PembinaanPembekalanController::class, 'index'])->name('pembekalan.pembinaan');
    Route::get('/pembekalan/pembinaan/export-excel', [PembinaanPembekalanController::class, 'exportExcel'])->name('pembekalan.pembinaan.export-excel');
    Route::get('/pembekalan/pembinaan/export-pdf', [PembinaanPembekalanController::class, 'exportPdf'])->name('pembekalan.pembinaan.export-pdf');
    Route::post('/pembekalan/pembinaan', [PembinaanPembekalanController::class, 'store'])->name('pembekalan.pembinaan.store');
    Route::put('/pembekalan/pembinaan/{pembinaanPembekalan}', [PembinaanPembekalanController::class, 'update'])->name('pembekalan.pembinaan.update');
    Route::delete('/pembekalan/pembinaan/{pembinaanPembekalan}', [PembinaanPembekalanController::class, 'destroy'])->name('pembekalan.pembinaan.destroy');
    Route::get('/pembekalan/pembinaan/{pembinaanPembekalan}/print', [PembinaanPembekalanController::class, 'print'])->name('pembekalan.pembinaan.print');
    Route::get('/pembekalan/pembinaan/{pembinaanPembekalan}/pdf', [PembinaanPembekalanController::class, 'pdf'])->name('pembekalan.pembinaan.pdf');
    Route::post('/pembekalan/absensi/bulk', [AbsensiPembekalanController::class, 'pageBulkStore'])->name('pembekalan.absensi.bulk-store');
    Route::post('/pembekalan/absensi/bulk-delete', [AbsensiPembekalanController::class, 'bulkDelete'])->name('pembekalan.absensi.bulk-delete');
    Route::put('/pembekalan/absensi/toggle', [AbsensiPembekalanController::class, 'toggleActivation'])->middleware('can:panitia')->name('pembekalan.absensi.toggle');
    Route::post('/pembekalan/absensi', [AbsensiPembekalanController::class, 'pageStore'])->name('pembekalan.absensi.store');
    Route::put('/pembekalan/absensi/{absensiPembekalan}', [AbsensiPembekalanController::class, 'pageUpdate'])->name('pembekalan.absensi.update');
    Route::delete('/pembekalan/absensi/{absensiPembekalan}', [AbsensiPembekalanController::class, 'pageDestroy'])->name('pembekalan.absensi.destroy');
    Route::get('/pembekalan/sikap', [NilaiSikapPembekalanController::class, 'pageIndex'])->name('pembekalan.sikap');
    Route::get('/pembekalan/sikap/input', [NilaiSikapPembekalanController::class, 'pageInput'])->name('pembekalan.sikap.input');
    Route::get('/pembekalan/sikap/input/students', [NilaiSikapPembekalanController::class, 'pageInputStudents'])->name('pembekalan.sikap.input.students');
    Route::get('/pembekalan/sikap/riwayat', [NilaiSikapPembekalanController::class, 'pageRiwayat'])->name('pembekalan.sikap.riwayat');
    Route::post('/pembekalan/sikap/bulk', [NilaiSikapPembekalanController::class, 'pageBulkStore'])->name('pembekalan.sikap.bulk-store');
    Route::post('/pembekalan/sikap', [NilaiSikapPembekalanController::class, 'pageStore'])->name('pembekalan.sikap.store');
    Route::put('/pembekalan/sikap/{nilaiSikapPembekalan}', [NilaiSikapPembekalanController::class, 'pageUpdate'])->name('pembekalan.sikap.update');
    Route::delete('/pembekalan/sikap/{nilaiSikapPembekalan}', [NilaiSikapPembekalanController::class, 'pageDestroy'])->name('pembekalan.sikap.destroy');
    Route::get('/pembekalan/jawaban-siswa', [JawabanTugasSiswaController::class, 'pageIndex'])->name('pembekalan.jawaban-siswa');
    Route::post('/pembekalan/jawaban-siswa/nilai/bulk', [NilaiTugasPembekalanController::class, 'pageBulkStore'])->middleware('can:pembimbing')->name('pembekalan.jawaban-siswa.nilai.bulk-store');
    Route::post('/pembekalan/jawaban-siswa/{jawabanTugasSiswa}/nilai', [NilaiTugasPembekalanController::class, 'pageStore'])->middleware('can:pembimbing')->name('pembekalan.jawaban-siswa.nilai.store');
    Route::get('/pembekalan', [PembekalanController::class, 'index'])->name('pembekalan.index');
    Route::get('/pembekalan/laporan', [PembekalanController::class, 'laporan'])->name('pembekalan.laporan');
    Route::get('/pembekalan/laporan/export-excel', [PembekalanController::class, 'exportExcel'])->name('pembekalan.laporan.export-excel');
    Route::get('/pembekalan/laporan/export-pdf', [PembekalanController::class, 'exportPdf'])->name('pembekalan.laporan.export-pdf');
    Route::get('/pembekalan/laporan-pembekalan-pkl', [PembekalanController::class, 'laporanPembekalanPklPembimbing'])->middleware('can:pembimbing')->name('pembekalan.laporan-pembekalan-pkl');
    Route::get('/pembekalan/laporan-pembekalan-pkl/export-absensi', [PembekalanController::class, 'exportLaporanPembekalanPklAbsensi'])->middleware('can:pembimbing')->name('pembekalan.laporan-pembekalan-pkl.export-absensi');
    Route::get('/pembekalan/laporan-pembekalan-pkl/export-nilai-tugas', [PembekalanController::class, 'exportLaporanPembekalanPklNilaiTugas'])->middleware('can:pembimbing')->name('pembekalan.laporan-pembekalan-pkl.export-nilai-tugas');

    // Laporan Absensi
    Route::get('/pembekalan/laporan-absensi', [AbsensiPembekalanController::class, 'laporan'])->name('pembekalan.laporan-absensi');

    // Laporan Catatan Sikap
    Route::get('/pembekalan/laporan-sikap', [NilaiSikapPembekalanController::class, 'laporan'])->name('pembekalan.laporan-sikap');

    // Laporan Kelengkapan
    Route::get('/pembekalan/laporan-kelengkapan', [CekKelengkapanSiswaController::class, 'laporan'])->name('pembekalan.laporan-kelengkapan');

    // Domain terpisah pembekalan (versi normalized)
    Route::prefix('pembekalan-domain')->group(function () {
        Route::apiResource('materi', MateriController::class);
        Route::apiResource('tugas', TugasPembekalanController::class);
        Route::apiResource('absensi', AbsensiPembekalanController::class);
        Route::apiResource('jawaban-siswa', JawabanTugasSiswaController::class);
        Route::apiResource('nilai-tugas', NilaiTugasPembekalanController::class);
        Route::apiResource('nilai-sikap', NilaiSikapPembekalanController::class);
    });

    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('/monitoring/data', [MonitoringController::class, 'data'])->name('monitoring.data');
    Route::get('/monitoring/pengembalian-dokumen', [MonitoringController::class, 'documentReturns'])->name('monitoring.document-returns');
    Route::put('/monitoring/pengembalian-dokumen/{tempatPkl}', [MonitoringController::class, 'updateDocumentReturn'])->name('monitoring.document-returns.update');
    Route::get('/monitoring/lihatdata/{id}', [MonitoringController::class, 'lihatdata'])->name('monitoring.lihatdata');
    Route::get('/monitoring/export-excel', [MonitoringController::class, 'exportExcel'])->name('monitoring.exportExcel');
    Route::get('/monitoring/download-excel', [MonitoringController::class, 'downloadExport'])->name('monitoring.downloadExcel');

    Route::get('/monitoring/set-tanggal', [MonitoringController::class, 'setTanggal'])->name('monitoring.set-tanggal');
    Route::post('/monitoring', [MonitoringController::class, 'store'])->name('monitoring.store');
    Route::get('/monitoring/{id}/edit', [MonitoringController::class, 'edit'])->name('monitoring.edit');
    Route::put('/monitoring/{id}', [MonitoringController::class, 'update'])->name('monitoring.update');
    Route::delete('/monitoring/{id}', [MonitoringController::class, 'destroy'])->name('monitoring.destroy');
    Route::get('/monitoring/data', [MonitoringController::class, 'data'])->name('monitoring.data');
    Route::get('/monitoring/cetak', [MonitoringController::class, 'index_cetak'])->name('monitoring.index_cetak');
    Route::get('/monitoring/cetak-monitoring/{id}', [MonitoringController::class, 'cetakMonitoring'])->name('monitoring.cetak-monitoring');
    Route::get('/monitoring/cetak-sppd/{id}', [MonitoringController::class, 'cetakSppd'])->name('monitoring.cetak-sppd');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/jurusan', [JurusanController::class, 'index'])->name('jurusan.index');
    Route::get('/jurusan/data', [JurusanController::class, 'data'])->name('jurusan.data');
    Route::post('/jurusan', [JurusanController::class, 'store'])->name('jurusan.store');
    Route::get('/jurusan/{id}/edit', [JurusanController::class, 'edit'])->name('jurusan.edit');
    Route::put('/jurusan/{id}', [JurusanController::class, 'update'])->name('jurusan.update');
    Route::delete('/jurusan/{id}', [JurusanController::class, 'destroy'])->name('jurusan.destroy');
    Route::post('/jurusan/import', [JurusanController::class, 'import'])->name('jurusan.import');
    Route::get('/jurusan/download/template', [JurusanController::class, 'downloadTemplate'])->name('jurusan.downloadTemplate');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/kelas', [KelasController::class, 'index'])->name('kelas.index');
    Route::get('/kelas/data', [KelasController::class, 'data'])->name('kelas.data');
    Route::post('/kelas', [KelasController::class, 'store'])->name('kelas.store');
    Route::post('/kelas/switch-xi-xii', [KelasController::class, 'switchXiToXii'])->name('kelas.switch-xi-xii');
    Route::post('/kelas/switch-xii-xi', [KelasController::class, 'switchXiiToXi'])->name('kelas.switch-xii-xi');
    Route::get('/kelas/{id}/edit', [KelasController::class, 'edit'])->name('kelas.edit');
    Route::put('/kelas/{id}', [KelasController::class, 'update'])->name('kelas.update');
    Route::delete('/kelas/{id}', [KelasController::class, 'destroy'])->name('kelas.destroy');
    Route::post('/kelas/import', [KelasController::class, 'import'])->name('kelas.import');
    Route::get('/kelas/download/template', [KelasController::class, 'downloadTemplate'])->name('kelas.downloadTemplate');
});

Route::middleware(['auth', 'can:panitia'])->group(function () {
    Route::get('/manajemen-user', [UserManagementController::class, 'index'])->name('user-management.index');
    Route::get('/manajemen-user/data', [UserManagementController::class, 'data'])->name('user-management.data');
    Route::post('/manajemen-user', [UserManagementController::class, 'store'])->name('user-management.store');
    Route::get('/manajemen-user/{user}/edit', [UserManagementController::class, 'edit'])->name('user-management.edit');
    Route::put('/manajemen-user/{user}', [UserManagementController::class, 'update'])->name('user-management.update');
    Route::delete('/manajemen-user/{user}', [UserManagementController::class, 'destroy'])->name('user-management.destroy');

    Route::get('/manajemen-role', [RoleManagementController::class, 'index'])->name('role-management.index');
    Route::get('/manajemen-role/data', [RoleManagementController::class, 'data'])->name('role-management.data');
    Route::post('/manajemen-role', [RoleManagementController::class, 'store'])->name('role-management.store');
    Route::get('/manajemen-role/{role}/edit', [RoleManagementController::class, 'edit'])->name('role-management.edit');
    Route::put('/manajemen-role/{role}', [RoleManagementController::class, 'update'])->name('role-management.update');
    Route::delete('/manajemen-role/{role}', [RoleManagementController::class, 'destroy'])->name('role-management.destroy');

    Route::get('/template-informasi', [MessageTemplateController::class, 'index'])->name('message-template.index');
    Route::get('/template-informasi/data', [MessageTemplateController::class, 'data'])->name('message-template.data');
    Route::get('/template-informasi/create', [MessageTemplateController::class, 'create'])->name('message-template.create');
    Route::get('/template-informasi/send-message', [MessageTemplateController::class, 'sendMessage'])->name('message-template.send-message');
    Route::get('/template-informasi/pengaturan-fonnte', [MessageTemplateController::class, 'fonnteSetting'])->name('message-template.fonnte-setting');
    Route::post('/template-informasi/pengaturan-fonnte', [MessageTemplateController::class, 'fonnteSettingStore'])->name('message-template.fonnte-setting.store');
    Route::post('/template-informasi/pengaturan-fonnte/test-connection', [MessageTemplateController::class, 'fonnteTestConnection'])->name('message-template.fonnte-test-connection');
    Route::post('/template-informasi/pengaturan-fonnte/test-send', [MessageTemplateController::class, 'fonnteTestSend'])->name('message-template.fonnte-test-send');
    Route::get('/template-informasi/logs', [MessageTemplateController::class, 'logs'])->name('message-template.logs');
    Route::get('/template-informasi/logs/data', [MessageTemplateController::class, 'logsData'])->name('message-template.logs-data');
    Route::post('/template-informasi', [MessageTemplateController::class, 'store'])->name('message-template.store');
    Route::get('/template-informasi/{messageTemplate}/edit', [MessageTemplateController::class, 'edit'])->name('message-template.edit');
    Route::put('/template-informasi/{messageTemplate}', [MessageTemplateController::class, 'update'])->name('message-template.update');
    Route::delete('/template-informasi/{messageTemplate}', [MessageTemplateController::class, 'destroy'])->name('message-template.destroy');
    Route::get('/template-informasi/{messageTemplate}/send', [MessageTemplateController::class, 'send'])->name('message-template.send');
    Route::post('/template-informasi/{messageTemplate}/send-personal', [MessageTemplateController::class, 'sendPersonal'])->name('message-template.send-personal');
    Route::post('/template-informasi/{messageTemplate}/send-mass', [MessageTemplateController::class, 'sendMass'])->name('message-template.send-mass');

    Route::get('/api/siswa-list', [MessageTemplateController::class, 'apiSiswaList'])->name('api.siswa-list');
    Route::get('/api/guru-list', [MessageTemplateController::class, 'apiGuruList'])->name('api.guru-list');
    Route::get('/api/orangtua-list', [MessageTemplateController::class, 'apiOrangtuaList'])->name('api.orangtua-list');

    Route::get('/setting/system', [\App\Http\Controllers\SystemSettingController::class, 'index'])->name('setting.system');
    Route::post('/setting/system/menu-kegiatan', [\App\Http\Controllers\SystemSettingController::class, 'updateMenuKegiatan'])->name('setting.menu-kegiatan');
    Route::post('/setting/system/clear-cache', [\App\Http\Controllers\SystemSettingController::class, 'clearCache'])->name('setting.clear-cache');
    Route::post('/setting/system/clear-sessions', [\App\Http\Controllers\SystemSettingController::class, 'clearSessions'])->name('setting.clear-sessions');
    Route::post('/setting/system/clear-views', [\App\Http\Controllers\SystemSettingController::class, 'clearViews'])->name('setting.clear-views');
    Route::post('/setting/system/clear-config', [\App\Http\Controllers\SystemSettingController::class, 'clearConfig'])->name('setting.clear-config');
    Route::post('/setting/system/clear-routes', [\App\Http\Controllers\SystemSettingController::class, 'clearRoutes'])->name('setting.clear-routes');
    Route::post('/setting/system/clear-all', [\App\Http\Controllers\SystemSettingController::class, 'clearAll'])->name('setting.clear-all');
    Route::post('/setting/system/absensi-waktu', [\App\Http\Controllers\SystemSettingController::class, 'updateAbsensiWaktu'])->name('setting.absensi-waktu');
});


Route::get('/test-fonnte', function () {

    $response = Http::withHeaders([
        'Authorization' => env('FONNTE_TOKEN')
    ])->asForm()->post('https://api.fonnte.com/send', [
        'target' => '628562087589',
        'message' => 'Halo, ini adalah pesan percobaan dari aplikasi SIPKL.'
    ]);

    return $response->json();
});
