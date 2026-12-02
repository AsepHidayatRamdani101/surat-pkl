# Architecture Existing

**Tanggal audit:** 1 Desember 2026

## Gaya arsitektur

Aplikasi memakai **Laravel MVC monolith** dengan satu web application, satu database relasional, session authentication, Blade view, dan endpoint JSON/AJAX untuk DataTables. Tidak terlihat pemisahan microservice atau SPA.

```text
Browser
  -> routes/web.php
  -> web middleware group
  -> Controller
       -> Eloquent / Query Builder
       -> Support / Service / Storage / PDF / Excel / HTTP
  -> Blade / JSON / PDF
```

`routes/api.php` tersedia, tetapi mayoritas fitur bisnis berada di `routes/web.php` dan memakai middleware web/session.

## Bootstrap dan middleware

`bootstrap/app.php` mengikat HTTP Kernel, Console Kernel, dan Exception Handler. `app/Http/Kernel.php` mendefinisikan:

- Global: proxy, CORS, maintenance, post size, trim strings, convert empty strings.
- `web`: cookies, session, error sharing, CSRF, route binding, `ApplyActiveRole`, `ReadOnlyForPimpinan`.
- `api`: throttle `api` dan route binding.
- Alias: `auth`, `guest`, `can`, `verified`, `throttle`, dan middleware Laravel lain.

`ApplyActiveRole` memungkinkan user dasar `pembimbing` memilih role waka atau wali kelas pada session request tanpa mengubah role database. `ReadOnlyForPimpinan` memblokir mutasi role pimpinan/wali kelas, dengan pengecualian pengelolaan ruangan oleh `waka_sarpras`.

## Authentication dan authorization

- Guard default: `web` session.
- Provider: Eloquent `App\\Models\\User`.
- Akun siswa dicari melalui `users.username = siswa.nis`; akun pembimbing melalui `users.username = pembimbings.nip_pembimbing`.
- `User` memakai `HasApiTokens`, `HasFactory`, `Notifiable`, dan Spatie `HasRoles`.
- Gate custom tersedia untuk `kepala_program`, `panitia`, `siswa`, `pembimbing`, role pimpinan, `wali_kelas`, `pimpinan`, dan menu kegiatan.
- Spatie Permission juga aktif dengan tabel roles/permissions/pivot, namun mayoritas controller tetap membandingkan `user->role`.

### Akses modul Sidang yang ditemukan

| Fitur | Panitia | Pembimbing | Siswa | Pimpinan |
|---|---:|---:|---:|---:|
| Ruangan view/data | Ya | Ya | Ya | Ya; sarpras dapat mutasi |
| Kriteria view/data | Ya | data | data/read | read |
| Kriteria CRUD | Ya | Tidak | Tidak | Tidak |
| Jadwal view/data | Ya | siswa bimbingan | diri sendiri | read |
| Jadwal create/update/delete | Ya | create/delete bimbingan sendiri | Tidak | Tidak |
| Upload laporan | Tidak | Tidak | diri sendiri | Tidak |
| Penilaian view/data | Ya | siswa terkait | Tidak | read |
| Simpan nilai | Ya | Ya, ownership POST perlu diperketat | Tidak | Tidak |
| Nilai siswa | Tidak | Tidak | diri sendiri | Tidak |
| Generate sertifikat | Ya | Tidak | Tidak | Tidak |

Matrix ini berasal dari code inspection. Beberapa route hanya memakai `auth`, sehingga controller/middleware menjadi enforcement utama.

## Route dan controller

`routes/web.php` memiliki sekitar 355 route aktif. Domain utama: dashboard/role switching, master data, kelompok bimbingan, pembekalan, PKL/monitoring, Sidang, sertifikat, user/role management, dan pesan Fonnte.

Controller Sidang terdiri dari:

- `SidangController`: laporan, penilaian, nilai siswa, generate/cetak/download sertifikat.
- `KriteriaSidangController`: CRUD kriteria dan rubrik.
- `JadwalSidangController`: DataTables, create/update/delete, bulk delete, generate, lock/unlock, conflict check.
- `RuanganSidangController`: CRUD ruangan.

Response bercampur: Blade halaman, JSON untuk DataTables/mutasi AJAX, PDF untuk cetak.

## View dan frontend

