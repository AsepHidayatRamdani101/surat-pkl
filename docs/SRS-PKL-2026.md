# Software Requirements Specification (SRS)
# Sistem Bimbingan dan Sidang PKL 2026

**Institusi:** SMKN 8 Garut  
**Versi:** 1.0 Draft  
**Status:** Menunggu persetujuan pemilik sistem  
**Tanggal:** 1 Desember 2026

## 1. Tujuan dokumen

Dokumen ini mendefinisikan kebutuhan fungsional dan nonfungsional untuk pengembangan Sistem Bimbingan dan Sidang PKL 2026. Dokumen menjadi acuan analisis detail, desain, implementasi, pengujian, dan penerimaan pengguna.

SRS ini disusun berdasarkan audit project existing. Sistem tidak boleh membuat ulang modul penilaian sidang tanpa terlebih dahulu menggunakan atau memperluas modul existing secara kompatibel.

## 2. Ruang lingkup

### In scope

1. Manajemen jadwal dan catatan Bimbingan PKL.
2. Penilaian jurnal PKL untuk September, Oktober, dan November 2026.
3. Penjadwalan Sidang PKL oleh guru pembimbing/penguji.
4. Penilaian sidang menggunakan aspek/kriteria sidang existing.
5. Pengaturan bobot jurnal dan sidang per periode PKL.
6. Perhitungan nilai akhir.
7. Berita acara sidang digital dan PDF.
8. Monitoring admin/panitia.
9. Audit finalisasi, perubahan, pembatalan, dan pembukaan kunci.

### Out of scope

- Penggantian sistem authentication existing.
- Penghapusan atau refactoring besar modul PKL existing.
- Pembuatan framework frontend baru.
- Perubahan aturan akademik di luar PKL 2026.
- Dukungan multi-penguji untuk siswa di luar ketentuan bahwa guru pembimbingnya menjadi penguji.

## 3. Pengguna dan hak akses

| Role | Tanggung jawab utama | Batas akses |
|---|---|---|
| Admin/Panitia PKL | Mengelola master, periode, bobot, monitoring, otorisasi perubahan terkunci, berita acara, laporan | Semua siswa dan kegiatan dalam periode yang dikelola |
| Guru Pembimbing/Penguji | Membuka jadwal bimbingan dan sidang, memilih siswa bimbingan, mengisi catatan/penilaian, finalisasi nilai yang menjadi tanggung jawabnya | Hanya siswa bimbingannya; identitas guru diambil dari akun login |
| Siswa | Memilih jadwal bimbingan gurunya, melihat catatan/riwayat, melihat nilai jurnal dan sidang, melihat berita acara yang dipublikasikan | Hanya data dirinya sendiri; tidak dapat mengubah nilai atau jadwal |

### Sumber identitas dan ownership

- Akun guru dipetakan ke data `pembimbings` melalui identitas login existing.
- Akun siswa dipetakan ke data `siswa` melalui identitas login existing.
- Sistem harus menggunakan assignment bimbingan existing sebagai sumber siswa bimbingan.
- Siswa tidak boleh memilih jadwal guru lain meskipun mengetahui URL atau ID jadwal.
- Guru tidak boleh membuat jadwal, catatan, atau nilai untuk siswa di luar assignment-nya.

## 4. Konteks existing dan keputusan integrasi

Project existing sudah memiliki:

- `kelompok_bimbingan`, pivot kelompok-siswa, pivot kelompok-pembimbing, dan pivot pembimbing-siswa.
- `jadwal_sidangs` dengan jenis `bimbingan`/`sidang`, ruangan, pembimbing, lock, tanggal, dan jam.
- `kriteria_sidangs`, `rubrik_kriteria_sidangs`, `nilai_sidangs`, `laporan_sidangs`, dan `sertifikat_sidangs`.
- Controller Sidang, generator jadwal, validasi benturan, lock jadwal, dan kalkulator nilai berbobot.
- Data jurnal/resume/rekap PKL existing, tetapi penilaian tiga bulan sesuai SRS ini perlu dipastikan sebagai model requirement tersendiri.

### Keputusan integrasi wajib

