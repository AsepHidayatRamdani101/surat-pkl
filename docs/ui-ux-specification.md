# Spesifikasi UI/UX
# Sistem Bimbingan dan Sidang PKL 2026

**Institusi:** SMKN 8 Garut  
**Versi:** 1.0  
**Status:** Desain awal, menunggu persetujuan implementasi  
**Tanggal:** 1 Desember 2026

## 1. Tujuan dan batasan

Dokumen ini menjadi acuan desain antarmuka modul Bimbingan dan Sidang PKL 2026. Fokusnya adalah pengalaman yang cepat dipahami guru dan siswa, nyaman untuk admin desktop, dan konsisten dengan aplikasi existing.

Tahap ini hanya menghasilkan spesifikasi UI/UX. Tidak ada backend, migration, route, fungsi bisnis, atau halaman prototype yang diubah.

## 2. Audit dan keputusan kompatibilitas

### 2.1 Teknologi existing

- Template halaman utama memakai `adminlte::page`.
- Layout aplikasi memakai Blade dan section seperti pada `resources/views/layouts/app.blade.php`.
- Visual utama memakai AdminLTE 3, Bootstrap, dan Font Awesome.
- Asset frontend dikelola Vite melalui `resources/js/app.js` dan `resources/css/app.css`.
- Alpine.js tersedia; halaman existing juga memakai JavaScript/jQuery bawaan AdminLTE.
- Halaman data sudah menggunakan tabel, filter, modal, notifikasi, dan pola DataTables.
- Dashboard existing menggunakan `card`, `small-box`, `callout`, tombol outline, dan grid Bootstrap.
- Partial/component Blade tersedia pada `resources/views/components` dan `resources/views/partials`.

### 2.2 Keputusan desain

1. Tidak mengganti AdminLTE, Bootstrap, Blade, Vite, Alpine.js, atau pola JavaScript existing.
2. Halaman baru memakai `@extends('adminlte::page')` atau layout aplikasi yang sudah ada.
3. Warna, spacing, typography, card, modal, tabel, dan ikon mengikuti AdminLTE existing.
4. Komponen baru dibuat sebagai partial/komponen Blade reusable, bukan markup duplikatif.
5. Tidak menggunakan SPA, React, Vue, Tailwind-only, atau framework frontend baru.
6. DataTables dipakai untuk daftar admin yang besar; card/list diprioritaskan untuk mobile guru dan siswa.
7. Seluruh label, validasi, status, tombol, dan notifikasi menggunakan bahasa Indonesia.

## 3. Prinsip pengalaman pengguna

- **Jelas:** satu halaman memiliki satu tujuan utama dan satu tombol aksi utama.
- **Ringkas:** informasi penting terlihat tanpa membuka banyak halaman.
- **Aman:** status draft, final, terkunci, dan batal terlihat sebelum tindakan dilakukan.
- **Kontekstual:** periode, siswa, guru, tanggal, dan status selalu terlihat pada header/form.
- **Responsif:** aksi penting mudah ditekan pada ponsel.
- **Terbimbing:** helper text dan pesan error berada dekat field.
- **Dapat dipulihkan:** operasi sensitif menggunakan konfirmasi dan mempertahankan histori.

Urutan visual halaman: judul/konteks, peringatan, aksi utama, filter, data utama, aksi sekunder/histori.

## 4. Arsitektur navigasi

Sidebar AdminLTE dipertahankan. Menu fitur baru dikelompokkan sebagai **PKL 2026**.

### Admin/Panitia

- Dashboard Monitoring
- Bimbingan: Monitoring Bimbingan, Kalender Bimbingan
- Sidang: Monitoring Sidang, Kalender Ruangan, Rekap Nilai Sidang
- Penilaian: Rekap Nilai Jurnal, Pengaturan Bobot
- Laporan: Berita Acara, Audit Perubahan

### Guru Pembimbing/Penguji

- Dashboard Guru
- Bimbingan: Jadwal Bimbingan, Siswa Bimbingan, Riwayat Bimbingan
- Penilaian: Nilai Jurnal, Penilaian Sidang
- Sidang: Jadwal Sidang, Berita Acara

### Siswa

- Dashboard Siswa
- Bimbingan: Pilih Jadwal, Riwayat Bimbingan
- Sidang: Jadwal Sidang, Hasil Penilaian, Berita Acara

### Header dan breadcrumb

Content header menampilkan judul, deskripsi singkat, dan konteks `PKL 2026`. Jika ada lebih dari satu periode, selector periode berada di sisi kanan dengan badge `Aktif`. Breadcrumb dipakai pada desktop untuk halaman bertingkat; pada mobile diganti tombol kembali.

