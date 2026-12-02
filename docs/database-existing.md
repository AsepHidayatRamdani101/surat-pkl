# Database Existing

**Tanggal audit:** 1 Desember 2026  
**Sumber:** seluruh `database/migrations/*.php` dan introspeksi schema database aktif. Semua migration pada `php artisan migrate:status` berstatus **Ran**.

## Catatan umum

- Database proyek adalah MySQL; `.env.example` memakai `127.0.0.1:3306`.
- Mayoritas tabel memakai `$table->id()` dan timestamp standar.
- Nama tabel tidak seluruhnya mengikuti plural Laravel: `jurusan`, `kelas`, `siswa`, `perusahaan`, `tempat_pkl`, `settingtanggal`.
- Schema aktif memiliki tabel internal `migrations` serta tabel framework/package di samping tabel domain.

## Identitas dan master akademik

| Tabel | Kolom utama dan relasi |
|---|---|
| `users` | `id`, `name`, `username`, `email`, `password`, `role`, `jurusan_id`; user login. |
| `jurusan` | `id`, `nama_jurusan`, `kode_jurusan`; parent kelas dan aspek sertifikat. |
| `kelas` | `id`, `nama_kelas`, `jurusan_id`, `tingkat`, `jumlah_rombel`, `wali_kelas_id`; FK jurusan dan pembimbing wali. |
| `siswa` | `id`, `nama_siswa`, `nis`, `kelas_id`, kontak, foto, status; FK kelas, NIS unique. |
| `pembimbings` | nama/jabatan/NIP, `waka_role`, `jumlah_jam`, `jumlah_siswa`, `jenis_guru`, `jurusan_id`, `kelas_ids`; NIP unique. |
| `sekolah` | identitas kepala sekolah, periode PKL, path cap/ttd; dipakai dokumen. |

## Penempatan PKL

| Tabel | Kolom utama dan relasi |
|---|---|
| `perusahaan` | nama, alamat, kontak, owner, bidang, wilayah, koordinat/maps; parent tempat PKL dan pembimbing perusahaan. |
| `tempat_pkl` | `siswa_id`, `perusahaan_id`, `pembimbing_id`, tanggal, status, file surat, data pembimbing instansi, `created_by`; FK siswa/perusahaan/pembimbing/user. |
| `pembimbing_perusahaans` | nama, `perusahaan_id`, NIP, jabatan, kontak; FK perusahaan. |
| `surat_izin_ortu` | `siswa_id`, nama/alamat orang tua; FK siswa. |

## Bimbingan dan assignment

| Tabel | Kolom utama dan relasi |
|---|---|
| `bimbingans` | `pembimbing_id`, `siswa_id`, tanggal, topik/materi, tugas, nilai/evaluasi, catatan; FK pembimbing/siswa. |
| `kelompok_bimbingan` | nama, `pembimbing_id`, metode, `created_by`; FK pembimbing legacy dan user creator. |
| `kelompok_bimbingan_siswa` | `kelompok_bimbingan_id`, `siswa_id`; pivot, unique `siswa_id`. |
| `kelompok_bimbingan_pembimbing` | `kelompok_bimbingan_id`, `pembimbing_id`; pivot multi-pembimbing, unique pasangan. |
| `pembimbing_siswa` | `pembimbing_id`, `siswa_id`; pivot direct assignment, unique pasangan. |
| `monitorings` | `siswa_id`, `pembimbing_id`; FK siswa/pembimbing. |

## Pembekalan

| Tabel | Kolom utama dan relasi |
|---|---|
| `materis` | tanggal, topik, tipe, isi, file/video, catatan. |
| `tugas_pembekalans` | `materi_id`, tanggal, judul, essay/files/parsed prompts, deadline; FK materi nullable. |
| `jawaban_tugas_siswas` | `tugas_pembekalan_id`, `siswa_id`, jawaban/lampiran, submitted. |
| `nilai_tugas_pembekalans` | `jawaban_tugas_siswa_id`, `pembimbing_id`, nilai, catatan, `dinilai_at`. |
| `nilai_sikap_pembekalans` | `pembimbing_id`, `siswa_id`, `materi_id`, tanggal, nilai, catatan; unique siswa-tanggal. |
| `absensi_pembekalans` | pembimbing/siswa, tanggal, sesi, status, atribut. |
| `pembinaan_pembekalan` | siswa/pembimbing, waktu/tempat, kronologi, komitmen, tindakan, hasil. |
| `kelengkapan_siswa_items` | item checklist, deskripsi, urutan, aktif. |
| `cek_kelengkapan_siswas` | pembimbing/siswa, tanggal/sesi, JSON item checks, lengkap, catatan. |

## Pelaksanaan, absensi, dan jurnal