1. Aspek/kriteria sidang existing menjadi sumber aspek penilaian; tidak boleh ada tabel penilaian sidang kedua dengan makna sama.
2. Nilai jurnal September–November harus memiliki identitas periode PKL dan bulan penilaian.
3. Bobot harus disimpan per periode PKL. Perubahan bobot periode baru tidak boleh menghitung ulang periode lama.
4. Nilai akhir final harus memiliki snapshot nilai jurnal, nilai sidang, bobot, dan rumus yang digunakan.
5. Jadwal yang dibatalkan tidak dihapus secara diam-diam; status dan riwayat perubahan harus tersedia.
6. Jika tabel existing tidak dapat menampung audit/finalisasi secara aman, desain menggunakan tabel/kolom additive, bukan mengubah data historis secara destruktif.

## 5. User stories

### Admin/Panitia

- Sebagai admin, saya ingin mengaktifkan periode PKL 2026 agar seluruh transaksi terikat pada periode yang benar.
- Sebagai admin, saya ingin mengatur bobot jurnal dan sidang dengan total tepat 100%.
- Sebagai admin, saya ingin memonitor seluruh jadwal, catatan bimbingan, nilai, status finalisasi, dan benturan.
- Sebagai admin, saya ingin membuka kunci nilai atau jadwal dengan alasan dan audit trail.
- Sebagai admin, saya ingin menghasilkan berita acara digital/PDF untuk sidang yang datanya lengkap dan final.
- Sebagai admin, saya ingin melihat histori pembatalan/perubahan jadwal dan mengetahui siapa yang melakukan perubahan.

### Guru Pembimbing/Penguji

- Sebagai guru, saya ingin membuka beberapa slot bimbingan dengan tanggal, jam, dan kuota.
- Sebagai guru, saya ingin melihat siswa yang memilih slot saya.
- Sebagai guru, saya ingin mengisi satu catatan bimbingan untuk setiap pertemuan.
- Sebagai guru, saya ingin memberi nilai jurnal September, Oktober, dan November serta menyimpan draft.
- Sebagai guru, saya ingin memfinalisasi nilai jurnal dan nilai sidang yang menjadi tanggung jawab saya.
- Sebagai guru, saya ingin menjadwalkan sidang untuk siswa bimbingan saya dengan durasi otomatis 20 menit.
- Sebagai guru, saya ingin mengetahui jika jadwal bertabrakan sebelum disimpan.

### Siswa

- Sebagai siswa, saya ingin melihat hanya slot bimbingan guru pembimbing saya.
- Sebagai siswa, saya ingin memilih slot yang masih memiliki kuota.
- Sebagai siswa, saya ingin melihat riwayat dan catatan setiap pertemuan bimbingan.
- Sebagai siswa, saya ingin melihat nilai jurnal dan nilai sidang setelah dipublikasikan.
- Sebagai siswa, saya ingin melihat atau mengunduh berita acara jika sudah diterbitkan.

## 6. Use case utama

| ID | Use case | Aktor | Hasil |
|---|---|---|---|
| UC-01 | Kelola periode dan bobot | Admin | Periode aktif dan bobot valid total 100% |
| UC-02 | Buka slot bimbingan | Guru | Slot bimbingan berstatus terbuka dengan kuota |
| UC-03 | Pilih slot bimbingan | Siswa | Reservasi siswa tercatat, kuota berkurang |
| UC-04 | Isi catatan bimbingan | Guru | Satu catatan per pertemuan tersimpan |
| UC-05 | Monitor bimbingan | Admin | Seluruh slot, peserta, dan catatan dapat ditinjau |
| UC-06 | Input draft nilai jurnal | Guru | Nilai 3 bulan tersimpan sebagai draft |
| UC-07 | Finalisasi nilai jurnal | Guru/Admin | Nilai terkunci dan memiliki waktu/pelaku finalisasi |
| UC-08 | Buka jadwal sidang | Guru | Jadwal satu siswa, 20 menit, ruangan dan identitas tervalidasi |
| UC-09 | Ubah/batalkan jadwal | Guru/Admin | Perubahan berstatus/audit, slot dapat dipakai lagi |
| UC-10 | Nilai sidang | Guru/Penguji | Nilai per aspek existing tersimpan |
| UC-11 | Hitung nilai akhir | Sistem | Nilai akhir berdasarkan snapshot bobot/nilai |
| UC-12 | Terbitkan berita acara | Admin | Dokumen digital/PDF siap dilihat/diunduh |

## 7. Kebutuhan fungsional

### FR-01 Periode dan bobot