## 5. Design system visual

### 5.1 Warna semantic

| Token | Penggunaan | Kelas yang disarankan |
|---|---|---|
| Primary | Aksi utama dan sidang | `btn-primary`, `bg-primary` |
| Info | Informasi dan bimbingan | `btn-info`, `badge-info` |
| Success | Final, terbit, berhasil | `btn-success`, `badge-success` |
| Warning | Draft, menunggu, hampir penuh | `btn-warning`, `badge-warning` |
| Danger | Error, benturan, batal | `btn-danger`, `badge-danger` |
| Secondary | Status netral dan aksi sekunder | `btn-secondary`, `badge-secondary` |
| Light | Panel dan header tabel | `bg-light`, `bg-white` |

Warna bukan satu-satunya penanda status; semua badge memiliki teks dan bila perlu ikon.

### 5.2 Typography, spacing, ikon

- Gunakan typography default AdminLTE/Bootstrap.
- Judul halaman mengikuti `h1`/`h2` existing; judul card memakai `h5`.
- Helper text menggunakan `small text-muted`.
- Spacing utama mengikuti `container-fluid`, `mb-3`, `p-3`, dan `py-3`.
- Ikon memakai Font Awesome: `fa-home`, `fa-comments`, `fa-calendar-alt`, `fa-gavel`, `fa-chart-line`, `fa-lock`, `fa-history`, `fa-file-pdf`, dan `fa-filter`.
- Icon-only button wajib memiliki tooltip atau `aria-label`.

### 5.3 Status badge

| Status | Tampilan |
|---|---|
| Draft | warning + ikon pensil |
| Terbuka | info |
| Penuh | secondary/warning |
| Final/Terkunci | success + ikon lock/check |
| Menunggu | warning |
| Terbit | success |
| Dibatalkan | danger + ikon ban |
| Konflik | danger + ikon peringatan |
| Belum tersedia | light/secondary |

## 6. Komponen reusable

### Page header

Memuat ikon, judul, deskripsi, badge periode/status, satu atau dua tombol aksi utama, dan optional breadcrumb.

```text
[Ikon] Jadwal Sidang                         [Atur Sidang]
       PKL 2026 · 20 menit · 5 ruangan       [Export]
```

### Summary card

Dipakai untuk siswa aktif, jadwal hari ini, draft belum final, jadwal bentrok, slot tersedia, dan berita acara belum terbit. Gunakan `small-box` existing pada dashboard dan `card` untuk statistik yang memerlukan deskripsi.

### Filter bar

Berupa card ringan di atas tabel/list. Field umum: periode, rentang tanggal, guru, kelas/jurusan, siswa, ruangan, dan status. Desktop memakai grid Bootstrap; mobile memakai field full-width dengan tombol `Terapkan Filter` dan `Reset`.

### Data table

Gunakan DataTables/pola tabel existing untuk daftar besar. Kolom identitas menjadi kolom utama, status berupa badge, aksi memiliki label/tooltip, pagination tampil, dan `table-responsive` digunakan pada mobile. Jika sesuai, tabel mobile diubah menjadi card list.

### Form section

Form panjang dibagi menjadi identitas/konteks, data utama, catatan/detail, status/finalisasi, dan tombol simpan. Field readonly memakai background `light` dengan keterangan `Otomatis dari akun` atau `Dihitung sistem`.

### Modal

Modal dipakai untuk membuat slot sederhana, memilih siswa pada daftar kecil, konfirmasi finalisasi, pembatalan, dan alasan pembukaan kunci. Form lembar bimbingan serta penilaian sidang yang panjang memakai halaman detail, bukan modal.

### Notifikasi

- Berhasil: `alert alert-success` atau toast singkat.
- Error: `alert alert-danger` dan pesan di bawah field.
- Lock/final: `callout callout-warning`.
- Konflik: `callout callout-danger` dengan resource dan interval.
- Hindari pesan umum `Gagal`; jelaskan tindakan perbaikannya.

## 7. State standar

### Loading

Tombol submit menjadi `Menyimpan...` dan disabled. Tabel menampilkan spinner/skeleton di area data. Filter tidak dapat dikirim berulang kali dan modal tidak ditutup sebelum response berhasil.

### Empty

Pesan harus spesifik dan memiliki aksi lanjutan.

```text
Belum ada jadwal bimbingan yang tersedia.
Guru Anda belum membuka slot pada periode PKL 2026.
[Muat Ulang]
```

