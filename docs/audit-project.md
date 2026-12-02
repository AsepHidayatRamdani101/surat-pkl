# Audit Project Laravel PKL

**Tanggal audit:** 1 Desember 2026  
**Metode:** inspeksi read-only terhadap source code, migration, konfigurasi, route terdaftar, model, controller, view, dan database aktif. Tidak ada kode aplikasi, migration, atau data database yang diubah.

## Ringkasan eksekutif

Aplikasi ini adalah aplikasi monolit Laravel untuk pengelolaan PKL sekolah. Domain yang sudah berjalan mencakup master akademik, data siswa dan perusahaan, penentuan pembimbing, pembekalan, bimbingan, monitoring, absensi PKL, jurnal/resume, sertifikat, serta Sidang PKL.

Modul **Bimbingan PKL** dan **Sidang PKL** sudah tersedia. Migration `2026_10_29_000003_create_sidang_pkl_tables.php` membuat tabel ruangan, kriteria/rubrik, jadwal, laporan, nilai, dan sertifikat. Migration berikutnya menambahkan penguncian jadwal serta dukungan role/menu.

## Versi dan teknologi

| Komponen | Hasil audit |
|---|---|
| Laravel | 10.48.29 (`laravel/framework ^10.10`) |
| PHP | 8.2.31 CLI; `composer.json` mensyaratkan `^8.1` |
| Database | MySQL (`DB_CONNECTION=mysql`, port 3306 pada `.env.example`); database aktif dapat diakses |
| Auth | Session guard `web`, provider Eloquent `App\\Models\\User` |
| Frontend | Blade server-rendered, Vite 6, JavaScript/AJAX, Alpine.js tersedia |
| CSS/UI | AdminLTE 3.15/Bootstrap pada mayoritas halaman; Tailwind CSS 3.1 pada aset/layout tertentu |
| ORM | Eloquent |
| Role/permission | `users.role` custom + Spatie Laravel Permission 6.17 (`HasRoles`); Gate custom |
| Route aktif | 355 route menurut `php artisan route:list --except-vendor` |
| Migration | Seluruh migration terdeteksi berstatus `Ran` pada `php artisan migrate:status` |

Dependensi penting lain: Sanctum, Breeze, DomPDF, PhpSpreadsheet, PhpWord, Smalot PDF Parser, Guzzle, Sweet Alert, dan Yajra DataTables. Tidak ditemukan React, Vue, Inertia, atau Livewire.

## Struktur aplikasi

```text
app/Http/Controllers/       controller web/API per domain
app/Http/Middleware/        auth, active role, read-only pimpinan, CSRF
app/Models/                 model Eloquent
app/Providers/              service provider dan Gate
app/Services/               layanan integrasi/wilayah
app/Support/                role registry, rekap, formatter, helper domain
config/                     konfigurasi Laravel, AdminLTE, permission, PDF
database/migrations/        migration terurut 2014–2026
resources/views/            Blade view, layout, partial, dan view cetak
resources/js, resources/css entrypoint Vite
routes/                     web, auth, api, channels, console
storage/ dan public/        runtime, upload, asset, storage link
```

Arsitektur aktual adalah **MVC monolit dengan controller yang cukup gemuk**. Sebagian logika domain sudah dipindahkan ke `app/Support`/`app/Services`, tetapi modul Sidang masih memusatkan alur penilaian, kalkulasi, sertifikat, dan otorisasi di `SidangController`.

## Modul yang sudah berjalan

- **Master:** jurusan, kelas, siswa, perusahaan, sekolah, pembimbing sekolah, pembimbing perusahaan.
- **Penempatan PKL:** tempat PKL, surat kesediaan/izin, data pembimbing instansi, status pelaksanaan.
- **Bimbingan/pembekalan:** kelompok bimbingan otomatis/manual, assignment siswa-pembimbing, materi, tugas, jawaban, nilai tugas, nilai sikap, absensi, kelengkapan, pembinaan, laporan/export.
- **Pelaksanaan PKL:** absensi periode, resume bulanan, upload jurnal, rekap jurnal, selfie GPS, monitoring.
- **Sidang:** ruangan, kriteria/rubrik, jadwal bimbingan/sidang, generator jadwal, deteksi bentrok, lock jadwal, laporan PDF/PPT, penilaian, nilai siswa, sertifikat.
- **Pendukung:** sertifikat pelaksanaan/pembekalan, pengaturan template/font/background, dashboard, import/export Excel/PDF, pesan WhatsApp Fonnte.

