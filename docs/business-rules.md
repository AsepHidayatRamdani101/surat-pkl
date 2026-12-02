# Business Rules Bimbingan dan Sidang PKL 2026

## 1. Konvensi

- Semua tanggal dan waktu mengikuti timezone aplikasi/sekolah.
- Interval waktu diperlakukan sebagai `[mulai, selesai)`: waktu mulai termasuk, waktu selesai tidak termasuk.
- Nilai akademik menggunakan skala 0–100.
- “Final” berarti tidak dapat diubah oleh guru tanpa otorisasi admin.
- Semua aturan ownership wajib diperiksa di server.

## 2. Role dan ownership

| Kode | Aturan |
|---|---|
| BR-AUTH-01 | Hanya tiga role utama SRS yang memiliki akses bisnis: Admin/Panitia, Guru Pembimbing/Penguji, Siswa. |
| BR-AUTH-02 | Guru hanya dapat mengelola siswa yang terhubung melalui assignment bimbingan existing pada periode aktif. |
| BR-AUTH-03 | Siswa hanya dapat membaca dan memilih data miliknya sendiri. |
| BR-AUTH-04 | Siswa tidak dapat memilih jadwal guru lain dengan manipulasi request/ID. |
| BR-AUTH-05 | Guru yang menjadi penguji otomatis adalah guru pembimbing siswa tersebut. Identitas tidak diambil dari input bebas. |
| BR-AUTH-06 | Admin dapat melihat lintas guru/siswa dalam periode, tetapi mutasi sensitif tetap diaudit. |

## 3. Periode dan bobot

| Kode | Aturan |
|---|---|
| BR-WGT-01 | Satu periode PKL mempunyai satu konfigurasi bobot aktif pada satu waktu. |
| BR-WGT-02 | Bobot jurnal + bobot sidang harus tepat 100%. Nilai di luar 0–100 ditolak. |
| BR-WGT-03 | Bobot yang sudah dipakai pada hasil final tidak boleh diedit. |
| BR-WGT-04 | Perubahan kebijakan dibuat sebagai versi/periode baru dan tidak menghitung ulang hasil lama. |
| BR-WGT-05 | Hasil final menyimpan snapshot bobot dan sumber periode. |

## 4. Bimbingan

| Kode | Aturan |
|---|---|
| BR-BIM-01 | Guru dapat membuka slot hanya pada periode aktif dan untuk dirinya sendiri. |
| BR-BIM-02 | Jam selesai wajib lebih besar dari jam mulai. |
| BR-BIM-03 | Kuota wajib integer positif. |
| BR-BIM-04 | Slot penuh tidak dapat dipilih siswa. |
| BR-BIM-05 | Satu siswa tidak dapat memiliki dua reservasi pada interval yang beririsan. |
| BR-BIM-06 | Guru tidak dapat memiliki dua slot yang overlap, kecuali kebijakan eksplisit mengizinkan. |
| BR-BIM-07 | Satu pertemuan menghasilkan satu catatan bimbingan. |
| BR-BIM-08 | Nomor pertemuan unik per siswa-periode dan bertambah secara berurutan. |
| BR-BIM-09 | Catatan minimal memuat identitas, guru, tanggal/waktu, nomor, materi, hasil, catatan, tindak lanjut, status. |
| BR-BIM-10 | Catatan draft hanya terlihat oleh guru/admin; catatan published dapat dilihat siswa. |
| BR-BIM-11 | Pembatalan reservasi mengembalikan kuota hanya setelah transaksi berhasil. |

## 5. Penilaian jurnal

| Kode | Aturan |
|---|---|
| BR-JRN-01 | Komponen wajib adalah September 2026, Oktober 2026, November 2026. |
| BR-JRN-02 | Setiap nilai harus 0–100. |
| BR-JRN-03 | Draft boleh parsial. |
| BR-JRN-04 | Rata-rata hanya berstatus valid jika ketiga nilai tersedia: `(Sep + Okt + Nov) / 3`. |
| BR-JRN-05 | Finalisasi ditolak jika ada komponen kosong atau invalid. |
| BR-JRN-06 | Nilai final terkunci dari perubahan guru. |
| BR-JRN-07 | Admin dapat membuka kunci dengan alasan; sistem mencatat before/after, admin, waktu, dan status. |
| BR-JRN-08 | Siswa hanya dapat melihat nilai yang sudah dipublikasikan sesuai kebijakan sekolah. |