Untuk admin: `Belum ada data sesuai filter. Coba ubah periode, tanggal, atau status. [Reset Filter]`.

### Error

- Jaringan: tampilkan `Coba Lagi` tanpa menghapus form.
- Ownership: `Anda tidak memiliki akses ke data ini` tanpa membocorkan detail.
- Lock: jelaskan pihak yang berwenang tanpa menampilkan aksi terlarang.
- Konflik: sebutkan resource dan interval.
- PDF gagal: data tetap tersimpan dan tersedia `Coba Buat PDF Lagi`.

### Confirmation

Konfirmasi wajib untuk finalisasi, pembatalan, pembukaan kunci, penerbitan berita acara, dan penghapusan draft. Modal memuat dampak, status setelah aksi, dan alasan bila diwajibkan.

## 8. Halaman Admin

### 8.1 Dashboard monitoring

Layout desktop: page header dan selector periode; empat summary card (siswa aktif, bimbingan minggu ini, sidang terjadwal, berita acara belum terbit); dua widget progres jurnal/status sidang; agenda hari ini; aktivitas terbaru; dan tabel `Perlu Tindakan`.

Pada mobile, summary menjadi dua atau satu kolom dan tabel berubah menjadi card list. Card tetap tampil bernilai `0` saat belum ada data; widget yang gagal dimuat memiliki `Coba Lagi`.

### 8.2 Monitoring bimbingan

Header memiliki filter periode, tanggal, guru, kelas, status slot, dan status catatan serta tombol `Export` dan `Kalender`. Tabel berisi tanggal/waktu, guru, siswa, pertemuan, materi singkat, status reservasi, status catatan, dan aksi. Detail menampilkan identitas, timeline pertemuan, catatan, dan audit.

### 8.3 Monitoring sidang

Summary menampilkan sidang hari ini, terjadwal, selesai, dibatalkan, dan konflik. Filter mencakup tanggal, ruangan, guru, kelas, status jadwal, dan penilaian. Baris menampilkan interval lengkap seperti `09.00–09.20`, status lock, detail, pembukaan kunci sesuai hak, pembatalan, penilaian, dan berita acara.

### 8.4 Kalender penggunaan ruangan

Gunakan filter periode/tanggal, selector lima ruangan, kalender harian/mingguan dengan blok 20 menit, dan event detail. Warna membedakan aktif, bimbingan, selesai, dan batal. Pada mobile ubah menjadi daftar kronologis per ruangan.

### 8.5 Rekap nilai jurnal

Tampilkan summary lengkap/draft/final/belum dinilai, filter guru/kelas/bulan/status, serta tabel siswa dengan kolom September, Oktober, November, rata-rata, status, terakhir diubah, dan aksi. Nilai kosong tampil `—`; nilai `0` tetap valid dan tampil sebagai `0`.

### 8.6 Rekap nilai sidang

Filter periode, guru/penguji, kelas, dan status final. Tabel memuat siswa, jadwal, guru, jumlah aspek, nilai sidang, status, nilai akhir, dan aksi. Detail memuat kriteria existing, rubrik, nilai, catatan, snapshot bobot, dan histori.

### 8.7 Pengaturan bobot nilai

Tampilkan konteks periode, dua input persentase jurnal/sidang, indicator total, preview rumus, dan riwayat versi. Total `100%` berwarna hijau; kurang/lebih berwarna merah. Tombol simpan disabled bila tidak valid. Konfigurasi yang sudah dipakai menjadi readonly dengan pesan alasannya.

### 8.8 Laporan dan berita acara

Filter periode, kelas, status terbit, dan tanggal sidang. Tabel memuat identitas, jadwal, nilai akhir, status, tanggal terbit, serta aksi lihat, terbitkan, PDF, dan tinjau pembatalan. Modal penerbitan menampilkan checklist identitas, jadwal, jurnal, sidang, nilai akhir, dan keputusan; tombol terbit disabled bila belum lengkap.

## 9. Halaman Guru

### 9.1 Dashboard guru

Greeting card berisi nama dan periode; summary siswa bimbingan, jadwal mendatang, jurnal belum final, sidang belum dinilai; timeline agenda hari ini; list `Perlu Tindakan`; dan daftar siswa bimbingan. Shortcut: `Buka Slot Bimbingan`, `Input Nilai Jurnal`, `Atur Sidang`, `Lihat Siswa`.

### 9.2 Jadwal bimbingan

Sediakan toggle `List`/`Kalender`, tombol `Buka Slot Bimbingan`, filter tanggal/status, dan card slot dengan tanggal, interval, kuota `3/5`, status, dan peserta.