- Sistem menyediakan periode PKL `PKL 2026` dengan status draft, aktif, selesai, atau diarsipkan.
- Admin dapat menetapkan bobot rata-rata jurnal dan bobot nilai sidang.
- Sistem menolak penyimpanan jika bobot jurnal + bobot sidang tidak tepat 100%.
- Bobot yang sudah dipakai pada nilai final tidak dapat diedit; perubahan dibuat sebagai konfigurasi periode/versi baru.
- Sistem menyimpan tanggal berlaku, pembuat, pengubah, dan status konfigurasi.

### FR-02 Jadwal bimbingan

- Guru dapat membuat, mengubah, menutup, atau membatalkan slot bimbingan miliknya.
- Data slot: guru, tanggal, jam mulai, jam selesai, kuota, status, catatan opsional.
- Jam selesai harus lebih besar dari jam mulai.
- Kuota harus bilangan bulat positif.
- Siswa hanya melihat slot guru pembimbingnya.
- Sistem menolak pilihan jika slot penuh, ditutup, dibatalkan, sudah lewat, atau siswa telah memiliki reservasi pada waktu yang bentrok.
- Sistem mencegah benturan jadwal guru pada rentang waktu, bukan hanya jam mulai.
- Perubahan slot yang sudah memiliki peserta harus mengikuti aturan pembatalan dan audit.

### FR-03 Reservasi bimbingan siswa

- Satu reservasi menghubungkan satu siswa dengan satu slot.
- Sistem mencegah double booking siswa pada interval yang beririsan.
- Pembatalan siswa, jika diizinkan kebijakan sekolah, mengembalikan kuota dan mencatat waktu/alasan.
- Status minimal: `terbuka`, `penuh`, `terpilih`, `selesai`, `dibatalkan`, `ditutup`.

### FR-04 Lembar bimbingan digital

Setiap pertemuan yang selesai menghasilkan tepat satu catatan dengan:

- identitas siswa;
- guru pembimbing;
- tanggal dan waktu;
- nomor pertemuan;
- materi bimbingan;
- hasil konsultasi;
- catatan pembimbing;
- tindak lanjut;
- status bimbingan.

Nomor pertemuan harus konsisten untuk siswa dalam satu periode dan tidak boleh ganda. Guru dapat menyimpan draft sebelum menyelesaikan catatan. Siswa dapat melihat catatan yang telah dipublikasikan/ditetapkan dapat dilihat siswa.

### FR-05 Penilaian jurnal

- Sistem menyediakan tiga komponen wajib: September 2026, Oktober 2026, November 2026.
- Nilai setiap komponen berupa angka 0–100, dapat berupa desimal sesuai kebijakan.
- Guru dapat menyimpan sebagian nilai sebagai draft.
- Rata-rata jurnal dihitung otomatis dari tiga nilai setelah ketiganya tersedia.
- Nilai jurnal tidak dapat difinalisasi jika salah satu komponen kosong atau di luar rentang.
- Setelah finalisasi, nilai dan rata-rata terkunci.
- Pembukaan kunci/perubahan nilai final hanya oleh admin, wajib alasan dan audit trail.
- Siswa hanya memiliki akses baca setelah nilai dipublikasikan.

### FR-06 Penjadwalan sidang

- Guru membuat jadwal untuk satu siswa bimbingannya sendiri.
- Ruangan yang disediakan/diaktifkan untuk periode ini:
  1. RPS TKJ;
  2. Bengkel TKR;
  3. Lab DKV;
  4. Lab MP;
  5. GOR SMKN 8 Garut.
- Durasi selalu tepat 20 menit; jam selesai dihitung sistem dari jam mulai + 20 menit.
- Guru dan siswa otomatis diambil dari akun/assignment, bukan input bebas.
- Jadwal otomatis terkunci setelah berhasil disimpan.
- Sistem menolak benturan rentang waktu pada guru, siswa, dan ruangan.
- Jadwal dibatalkan dengan status `dibatalkan`, bukan hard delete.
- Perubahan/pembatalan menyimpan pelaku, waktu, alasan, nilai sebelum, dan nilai sesudah.
- Slot ruangan/guru/siswa dari jadwal batal dapat digunakan kembali setelah transaksi perubahan berhasil.

### FR-07 Penilaian sidang

- Sistem memakai `kriteria_sidangs` dan rubrik existing.
- Guru pembimbing menjadi penguji siswa bimbingannya.
- Nilai setiap aspek berada pada rentang 0–100.
- Sistem menolak input nilai untuk siswa di luar assignment guru.
- Sistem menyimpan catatan penguji, waktu input, status draft/final, dan snapshot nama/bobot aspek ketika dinilai/final.
- Nilai sidang final tidak dapat diubah guru tanpa otorisasi admin.
- Sistem menghitung `Nilai Sidang` dari aspek existing sesuai aturan bobot aspek yang berlaku.