- Blade dikelompokkan per domain: `sidang`, `pembekalan`, `siswa`, `pkl`, dan lainnya.
- Layout utama berada di `resources/views/layouts` dan vendor AdminLTE.
- View Sidang yang ada: ruangan, kriteria, jadwal, laporan, penilaian, nilai, serta cetak/PDF sertifikat.
- DataTables digunakan untuk daftar besar; view Sidang juga menghitung preview nilai akhir di browser dengan map bobot.
- Vite entrypoint hanya `resources/css/app.css` dan `resources/js/app.js`.
- AdminLTE/Bootstrap dan Tailwind/Breeze hidup berdampingan; tidak ada framework SPA.

## Modul Sidang existing

### Laporan

Satu `LaporanSidang` per siswa. Upload menerima PDF/PPT/PPTX maksimal 20 MB, disimpan pada disk public di `laporan-sidang`. Upload baru menghapus file lama dan update record.

### Jadwal

Jadwal memiliki jenis `bimbingan` atau `sidang`. Controller membatasi siswa berdasarkan assignment, memvalidasi tanggal/jam, mendeteksi bentrok pembimbing/ruangan, dan mengunci jadwal sidang setelah disimpan. Migration terakhir menambahkan `terkunci` dan `jeda_menit`.

### Penilaian

Kriteria configurable dengan rubrik optional. Nilai tersimpan satu record per siswa-per-kriteria, evaluator pembimbing nullable. Siswa melihat nilainya sendiri; panitia/pembimbing melihat sesuai scope; pimpinan membaca melalui `RoleRegistry` dan middleware read-only.

### Sertifikat

Panitia menghasilkan satu sertifikat per siswa setelah seluruh kriteria memiliki nilai. Nomor dibuat `SSD/{NIS}/{tahun}`. View cetak/PDF memuat rincian kriteria, bobot, nilai, identitas sekolah, background, font, dan assessment sertifikat jurusan bila tersedia.

## Kekuatan existing

- Migration incremental merekam evolusi domain.
- Foreign key, unique constraint, cascade/null-on-delete sudah digunakan.
- Pembagian view/controller per domain mudah dinavigasi.
- Ada helper/service/support untuk role, rekap, jam sidang, formatter, PDF, wilayah.
- Banyak endpoint sudah melakukan pembatasan scope siswa.
- Lock jadwal mencegah perubahan tanpa otorisasi panitia.

## Area perbaikan

- Otorisasi object-level perlu dipusatkan pada Policy/service, terutama nilai sidang dan laporan.
- Logika nilai akhir berada di `SidangController` dan `RekapNilaiSiswa`.
- `SidangController` mencampur upload, authorization, kalkulasi, generate sertifikat, dan rendering data.
- Role custom dan Spatie Permission berpotensi memberi hasil berbeda.
- Scope periode belum menjadi bagian umum dari aggregate.
- Route `auth` saja membuat keamanan bergantung pada pemeriksaan manual controller.
- Automated test belum menjadi bagian nyata dari alur domain yang diaudit.

Remediasi yang telah diterapkan: `SidangAccess` sekarang memeriksa ownership pembimbing pada penyimpanan nilai dan akses sertifikat; `SidangAssessmentCalculator` menjadi sumber kalkulasi/predikat bersama; nilai menyimpan snapshot kriteria; kriteria yang sudah dipakai tidak dapat diubah/dihapus; role custom dan pivot Spatie disinkronkan; operasi nilai dan sertifikat memakai transaksi.

## Rekomendasi target arsitektur 2026

```text
Domain/Sidang/
  Actions/  FinalizeAssessment, GenerateCertificate, ScheduleSession
  Services/ AssessmentCalculator, ScheduleConflictChecker
  Policies/ NilaiSidangPolicy, LaporanSidangPolicy, JadwalSidangPolicy
  Data/     DTO/filter request bila diperlukan
```

Tahapan aman:

1. Dokumentasikan periode dan ownership siswa.
2. Tambahkan test karakterisasi terhadap rumus dan endpoint existing.
3. Extract calculator tanpa mengubah output.
4. Tambahkan policy dan gunakan pada route/controller.
5. Baru tambah migration additive untuk periode, evaluator, status final, atau snapshot sesuai keputusan bisnis.
6. Integrasikan sertifikat setelah nilai final immutable.

## Keputusan sebelum coding

- Apakah ada banyak tahun/gelombang PKL secara bersamaan?
- Apakah satu siswa dapat memiliki lebih dari satu penguji?
- Apakah nilai dapat diedit setelah finalisasi panitia?
- Apakah bobot harus tepat 100% atau dinormalisasi seperti sekarang?
- Apakah `users.role` atau Spatie menjadi sumber authorization resmi?
- Apakah laporan/sertifikat perlu histori per periode?