Form slot berisi tanggal, jam mulai, jam selesai, kuota, dan catatan. Identitas guru readonly dari akun login. Benturan ditampilkan sebelum submit bila tersedia, dengan validasi server tetap sebagai sumber kebenaran.

### 9.3 Daftar siswa bimbingan

Search nama/NIS, filter kelas/status, tabel desktop atau card mobile. Item memuat nama, NIS, kelas, jumlah pertemuan, status jurnal, jadwal sidang, dan `Buka Detail`.

### 9.4 Form lembar bimbingan

Context card berisi siswa, NIS, kelas, guru, dan periode. Form berisi tanggal/waktu, nomor pertemuan, materi, hasil konsultasi, catatan, tindak lanjut, dan status. Tombol: `Simpan Draft`, `Selesaikan Catatan`, `Batal`. Identitas dan tanggal reservasi readonly. Sebelum selesai, konfirmasi bahwa catatan dapat dilihat siswa.

### 9.5 Riwayat bimbingan

Gunakan timeline desktop dan list mobile. Item memuat nomor pertemuan, tanggal/waktu, status, materi, hasil, catatan, tindak lanjut, dan badge draft/published.

### 9.6 Input nilai jurnal

Bagian atas berisi pencarian siswa bimbingan dan context card. Tampilkan tiga card/baris: September, Oktober, November 2026; input 0–100; card rata-rata; status draft/final. Mobile menggunakan card per bulan. Finalisasi membuka konfirmasi bahwa nilai akan terkunci.

### 9.7 Jadwal sidang

Tampilkan summary jadwal hari ini/mendatang, toggle list/calendar, dan tombol `Atur Sidang`. Form berisi siswa bimbingan, tanggal, jam mulai, ruangan resmi, jam selesai readonly `+20 menit`, dan catatan. Panel validasi menampilkan durasi serta availability guru, siswa, dan ruangan. Setelah berhasil, badge `Terkunci otomatis` tampil dan edit guru tidak tersedia.

### 9.8 Form penilaian sidang

Header memuat siswa, jadwal, ruangan, dan guru penguji. Tampilkan progress aspek, lalu kriteria/rubrik existing dengan input 0–100 dan catatan. Footer menampilkan nilai sementara, `Simpan Draft`, dan `Finalisasi Penilaian`. Rubrik dapat di-expand inline pada mobile.

### 9.9 Berita acara guru

Mode read-only untuk berita acara siswa bimbingan. Aksi: `Lihat Detail` dan `Unduh PDF` jika status sudah terbit. Guru tidak menerbitkan atau mengubah dokumen final.

## 10. Halaman Siswa

### 10.1 Dashboard siswa

Greeting card nama, kelas, periode; card jadwal berikutnya; progres bimbingan/jurnal/sidang; shortcut pilihan jadwal, riwayat, jadwal sidang, hasil penilaian; dan notifikasi status terbaru. Gunakan bahasa langsung seperti `Belum ada jadwal sidang`.

### 10.2 Pemilihan jadwal bimbingan

Mobile-first card menampilkan tanggal, interval, guru, sisa kuota, dan `Pilih Jadwal`. Filter dibuka dengan tombol `Filter`. Hanya slot guru siswa yang tampil. Modal konfirmasi menampilkan detail dan peringatan overlap.

### 10.3 Riwayat bimbingan

Timeline/card list hanya berisi catatan yang tersedia untuk siswa. Empty state: `Belum ada riwayat bimbingan. Pilih jadwal bimbingan untuk memulai. [Lihat Jadwal]`.

### 10.4 Jadwal sidang

Card utama menampilkan tanggal, jam `09.00–09.20`, ruangan, guru pembimbing/penguji, status terkunci, dan instruksi persiapan. Jadwal batal memakai callout danger dan tidak tampil sebagai jadwal aktif.

### 10.5 Hasil penilaian

Tampilkan identitas/status publikasi, nilai akhir besar, rincian nilai September/Oktober/November, rata-rata jurnal, bobot jurnal, nilai sidang, bobot sidang, rumus, dan accordion aspek sidang. Data belum dipublikasikan tampil `Belum tersedia`.

## 11. Responsivitas

| Ukuran | Perilaku |
|---|---|
| Mobile | Sidebar collapse, list/card, form satu kolom, tombol aksi full-width bila perlu |
| Tablet | Dua kolom summary/form, tabel dengan horizontal scroll |
| Desktop | Sidebar/topbar AdminLTE, DataTables, form dua sampai empat kolom |

