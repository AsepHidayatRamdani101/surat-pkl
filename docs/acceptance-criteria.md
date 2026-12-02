# Acceptance Criteria Bimbingan dan Sidang PKL 2026

Format: **Given / When / Then**. Semua skenario harus diuji pada UI dan endpoint server. Manipulasi request langsung harus menghasilkan penolakan yang sama.

## 1. Periode dan bobot

| ID | Skenario penerimaan |
|---|---|
| AC-WGT-01 | Given admin memasukkan bobot jurnal 40 dan sidang 60, when menyimpan, then konfigurasi PKL 2026 tersimpan aktif. |
| AC-WGT-02 | Given total bobot 99 atau 101, when menyimpan, then sistem menolak dan tidak mengubah konfigurasi aktif. |
| AC-WGT-03 | Given konfigurasi sudah dipakai nilai final, when admin mencoba mengedit, then sistem menolak atau membuat versi baru tanpa mengubah hasil lama. |
| AC-WGT-04 | Given periode lama dan periode baru memiliki bobot berbeda, when melihat hasil periode lama, then hasil lama tetap memakai snapshot bobot periode lama. |

## 2. Jadwal dan reservasi bimbingan

| ID | Skenario penerimaan |
|---|---|
| AC-BIM-01 | Given guru login, when membuat slot dengan tanggal, jam valid, dan kuota positif, then slot berstatus terbuka dan identitas guru berasal dari akun login. |
| AC-BIM-02 | Given jam selesai sama/lebih awal dari jam mulai, when menyimpan, then sistem menolak. |
| AC-BIM-03 | Given siswa memiliki Guru A dan terdapat slot Guru A, when siswa membuka pilihan, then slot Guru B tidak tampil dan tidak dapat dipilih melalui request manual. |
| AC-BIM-04 | Given kuota slot 1 sudah terisi, when siswa kedua memilih, then sistem menolak dan kuota tetap 0. |
| AC-BIM-05 | Given dua siswa/permintaan bersamaan untuk slot terakhir, when diproses, then hanya satu berhasil dan tidak terjadi overbooking. |
| AC-BIM-06 | Given siswa memiliki reservasi 09:00–10:00, when memilih slot 09:30–10:30, then sistem menolak karena rentang overlap. |
| AC-BIM-07 | Given dua slot guru overlap pada 09:00–10:00 dan 09:30–10:30, when guru menyimpan slot kedua, then sistem menolak. |
| AC-BIM-08 | Given siswa membatalkan reservasi yang diizinkan, when pembatalan sukses, then kuota bertambah dan audit pembatalan tercatat. |

## 3. Catatan bimbingan

| ID | Skenario penerimaan |
|---|---|
| AC-NOT-01 | Given slot memiliki siswa, when guru mengisi seluruh field lembar, then satu catatan pertemuan tersimpan dengan identitas siswa/guru dan nomor pertemuan. |
| AC-NOT-02 | Given guru menyimpan draft, when siswa membuka riwayat, then catatan draft tidak tampil sebelum dipublikasikan. |
| AC-NOT-03 | Given catatan telah dipublikasikan, when siswa membuka riwayat, then materi, hasil, catatan, tindak lanjut, status, dan waktu tampil. |
| AC-NOT-04 | Given catatan pertemuan sudah ada, when guru mengirim duplikat untuk pertemuan yang sama, then sistem mencegah dua catatan aktif. |
| AC-NOT-05 | Given admin membuka monitoring, when memilih periode, then seluruh catatan lintas guru dapat difilter dan dilihat. |

## 4. Nilai jurnal

| ID | Skenario penerimaan |
|---|---|
| AC-JRN-01 | Given guru memilih siswa bimbingannya, when halaman nilai dibuka, then muncul tepat tiga komponen September, Oktober, November 2026. |
| AC-JRN-02 | Given guru memasukkan nilai -1 atau 101, when menyimpan, then sistem menolak. |
| AC-JRN-03 | Given baru dua bulan terisi, when menyimpan draft, then draft tersimpan dan rata-rata final belum tersedia. |
| AC-JRN-04 | Given nilai 80, 90, 70 lengkap, when sistem menghitung, then rata-rata jurnal = 80.00. |
| AC-JRN-05 | Given satu bulan kosong, when guru menekan finalisasi, then sistem menolak dan menyebut bulan yang belum lengkap. |
| AC-JRN-06 | Given nilai sudah final, when guru mencoba mengubah, then sistem menolak. |
| AC-JRN-07 | Given nilai final, when admin membuka kunci dengan alasan, then perubahan tercatat before/after dan status kembali draft. |
| AC-JRN-08 | Given nilai belum dipublikasikan, when siswa membuka nilai, then nilai tidak tampil atau tampil sebagai belum tersedia sesuai kebijakan publikasi. |

## 5. Jadwal sidang