## Middleware, auth, dan role

- Guard default adalah session `web`; model user adalah `App\\Models\\User`.
- `User` memakai `HasRoles` Spatie, tetapi mayoritas controller memakai string `users.role` dan Gate custom dari `AuthServiceProvider`.
- Role yang ditemukan: `kepala_program`, `panitia`, `siswa`, `pembimbing`, `wali_kelas`, serta role pimpinan dari `RoleRegistry`: `kepala_sekolah`, `waka_kurikulum`, `waka_hubin`, `waka_kesiswaan`, `waka_sarpras`, `waka_bina_program`.
- `ApplyActiveRole` mengizinkan akun pembimbing berganti role waka/wali kelas pada session tanpa mengubah database.
- `ReadOnlyForPimpinan` memblokir mutasi role pimpinan/wali kelas, dengan pengecualian pengelolaan ruangan oleh `waka_sarpras`.
- Banyak route CRUD hanya memakai `auth`, sehingga controller menjadi enforcement role. Fitur baru sebaiknya menambah policy/permission object-level, bukan mengandalkan filter DataTables.

## Modul penilaian sidang dan perhitungan nilai

Alur yang terverifikasi:

1. Panitia mengelola `kriteria_sidangs` dan optional `rubrik_kriteria_sidangs`.
2. Pembimbing/panitia mengirim array nilai ke `POST /sidang/penilaian`.
3. `NilaiSidang::updateOrCreate()` menyimpan satu nilai per `(siswa_id, kriteria_sidang_id)` dengan skala 0–100.
4. `SidangController::hitungNilaiAkhir()` menghitung:

   ```text
   SUM(nilai x bobot) / SUM(bobot), jika ada bobot positif
   rata-rata nilai, jika seluruh bobot nol
   hasil dibulatkan 2 desimal
   ```

5. Predikat: `>=90 Sangat Baik (A)`, `>=80 Baik (B)`, `>=70 Cukup (C)`, selain itu `Perlu Bimbingan (D)`.
6. Panitia dapat generate sertifikat jika jumlah nilai memenuhi seluruh jumlah kriteria. Hasil disnapshot ke `sertifikat_sidangs.nilai_akhir` dan `predikat`.
7. `app/Support/RekapNilaiSiswa.php` mengulang rumus serupa untuk rekap, sehingga ada peluang perbedaan jika rumus kelak berubah.

## Temuan risiko dan potensi konflik

### Prioritas tinggi

1. **Dua sumber otorisasi:** `users.role` dan Spatie Permission dapat tidak sinkron.
2. **Ownership endpoint nilai:** `penilaianStore()` memvalidasi `siswa_id` ada, tetapi tidak memvalidasi siswa tersebut milik pembimbing yang login. Filter daftar bukan pengganti authorization POST.
3. **Kriteria dapat berubah setelah nilai tersimpan:** nilai akhir sertifikat disnapshot, tetapi rincian sertifikat mengambil kriteria terbaru; histori dapat tidak reproducible.
4. **Tiga representasi assignment:** `kelompok_bimbingan.pembimbing_id` legacy, pivot kelompok-pembimbing, dan pivot langsung `pembimbing_siswa` harus dijaga konsisten.

### Prioritas menengah