### FR-08 Nilai akhir

Jika rata-rata jurnal dan nilai sidang sudah tersedia serta final:

```text
Nilai Akhir = (Rata-rata Jurnal × Bobot Jurnal)
            + (Nilai Sidang × Bobot Sidang)
```

Bobot dalam perhitungan dikonversi dari persentase ke faktor desimal. Sistem menyimpan snapshot kedua nilai, kedua bobot, hasil, pembulatan, periode, dan waktu perhitungan.

### FR-09 Berita acara

Admin dapat menerbitkan berita acara bila data minimum lengkap:

- identitas siswa;
- guru pembimbing/penguji;
- tanggal, jam, dan ruangan sidang;
- aspek dan nilai sidang;
- nilai jurnal bulanan dan rata-ratanya;
- bobot dan nilai akhir;
- catatan;
- keputusan sidang;
- nomor/tanggal berita acara dan status penerbitan.

Sistem menghasilkan tampilan digital dan PDF. Dokumen yang sudah diterbitkan harus mereferensikan snapshot hasil final, bukan menghitung ulang dari konfigurasi yang telah berubah.

## 8. Non-functional requirements

- **NFR-01 Security:** semua endpoint memeriksa autentikasi, role, ownership siswa, dan status lock di server.
- **NFR-02 Integrity:** operasi reservasi, penjadwalan, finalisasi, dan penerbitan memakai transaksi serta proteksi race condition.
- **NFR-03 Auditability:** perubahan nilai/jadwal/bobot menyimpan pelaku, waktu, alasan, sebelum, dan sesudah.
- **NFR-04 Usability:** validasi ditampilkan dalam bahasa Indonesia dan menyebut konflik yang harus diperbaiki.
- **NFR-05 Performance:** daftar admin menggunakan pagination/DataTables; query tidak memuat seluruh histori tanpa filter periode.
- **NFR-06 Availability:** kegagalan PDF tidak boleh menghapus data final; pengguna dapat mengulang proses.
- **NFR-07 Compatibility:** integrasi mengikuti Laravel 10, Blade, AdminLTE/Bootstrap, Eloquent, dan struktur existing.
- **NFR-08 Data retention:** data final dan berita acara tidak hilang karena penghapusan master biasa.
- **NFR-09 Accessibility:** form memiliki label, status lock jelas, dan dapat dipakai pada desktop/mobile browser sekolah.

## 9. Data dan status minimum

Entitas logical yang dibutuhkan: `PeriodePkl`, `JadwalBimbingan`, `ReservasiBimbingan`, `CatatanBimbingan`, `NilaiJurnal`, `KonfigurasiBobot`, `JadwalSidang`, `NilaiSidang`, `AuditPerubahan`, dan `BeritaAcaraSidang`. Entitas existing harus digunakan kembali bila semantik dan constraint-nya sesuai.

Status penting:

- Periode: `draft`, `aktif`, `selesai`, `arsip`.
- Nilai: `draft`, `final`/`terkunci`, `dibuka_admin`.
- Jadwal sidang: `terbuka`, `terkunci`, `dibatalkan`, `selesai`.
- Berita acara: `draft`, `terbit`, `dibatalkan`.

## 10. Risiko dan asumsi yang harus disetujui

- Requirement menyatakan guru menjadwalkan sidang sendiri, berbeda dari opsi existing panitia/generator; akses guru harus diprioritaskan hanya pada siswa bimbingannya.
- Existing `jadwal_sidangs` dapat dipakai, tetapi audit pembatalan dan reservation bimbingan mungkin memerlukan struktur additive.
- “Nilai sidang” pada rumus nilai akhir berarti hasil kalkulasi seluruh aspek sidang existing, bukan satu nilai manual tambahan.
- Berita acara hanya boleh terbit setelah nilai jurnal dan sidang final.
- Lima ruangan perlu tersedia sebagai data periode; dokumen ini tidak mengasumsikan data tersebut sudah ada di database aktif.

## 11. Definition of Done tingkat sistem

Sistem dianggap siap diterima bila seluruh acceptance criteria pada `docs/acceptance-criteria.md` lulus, security/ownership test lulus, perhitungan contoh disetujui sekolah, PDF berita acara sesuai format resmi, dan admin/guru/siswa berhasil menyelesaikan user flow tanpa intervensi database manual.