| ID | Skenario penerimaan |
|---|---|
| AC-SDG-01 | Given guru login, when memilih siswa, then daftar hanya berisi siswa bimbingan guru tersebut. |
| AC-SDG-02 | Given guru memilih satu siswa, ruangan valid, tanggal, dan jam mulai 09:00, when menyimpan, then jadwal hanya untuk satu siswa dengan jam selesai 09:20. |
| AC-SDG-03 | Given request mencoba mengirim guru lain atau siswa di luar assignment, when diproses, then sistem menolak 403/422 dan tidak menyimpan. |
| AC-SDG-04 | Given terdapat jadwal guru 09:00–09:20, when membuat 09:19–09:39, then sistem menolak overlap. |
| AC-SDG-05 | Given jadwal siswa 10:00–10:20, when membuat jadwal siswa tersebut 10:20–10:40, then sistem menerima karena interval tidak overlap. |
| AC-SDG-06 | Given ruangan dipakai 13:00–13:20, when membuat jadwal ruangan sama 12:50–13:10, then sistem menolak. |
| AC-SDG-07 | Given jadwal berhasil disimpan, when guru membuka detail, then status terkunci dan guru tidak dapat mengubahnya. |
| AC-SDG-08 | Given jadwal terkunci, when admin membuka kunci dengan alasan, then audit tercatat dan perubahan dapat dilakukan sesuai otorisasi. |
| AC-SDG-09 | Given jadwal dibatalkan, when guru/admin mengonfirmasi alasan, then status menjadi dibatalkan, histori tetap ada, dan slot resource dapat dipakai kembali. |
| AC-SDG-10 | Given lima ruangan dikonfigurasi, when guru memilih ruangan, then pilihan hanya RPS TKJ, Bengkel TKR, Lab DKV, Lab MP, dan GOR SMKN 8 Garut. |

## 6. Penilaian sidang

| ID | Skenario penerimaan |
|---|---|
| AC-NIL-01 | Given modul kriteria existing berisi aspek, when guru membuka penilaian, then aspek tersebut digunakan tanpa membuat daftar penilaian kedua. |
| AC-NIL-02 | Given nilai aspek di luar 0–100, when guru menyimpan, then sistem menolak. |
| AC-NIL-03 | Given guru menilai siswa yang bukan bimbingannya melalui request manual, when diproses, then sistem menolak. |
| AC-NIL-04 | Given seluruh aspek wajib lengkap, when guru finalisasi, then nilai sidang terkunci dan snapshot nama/bobot tersimpan. |
| AC-NIL-05 | Given aspek/bobot master berubah setelah finalisasi, when membuka hasil lama, then rincian tetap memakai snapshot lama. |
| AC-NIL-06 | Given nilai sidang final, when guru mengubah, then sistem menolak dan admin menjadi satu-satunya pihak yang dapat membuka kunci. |

## 7. Nilai akhir

| ID | Skenario penerimaan |
|---|---|
| AC-FNL-01 | Given rata-rata jurnal 80, nilai sidang 90, bobot jurnal 40%, sidang 60%, when menghitung, then nilai akhir = 86.00. |
| AC-FNL-02 | Given bobot tidak total 100%, when menghitung/finalisasi, then sistem menolak. |
| AC-FNL-03 | Given jurnal atau sidang belum final, when menerbitkan hasil, then sistem menolak dan menyebut komponen belum lengkap. |
| AC-FNL-04 | Given hasil final tersimpan, when konfigurasi bobot berubah untuk periode baru, then nilai lama tidak berubah. |

## 8. Berita acara

| ID | Skenario penerimaan |
|---|---|
| AC-BA-01 | Given data identitas, jadwal, nilai jurnal, nilai sidang, nilai akhir, catatan, dan keputusan lengkap/final, when admin menerbitkan, then berita acara berstatus terbit. |
| AC-BA-02 | Given salah satu komponen belum final, when admin menerbitkan, then sistem menolak. |
| AC-BA-03 | Given berita acara terbit, when siswa membuka, then dokumen digital menampilkan data yang sama dengan snapshot final. |
| AC-BA-04 | Given berita acara terbit, when admin memilih PDF, then PDF berhasil dibuat dan dapat diunduh tanpa mengubah data. |
| AC-BA-05 | Given jadwal terkait dibatalkan setelah berita acara terbit, when sistem memproses, then berita acara ditandai perlu tinjau/dibatalkan sesuai kebijakan dan audit tercatat. |

## 9. Security, audit, dan regression

| ID | Skenario penerimaan |
|---|---|
| AC-SEC-01 | Given pengguna tidak login, when membuka endpoint modul, then sistem mengarahkan ke login/menolak akses. |
| AC-SEC-02 | Given siswa mencoba POST nilai/jadwal/catatan, when diproses, then sistem menolak. |
| AC-SEC-03 | Given guru mencoba mengakses data siswa lain melalui ID, when diproses, then sistem menolak dan tidak membocorkan data. |
| AC-SEC-04 | Given dua request penjadwalan bersamaan pada resource sama, when diproses, then database tidak menghasilkan konflik aktif ganda. |
| AC-SEC-05 | Given perubahan final apa pun, when selesai, then actor, timestamp, alasan, before, after, dan entity tercatat. |
| AC-REG-01 | Given modul Sidang existing, when fitur baru diaktifkan, then route, view, kalkulasi, laporan, dan sertifikat existing tetap dapat digunakan. |
| AC-REG-02 | Given database existing memiliki nilai sidang lama, when migration dijalankan, then tidak ada nilai lama yang hilang dan snapshot dapat dibaca. |

## 10. Kriteria keberhasilan pengguna

UAT dinyatakan berhasil jika:

1. Admin dapat mengaktifkan PKL 2026 dengan bobot valid.
2. Guru dapat membuka slot, menerima siswa, mengisi catatan, menilai jurnal, menjadwalkan sidang, dan menilai aspek.
3. Siswa hanya melihat dan memakai data yang menjadi haknya.
4. Tidak ada overbooking atau benturan rentang waktu pada skenario uji.
5. Nilai akhir contoh sekolah menghasilkan angka yang disepakati.
6. Nilai terkunci dan pembukaan kunci memiliki audit trail.
7. Berita acara digital/PDF memuat data lengkap dan konsisten.
8. Data periode lama tidak berubah akibat konfigurasi periode baru.