Target sentuh tombol sekitar 44px. Jangan menaruh lebih dari dua aksi utama berdampingan. Form panjang tidak memakai modal. Aksi finalisasi/pembatalan harus mudah ditemukan tanpa scroll horizontal.

## 12. Aksesibilitas dan konten

- Setiap input memiliki label terhubung; placeholder bukan pengganti label.
- Status memiliki teks, bukan hanya warna.
- Modal memiliki judul, tombol tutup, fokus keyboard, dan aksi jelas.
- Tabel memiliki header semantik dan label aksesibilitas bila dibutuhkan.
- Pesan error tampil dekat field dan diringkas di atas form.
- Tanggal menggunakan bahasa Indonesia, misalnya `14 Oktober 2026`.
- Gunakan istilah `Guru Pembimbing/Penguji`, `Siswa Bimbingan`, `Jadwal Bimbingan`, `Nilai Jurnal`, `Finalisasi Nilai`, `Terkunci`, `Berita Acara`, dan `Ruangan`.

## 13. Interaksi penting

### Save draft

Saat submit, tombol menjadi disabled `Menyimpan...`; sukses menampilkan `Draft berhasil disimpan` dan timestamp; gagal mempertahankan data form serta menampilkan error.

### Finalisasi

Sistem memvalidasi kelengkapan, fokus ke field pertama yang salah, lalu menampilkan konfirmasi. Setelah sukses, form readonly, badge `Final/Terkunci` tampil, dan edit guru hilang.

### Konflik jadwal

Gunakan pesan spesifik:

```text
Jadwal bentrok dengan Ruangan RPS TKJ pada 09.00–09.20.
Pilih jam atau ruangan lain.
```

Input yang sudah dipilih user tidak boleh dihapus saat validasi gagal.

### Pembatalan

Modal menampilkan data jadwal, dampak pembatalan, textarea alasan wajib, dan tombol `Batalkan Jadwal`. Setelah sukses, histori menampilkan pelaku, waktu, alasan, dan status baru.

## 14. Matriks halaman dan komponen

| Halaman | Layout utama | Komponen wajib |
|---|---|---|
| Dashboard admin | summary + widget + tabel | header, summary, filter, table, callout |
| Monitoring bimbingan | filter + table/detail | filter, badge, timeline, export |
| Monitoring sidang | summary + table/calendar | lock badge, conflict callout, calendar/list |
| Kalender ruangan | calendar/list | date navigation, room filter, event detail |
| Rekap jurnal | filter + table | month columns, progress, lock status |
| Rekap sidang | filter + detail | criteria progress, score card, snapshot |
| Pengaturan bobot | form + history | percentage input, total, formula preview |
| Berita acara | table + preview | checklist, PDF action, audit |
| Dashboard guru | greeting + agenda | summary, shortcut, timeline |
| Jadwal bimbingan guru | card/calendar | slot card, quota, form |
| Siswa bimbingan | table/card | search, summary, action menu |
| Lembar bimbingan | detail form | context, form section, draft/final |
| Nilai jurnal guru | score form | month cards, average, lock |
| Jadwal sidang guru | list/calendar + form | 20-minute preview, conflict |
| Penilaian sidang | rubric form | criteria rows, progress, final |
| Dashboard siswa | card/list | next schedule, progress, shortcuts |
| Pilih bimbingan | slot cards | quota, confirmation, empty |
| Riwayat siswa | timeline | published note, date/status |
| Hasil penilaian | score summary | formula, month scores, accordion |

## 15. Definition of done UI/UX

Desain siap diimplementasikan bila:

1. Setiap halaman pada SRS memiliki tujuan, layout, aksi utama, dan status jelas.
2. Role Admin, Guru, dan Siswa tidak tercampur dalam navigasi atau aksi.
3. Form kritis memiliki loading, validation, error, empty, dan confirmation state.
4. Status draft, final, terkunci, batal, dan terbit konsisten.
5. Jadwal selalu menampilkan interval dan resource yang relevan.
6. Perilaku desktop dan mobile sudah ditentukan tanpa mengganti framework.
7. Komponen yang sama menggunakan pola visual yang sama.
8. Implementasi dapat dilakukan dengan Blade, AdminLTE, Bootstrap, DataTables, dan Vite existing.

## 16. Daftar file tahap desain

File yang dibuat:

- `docs/ui-ux-specification.md`

Tidak ada file aplikasi, backend, route, migration, view, CSS, JavaScript, atau konfigurasi yang diubah.