## 6. Sidang dan benturan

| Kode | Aturan |
|---|---|
| BR-SDG-01 | Ruangan periode PKL 2026: RPS TKJ, Bengkel TKR, Lab DKV, Lab MP, GOR SMKN 8 Garut. |
| BR-SDG-02 | Satu jadwal sidang hanya memuat satu siswa. |
| BR-SDG-03 | Durasi sidang tepat 20 menit. Jam selesai tidak boleh diinput manual. |
| BR-SDG-04 | Guru hanya memilih siswa bimbingannya sendiri. |
| BR-SDG-05 | Guru, siswa, dan ruangan tidak boleh overlap dengan jadwal aktif lain. |
| BR-SDG-06 | Pemeriksaan overlap: `existing_start < requested_end AND existing_end > requested_start`. |
| BR-SDG-07 | Jadwal berhasil disimpan dalam keadaan terkunci. |
| BR-SDG-08 | Jadwal terkunci tidak dapat diubah guru. Admin dapat membuka kunci sesuai otorisasi/audit. |
| BR-SDG-09 | Pembatalan mengubah status menjadi `dibatalkan`, tidak menghapus histori. |
| BR-SDG-10 | Jadwal dibatalkan tidak ikut memblokir slot baru. |
| BR-SDG-11 | Perubahan dan pembatalan wajib mencatat alasan, pelaku, waktu, dan before/after. |
| BR-SDG-12 | Semua operasi jadwal memakai transaksi dan proteksi race condition. |

## 7. Penilaian sidang

| Kode | Aturan |
|---|---|
| BR-NIL-01 | Aspek/kriteria sidang mengambil data dari modul existing `kriteria_sidangs` dan rubriknya. |
| BR-NIL-02 | Nilai aspek 0–100. |
| BR-NIL-03 | Guru penguji hanya dapat menilai siswa bimbingannya. |
| BR-NIL-04 | Nilai sidang final mensyaratkan seluruh aspek yang diwajibkan terisi. |
| BR-NIL-05 | Nama dan bobot aspek disnapshot saat penilaian/finalisasi. |
| BR-NIL-06 | Nilai final tidak dapat diubah guru tanpa pembukaan kunci admin. |
| BR-NIL-07 | Rincian berita acara mengambil snapshot final, bukan kriteria/bobot yang berubah kemudian. |

## 8. Nilai akhir dan berita acara

| Kode | Aturan |
|---|---|
| BR-FNL-01 | `Nilai Akhir = (Rata-rata Jurnal × Bobot Jurnal) + (Nilai Sidang × Bobot Sidang)`. |
| BR-FNL-02 | Bobot persentase dikonversi ke faktor 0–1 dalam kalkulasi. |
| BR-FNL-03 | Nilai akhir hanya dapat dihitung final jika jurnal, sidang, dan bobot lengkap/valid. |
| BR-FNL-04 | Sistem menyimpan nilai jurnal, nilai sidang, bobot, hasil, pembulatan, periode, dan timestamp. |
| BR-FNL-05 | Berita acara hanya dapat diterbitkan admin setelah data final lengkap. |
| BR-FNL-06 | Berita acara digital dan PDF memuat identitas, jadwal, penilaian, nilai jurnal, nilai akhir, catatan, dan keputusan. |
| BR-FNL-07 | Pembatalan jadwal setelah berita acara terbit menandai berita acara perlu ditinjau/dibatalkan sesuai otorisasi admin. |

## 9. Audit dan integritas

| Kode | Aturan |
|---|---|
| BR-AUD-01 | Tidak ada perubahan final tanpa actor, timestamp, alasan, before, dan after. |
| BR-AUD-02 | Operasi yang menyentuh kuota, lock, nilai, bobot, atau berita acara harus atomik. |
| BR-AUD-03 | Foreign key/cascade tidak boleh menghapus data final tanpa prosedur archive/otorisasi. |
| BR-AUD-04 | Sistem menampilkan pesan konflik yang menyebut resource dan interval bermasalah. |
| BR-AUD-05 | Periode lama tidak terpengaruh oleh perubahan bobot atau aspek periode baru. |