| Tabel | Kolom utama dan relasi |
|---|---|
| `absensi_controls` | aktif, periode mulai, interval, `updated_by`; konfigurasi periode. |
| `absensi_pkls` | siswa/pembimbing, periode, status, keterangan; unique siswa-periode mulai. |
| `resume_pkl_bulanans` | siswa, bulan, judul, isi, file(s), status; unique siswa-bulan. |
| `upload_absensi_jurnal_pkls` | siswa, tanggal, judul, keterangan, file, status. |
| `absensi_jurnal_rekaps` | siswa, periode, jumlah hadir/izin/sakit/alpa, `updated_by`. |
| `absensi_selfie_settings` | jam datang/pulang dan `updated_by`. |
| `absensi_selfie_pkls` | siswa/perusahaan, tanggal/jenis/waktu, foto, GPS, jarak, status waktu. |

## Sidang PKL

| Tabel | Kolom utama dan relasi |
|---|---|
| `ruangan_sidangs` | nama, lokasi, kapasitas, keterangan; parent jadwal. |
| `kriteria_sidangs` | nama, `bobot`, deskripsi, urutan; parent rubrik dan nilai. |
| `rubrik_kriteria_sidangs` | `kriteria_sidang_id`, label, nilai min/max, deskripsi. |
| `jadwal_sidangs` | siswa, pembimbing nullable, ruangan nullable, jenis, lock, jeda, tanggal/jam, catatan; jenis `bimbingan`/`sidang`. |
| `laporan_sidangs` | siswa, judul, file path, tipe PDF/PPT, keterangan; unique siswa. |
| `nilai_sidangs` | siswa, kriteria, snapshot nama/bobot kriteria, pembimbing nullable, `nilai` decimal(5,2), catatan; unique siswa-kriteria. |
| `sertifikat_sidangs` | siswa, nomor, `nilai_akhir`, predikat, generated_at/by; unique siswa, snapshot hasil generate. |

## Sertifikat dan komunikasi

| Tabel | Kolom utama dan relasi |
|---|---|
| `sertifikat_settings` | background, font, layout. |
| `sertifikat_fonts` | nama dan path font. |
| `sertifikat_aspeks` | `jurusan_id`, nama aspek, urutan. |
| `sertifikat_penilaians` | siswa, aspek, nilai, predikat; berbeda dari `nilai_sidangs`. |
| `message_templates` | nama, isi, tipe, `created_by`. |
| `message_logs` | template, nomor, isi, status, response, `dikirim_oleh`. |
| `fonnte_settings` | token dan `updated_by`. |
| `menu_kegiatan_settings` | kode dan aktif. |

## Tabel framework/package

`password_reset_tokens`, `failed_jobs`, `personal_access_tokens`, `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`, dan `migrations` adalah tabel framework/package. Spatie Permission menggunakan guard `web` dan model `App\\Models\\User`.

## Relasi inti

```text
jurusan -> kelas -> siswa
                       +-> tempat_pkl -> perusahaan -> pembimbing_perusahaans
                       +-> kelompok_bimbingan_siswa -> kelompok_bimbingan
                       +-> pembimbing_siswa -> pembimbings
                       +-> jadwal_sidangs -> ruangan_sidangs
                       +-> laporan_sidangs
                       +-> nilai_sidangs -> kriteria_sidangs -> rubrik_kriteria_sidangs
                       +-> sertifikat_sidangs
```

## Penyimpanan dan perhitungan nilai sidang

`NilaiSidang` menyimpan nilai 0–100 per siswa dan kriteria. `SidangController::hitungNilaiAkhir()` mengambil bobot kriteria:

```text
SUM(nilai x bobot) / SUM(bobot), jika ada bobot positif
rata-rata nilai, jika seluruh bobot nol
hasil dibulatkan 2 desimal
```

Predikat controller: `>=90 Sangat Baik (A)`, `>=80 Baik (B)`, `>=70 Cukup (C)`, selain itu `Perlu Bimbingan (D)`. Generate sertifikat mensyaratkan jumlah nilai minimal sama dengan jumlah kriteria, lalu menyimpan `nilai_akhir` dan `predikat` ke `sertifikat_sidangs`.

## Risiko schema untuk fitur baru

- Tidak ada entitas periode/tahun ajaran yang menjadi scope semua transaksi.
- Satu laporan, satu nilai per kriteria, dan satu sertifikat per siswa membatasi multi-siklus/multi-penguji.
- Bobot tidak diwajibkan total 100%; controller menormalisasi total aktual.
- Perubahan kriteria setelah penilaian dapat mengubah rincian historis yang ditampilkan.
- Assignment pembimbing tersebar pada tiga relasi.
- Migration SPPD membuat `settingtanggal`, namun `down()` menyebut `sppd_settings`; jangan mengedit migration lama, gunakan migration additive bila perlu.