5. Total bobot kriteria tidak diwajibkan tepat 100%; sistem menormalisasi dengan total aktual.
6. `updateOrCreate` meng-overwrite nilai dan evaluator terakhir; belum mendukung beberapa penguji per kriteria.
7. `laporan_sidangs` dan `sertifikat_sidangs` unique per siswa, sehingga hanya satu siklus aktif tanpa entitas periode.
8. Tidak ada entitas tahun ajaran/periode PKL yang menjadi scope bersama; data antar angkatan berpotensi bercampur.
9. Migration `create_sppd_settings_table` membuat `settingtanggal`, tetapi `down()` menyebut `sppd_settings`.
10. UI mencampur AdminLTE/Bootstrap dan Tailwind/Breeze; komponen baru harus mengikuti layout domain yang dituju.
11. Cascade delete pada master dapat menghapus histori transaksi; kebijakan archive belum seragam.

## Fitur yang dapat digunakan kembali

- `SidangController`, `KriteriaSidang`, `RubrikKriteriaSidang`, dan `JadwalSidangController`.
- `JamKerjaSidang` untuk slot/jam dan conflict logic yang sudah ada.
- `KelompokBimbinganController` serta pivot assignment pembimbing-siswa.
- `RoleRegistry`, `WakaRole`, `WaliKelasRole`, `ApplyActiveRole`, `ReadOnlyForPimpinan`.
- `DataTables` dan partial table script/style.
- `BuildsSertifikatData`, DomPDF, pengaturan font/background/layout.
- `RekapNilaiSiswa`, `PimpinanDashboardData`, import/export Excel/PDF.
- `Storage` public untuk upload dan `MessageTemplate`/`MessageLog` untuk notifikasi.

## Rekomendasi arsitektur pengembangan

1. Tetapkan entitas periode PKL/tahun ajaran sebagai scope data baru sebelum fitur 2026.
2. Pisahkan bounded context ringan: Bimbingan, Sidang, Penilaian, Jadwal, Sertifikat.
3. Satukan perhitungan nilai dalam satu service yang dipakai controller, rekap, dashboard, dan sertifikat.
4. Tambahkan policy object-level untuk siswa, nilai, laporan, dan jadwal.
5. Putuskan apakah satu siswa mempunyai banyak penguji; bila ya, jangan memperluas kolom evaluator tunggal secara ad hoc.
6. Snapshot periode, bobot, nama kriteria, evaluator, waktu finalisasi, dan status publikasi saat nilai difinalkan.
7. Gunakan transaksi untuk penyimpanan nilai bulk, generate sertifikat, perubahan kriteria+rublik, dan generator jadwal.
8. Gunakan migration additive dan backfill yang dapat diulang; jangan mengedit migration lama.
9. Standarkan sumber role secara bertahap; gunakan satu sumber kebenaran authorization jangka panjang.
10. Tambahkan automated test untuk authorization matrix, ownership, rumus nilai, pembulatan, dan perubahan kriteria.

## Kesimpulan

Project siap dikembangkan dari fondasi existing, khususnya modul Bimbingan dan Sidang. Keputusan bisnis yang perlu disetujui sebelum coding adalah scope periode/tahun ajaran, model banyak penguji atau satu evaluator, aturan finalisasi nilai, dan sumber role resmi. Audit ini tidak mengubah kode atau database.

## Status remediasi risiko utama

Perubahan setelah audit:

- Ownership penilaian dan akses sertifikat pembimbing sekarang diperiksa melalui `SidangAccess` terhadap assignment kelompok legacy, pivot multi-pembimbing, pivot langsung, dan jadwal.
- Perhitungan nilai/predikat dipusatkan pada `SidangAssessmentCalculator` dan digunakan controller Sidang serta rekap siswa.
- `nilai_sidangs` sekarang menyimpan snapshot nama dan bobot kriteria. Data lama telah di-backfill melalui migration baru.
- Kriteria yang sudah dipakai penilaian tidak dapat diubah atau dihapus, sehingga foreign key cascade tidak merusak histori.
- `users.role` dipertahankan sebagai sumber kompatibilitas, sementara role Spatie disinkronkan saat user disimpan dan melalui backfill migration.
- Penyimpanan nilai bulk dan generate sertifikat dibungkus transaksi.

Risiko yang masih memerlukan keputusan bisnis/pekerjaan lanjutan: scope periode/tahun ajaran, dukungan multi-penguji, finalisasi nilai immutable, serta kebijakan archive master.
