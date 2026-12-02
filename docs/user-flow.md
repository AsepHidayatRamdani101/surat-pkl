# User Flow Bimbingan dan Sidang PKL 2026

## 1. Flow umum

```text
Admin aktifkan Periode PKL 2026
  -> Admin tetapkan bobot jurnal + sidang = 100%
  -> Sistem validasi assignment siswa-guru
  -> Guru membuka slot bimbingan
  -> Siswa memilih slot gurunya
  -> Guru melakukan pertemuan dan mengisi catatan
  -> Guru mengisi/finalisasi nilai jurnal 3 bulan
  -> Guru membuat jadwal sidang untuk siswa bimbingannya
  -> Sistem validasi benturan dan mengunci jadwal 20 menit
  -> Guru mengisi nilai aspek sidang dan finalisasi
  -> Sistem menghitung nilai akhir
  -> Admin menerbitkan berita acara digital/PDF
  -> Siswa melihat riwayat, nilai, dan berita acara
```

## 2. Admin/Panitia

### 2.1 Aktivasi periode dan bobot

1. Admin membuka menu periode PKL.
2. Admin membuat/memilih `PKL 2026`.
3. Admin memasukkan bobot rata-rata jurnal dan bobot nilai sidang.
4. Sistem menampilkan total bobot secara real time.
5. Sistem hanya menyimpan jika total tepat 100%.
6. Admin mengaktifkan periode.
7. Setelah dipakai nilai final, konfigurasi menjadi read-only; perubahan dibuat sebagai versi/periode baru.

### 2.2 Monitoring

1. Admin memilih periode.
2. Admin memfilter guru, kelas, siswa, status jadwal, status nilai, atau tanggal.
3. Sistem menampilkan slot bimbingan, peserta, catatan, jadwal sidang, nilai, status lock, dan berita acara.
4. Admin dapat membuka detail.
5. Aksi sensitif seperti membuka kunci meminta alasan dan tercatat.

### 2.3 Otorisasi perubahan

1. Admin membuka record terkunci.
2. Sistem meminta alasan perubahan.
3. Admin mengubah atau membuka kunci.
4. Sistem menyimpan audit before/after.
5. Sistem menandai nilai/berita acara yang terdampak untuk ditinjau ulang.

## 3. Guru Pembimbing

### 3.1 Membuka jadwal bimbingan

1. Guru membuka menu Bimbingan.
2. Guru memilih tanggal, jam mulai, jam selesai, dan kuota.
3. Sistem memeriksa format, interval, benturan guru, dan periode aktif.
4. Sistem membuat slot berstatus `terbuka`.
5. Saat jumlah peserta mencapai kuota, status menjadi `penuh`.

### 3.2 Mengisi catatan bimbingan

1. Guru membuka slot/pertemuan yang memiliki siswa.
2. Guru memilih satu siswa.
3. Sistem menampilkan identitas siswa dan guru dari assignment/login.
4. Guru mengisi nomor pertemuan, materi, hasil konsultasi, catatan, tindak lanjut, dan status.
5. Guru menyimpan draft atau menyelesaikan catatan.
6. Sistem memastikan satu pertemuan menghasilkan satu catatan.
7. Catatan yang dipublikasikan terlihat oleh siswa.

### 3.3 Input dan finalisasi nilai jurnal

1. Guru memilih siswa bimbingan.
2. Sistem menampilkan tiga baris: September, Oktober, November 2026.
3. Guru memasukkan nilai 0–100.
4. Guru dapat menyimpan draft walau belum lengkap.
5. Sistem menghitung rata-rata hanya jika tiga nilai tersedia.
6. Guru memilih Finalisasi.
7. Sistem menolak jika ada nilai kosong/tidak valid.
8. Jika berhasil, seluruh nilai dan rata-rata terkunci.

### 3.4 Membuat jadwal sidang

1. Guru membuka menu Sidang.
2. Sistem menampilkan hanya siswa bimbingan guru tersebut.
3. Guru memilih satu siswa, tanggal, jam mulai, dan satu dari lima ruangan.
4. Sistem menghitung jam selesai = jam mulai + 20 menit.
5. Sistem memeriksa benturan rentang waktu guru, siswa, dan ruangan.
6. Jika valid, sistem menyimpan jadwal dan mengunci otomatis.
7. Jika konflik, sistem menampilkan pihak dan interval yang konflik.

### 3.5 Penilaian sidang

1. Guru membuka jadwal sidang siswa.
2. Sistem memuat aspek/rubrik existing.
3. Guru memasukkan nilai dan catatan per aspek.
4. Sistem memvalidasi 0–100 dan ownership.
5. Guru menyimpan draft atau finalisasi.
6. Setelah finalisasi, nilai sidang dipakai untuk nilai akhir.

## 4. Siswa

### 4.1 Memilih bimbingan

1. Siswa membuka menu jadwal bimbingan.
2. Sistem mengambil guru pembimbing siswa dari assignment existing.
3. Sistem hanya menampilkan slot guru tersebut yang terbuka dan belum penuh.
4. Siswa memilih slot.
5. Sistem memeriksa kuota dan benturan secara transaksional.
6. Sistem menampilkan bukti reservasi.

### 4.2 Melihat riwayat

1. Siswa membuka Riwayat Bimbingan.
2. Sistem menampilkan daftar pertemuan milik siswa tersebut.
3. Siswa membuka detail catatan yang sudah tersedia untuk siswa.

### 4.3 Melihat nilai dan berita acara

1. Siswa membuka Nilai PKL.
2. Sistem menampilkan nilai jurnal per bulan, rata-rata jurnal, nilai sidang, bobot, dan nilai akhir jika sudah final/publikasi.
3. Siswa membuka Berita Acara.
4. Sistem menampilkan dokumen digital dan tombol download PDF jika status `terbit`.

## 5. Flow konflik dan pembatalan jadwal

```text
Pengguna meminta simpan jadwal
  -> validasi siswa/ruangan/guru
  -> hitung [mulai, selesai)
  -> cari record lain yang overlap
  -> konflik? tampilkan error dan jangan simpan
  -> tidak konflik? simpan + lock + audit create
```

Pembatalan:

```text
Buka jadwal terkunci
  -> admin atau guru berwenang memilih Batalkan
  -> masukkan alasan
  -> status menjadi dibatalkan
  -> audit before/after tersimpan
  -> interval tersedia kembali
  -> berita acara terkait ditandai perlu tinjau ulang bila sudah ada
```

## 6. Flow perhitungan nilai

```text
Nilai jurnal September + Oktober + November lengkap dan final
  -> rata-rata jurnal = (Sep + Okt + Nov) / 3
Nilai seluruh aspek sidang lengkap dan final
  -> nilai sidang dari kalkulator aspek existing
Bobot periode valid total 100%
  -> nilai akhir = (rata-rata jurnal x bobot jurnal)
                  + (nilai sidang x bobot sidang)
  -> simpan snapshot
  -> siap diterbitkan sebagai berita acara
```
