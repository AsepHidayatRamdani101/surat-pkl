# Database Design
# Modul Bimbingan dan Sidang PKL 2026

**Status:** Draft teknis, migration belum dijalankan  
**Tanggal:** 1 Desember 2026

## 1. Keputusan desain

Desain ini bersifat additive dan mempertahankan data existing.

- Identitas tetap menggunakan `users`, `siswa`, dan `pembimbings`.
- Assignment guru–siswa tetap menggunakan relasi existing: `pembimbing_siswa`, kelompok bimbingan, dan relasi jadwal legacy.
- `bimbingans` existing tidak diganti karena merupakan catatan/aktivitas lama, bukan slot reservasi dengan kuota.
- `jadwal_sidangs` existing digunakan kembali untuk jadwal sidang. Kolom status, periode, pembatalan, dan audit metadata ditambahkan.
- `nilai_sidangs` existing digunakan kembali sebagai nilai per aspek/kriteria sidang. Tidak dibuat tabel `sidang_scores` duplikat.
- `kriteria_sidangs` dan `rubrik_kriteria_sidangs` tetap menjadi sumber aspek penilaian sidang.
- `ruangan_sidangs` tetap menjadi master ruangan.
- Entitas baru `pkl_periods` menjadi scope periode untuk mencegah data 2026 bercampur dengan periode lain.
- Data existing pada `jadwal_sidangs` dan `nilai_sidangs` dibiarkan dengan `pkl_period_id = NULL` agar migration tidak mengarang periode historis.

## 2. Tabel existing yang digunakan kembali

| Tabel | Peran |
|---|---|
| `users` | Actor login, finalisasi, pembatalan, audit, dan admin |
| `siswa` | Identitas peserta PKL |
| `pembimbings` | Guru pembimbing sekaligus penguji |
| `pembimbing_siswa` | Assignment langsung guru–siswa |
| `kelompok_bimbingan`, pivot-nya | Assignment legacy/multi-pembimbing |
| `ruangan_sidangs` | Master ruangan sidang |
| `kriteria_sidangs` | Aspek penilaian sidang existing |
| `rubrik_kriteria_sidangs` | Rubrik aspek existing |
| `jadwal_sidangs` | Jadwal bimbingan/sidang existing, diperluas dengan periode dan status |
| `nilai_sidangs` | Skor aspek sidang existing, diperluas dengan periode/finalisasi |
| `resume_pkl_bulanans` | Dokumen/jurnal bulanan siswa existing; bukan tabel skor final baru |

## 3. Tabel baru

### `pkl_periods`

Master scope periode. Contoh record: `PKL-2026`, `PKL 2026`, status `aktif`.

### `bimbingan_slots`

Slot yang dibuka guru. Satu slot menyimpan tanggal, interval waktu, kuota, periode, dan status.

### `bimbingan_bookings`

Reservasi siswa terhadap slot. Unique slot–siswa mencegah reservasi duplikat pada slot yang sama. Pembatalan menggunakan status dan metadata, bukan hard delete.

### `bimbingan_logs`

Satu catatan digital untuk pertemuan bimbingan. Unique siswa–periode–nomor pertemuan menjaga nomor pertemuan tidak ganda.

### `jurnal_scores`

Satu baris untuk setiap siswa, periode, bulan, dan tahun. Tiga baris wajib untuk PKL 2026: September, Oktober, November. Nilai nullable agar draft parsial dapat disimpan.

### `grading_configurations`

Versi konfigurasi bobot jurnal dan sidang. Snapshot versi direferensikan oleh hasil final sehingga perubahan periode/versi tidak mengubah hasil lama.

### `sidang_results`

Ringkasan hasil final per siswa dan periode. Menyimpan nilai jurnal, nilai sidang, bobot, nilai akhir, status, dan JSON snapshot perhitungan.

### `sidang_audit_logs`

Audit perubahan jadwal, hasil, finalisasi, pembatalan, dan pembukaan kunci. Menyimpan actor, aksi, before, after, dan alasan.

## 4. ERD Mermaid

```mermaid
erDiagram
    USERS ||--o{ BIK_BOOKINGS_CANCELLED : cancels
    USERS ||--o{ JURNAL_SCORES_FINALIZED : finalizes
    USERS ||--o{ SIDANG_RESULTS_FINALIZED : finalizes
    USERS ||--o{ SIDANG_AUDIT_LOGS : acts
    USERS ||--o{ JADWAL_SIDANGS_CREATED : creates
    USERS ||--o{ JADWAL_SIDANGS_CANCELLED : cancels

    PKL_PERIODS ||--o{ BIMBINGAN_SLOTS : scopes
    PKL_PERIODS ||--o{ JURNAL_SCORES : scopes
    PKL_PERIODS ||--o{ GRADING_CONFIGURATIONS : versions
    PKL_PERIODS ||--o{ SIDANG_RESULTS : scopes
    PKL_PERIODS ||--o{ SIDANG_AUDIT_LOGS : scopes
    PKL_PERIODS ||--o{ JADWAL_SIDANGS : scopes
    PKL_PERIODS ||--o{ NILAI_SIDANGS : scopes

    PEMBIMBINGS ||--o{ BIMBINGAN_SLOTS : opens
    PEMBIMBINGS ||--o{ JURNAL_SCORES : assesses
    SISWA ||--o{ BIMBINGAN_BOOKINGS : books
    SISWA ||--o{ JURNAL_SCORES : receives
    SISWA ||--o{ SIDANG_RESULTS : receives
    SISWA ||--o{ JADWAL_SIDANGS : attends

    BIMBINGAN_SLOTS ||--o{ BIMBINGAN_BOOKINGS : has
    BIMBINGAN_BOOKINGS ||--o{ BIMBINGAN_LOGS : produces
    PEMBIMBINGS ||--o{ BIMBINGAN_LOGS : writes
    SISWA ||--o{ BIMBINGAN_LOGS : owns

    RUANGAN_SIDANGS ||--o{ JADWAL_SIDANGS : hosts
    PEMBIMBINGS ||--o{ JADWAL_SIDANGS : examines
    JADWAL_SIDANGS ||--o| SIDANG_RESULTS : produces
    JADWAL_SIDANGS ||--o{ SIDANG_AUDIT_LOGS : audited
    SIDANG_RESULTS ||--o{ SIDANG_AUDIT_LOGS : audited

    KOMPONEN_SIDANG ||--o{ NILAI_SIDANGS : scores
    SISWA ||--o{ NILAI_SIDANGS : receives
    PEMBIMBINGS ||--o{ NILAI_SIDANGS : gives
    JADWAL_SIDANGS ||--o{ NILAI_SIDANGS : contextualizes
    GRADING_CONFIGURATIONS ||--o{ SIDANG_RESULTS : used_by

    USERS {
        bigint id PK
        string role
    }
    SISWA {
        bigint id PK
        string nis UK
        string nama_siswa
    }
    PEMBIMBINGS {
        bigint id PK
        string nip_pembimbing UK
        string nama_pembimbing
    }
    PKL_PERIODS {
        bigint id PK
        string kode UK
        string status
    }
    BIMBINGAN_SLOTS {
        bigint id PK
        bigint pkl_period_id FK
        bigint pembimbing_id FK
        date tanggal
        time jam_mulai
        time jam_selesai
        int kuota
        string status
    }
    BIMBINGAN_BOOKINGS {
        bigint id PK
        bigint bimbingan_slot_id FK
        bigint siswa_id FK
        string status
    }
    BIMBINGAN_LOGS {
        bigint id PK
        bigint bimbingan_booking_id FK
        bigint pkl_period_id FK
        bigint siswa_id FK
        int nomor_pertemuan
        string status
    }
    JURNAL_SCORES {
        bigint id PK
        bigint pkl_period_id FK
        bigint siswa_id FK
        int bulan
        int tahun
        decimal nilai
        string status
    }
    JADWAL_SIDANGS {
        bigint id PK
        bigint pkl_period_id FK
        bigint siswa_id FK
        bigint pembimbing_id FK
        bigint ruangan_sidang_id FK
        date tanggal
        time jam_mulai
        time jam_selesai
        string status
        boolean terkunci
    }
    NILAI_SIDANGS {
        bigint id PK
        bigint pkl_period_id FK
        bigint siswa_id FK
        bigint kriteria_sidang_id FK
        bigint jadwal_sidang_id FK
        decimal nilai
        string status
    }
    SIDANG_RESULTS {
        bigint id PK
        bigint pkl_period_id FK
        bigint jadwal_sidang_id FK
        bigint siswa_id FK
        bigint grading_configuration_id FK
        decimal nilai_akhir
        json snapshot
        string status
    }
```

Catatan: Mermaid menggunakan nama konseptual `KOMPONEN_SIDANG` untuk tabel existing `kriteria_sidangs`, supaya diagram lebih ringkas.

## 5. Constraint dan aturan database

### Constraint yang diterapkan

- `pkl_periods.kode` unique.
- Slot bimbingan unique berdasarkan periode, guru, tanggal, dan jam mulai.
- Booking unique berdasarkan slot dan siswa.
- Catatan unique berdasarkan siswa, periode, dan nomor pertemuan.
- Nilai jurnal unique berdasarkan periode, siswa, bulan, dan tahun.
- Konfigurasi bobot unique berdasarkan periode dan versi.
- Hasil sidang unique berdasarkan periode dan siswa.
- Satu hasil sidang maksimal terhubung ke satu jadwal melalui unique `jadwal_sidang_id`.
- Nilai aspek existing diubah dari unique siswa–kriteria menjadi unique periode–siswa–kriteria agar periode tidak saling menimpa.
- `jadwal_sidangs.active_slot_key` unique untuk membantu mencegah duplikasi key jadwal aktif.

### Constraint yang harus tetap divalidasi di service/transaksi

MySQL tidak menyediakan exclusion constraint native untuk interval waktu. Karena itu overlap harus divalidasi dalam transaction dengan row lock:

```sql
existing_start < requested_end
AND existing_end > requested_start
```

Validasi berlaku untuk guru, siswa, dan ruangan, hanya pada jadwal aktif dan periode yang sama. Jadwal `dibatalkan` tidak ikut memblokir slot baru.

Aturan tambahan:

- Durasi sidang harus tepat 20 menit; `jam_selesai` dihitung aplikasi.
- Satu siswa hanya memiliki satu jadwal sidang aktif per periode.
- Bobot jurnal + bobot sidang harus tepat 100%; validasi dilakukan di Form Request/service dan sebaiknya diberi database check pada MySQL yang mendukungnya.
- Nilai jurnal dan nilai aspek sidang berada pada rentang 0–100.
- Bulan jurnal wajib dibatasi pada September, Oktober, November 2026 untuk periode PKL 2026.
- Nilai final tidak di-update langsung; perubahan dibuat melalui transaction dan audit log.

## 6. Transaction boundary

Operasi berikut wajib menggunakan `DB::transaction()` dan lock yang sesuai:

1. Booking slot: lock slot, hitung booking aktif, validasi kuota, insert booking.
2. Membuat jadwal sidang: lock resource terkait, cek overlap interval, insert jadwal dan audit create.
3. Membatalkan/mengubah jadwal: lock jadwal, simpan before, update status, insert audit.
4. Finalisasi jurnal: lock tiga score bulanan, validasi lengkap, update status, insert audit perubahan.
5. Finalisasi nilai sidang: lock seluruh aspek, validasi lengkap, snapshot kriteria/bobot, update status, insert audit.
6. Menghasilkan hasil akhir: lock data final, ambil konfigurasi bobot, simpan snapshot `sidang_results`.
7. Menerbitkan berita acara: lock hasil final dan simpan dokumen berdasarkan snapshot, bukan konfigurasi live.

## 7. Catatan migration

File migration yang dibuat:

```text
database/migrations/2026_12_01_000003_create_pkl_guidance_assessment_schema.php
```

Migration tersebut:

1. Membuat `pkl_periods`.
2. Membuat tabel slot, booking, log bimbingan, jurnal, konfigurasi bobot, hasil sidang, dan audit.
3. Menambahkan metadata periode/status/pembatalan ke `jadwal_sidangs`.
4. Menambahkan metadata periode/jadwal/status/finalisasi ke `nilai_sidangs`.
5. Mengganti unique nilai sidang menjadi scoped per periode.
6. Tidak menghapus tabel existing atau mereset data.
7. Tidak melakukan backfill periode secara otomatis karena periode historis tidak boleh ditebak.

### Hal yang perlu diperhatikan sebelum eksekusi

- Migration belum dijalankan pada database mana pun oleh pekerjaan ini.
- Setelah persetujuan, lakukan backup dan uji pada database staging terlebih dahulu.
- Sebelum production, tentukan record `pkl_periods` yang akan dipakai dan strategi assignment periode untuk data baru.
- Jika data lama akan dimasukkan ke periode 2026, lakukan migration backfill terpisah setelah mapping bisnis disetujui; jangan mengisi periode secara asumsi.

## 8. Model Eloquent yang dibuat/diubah

Model baru:

- `app/Models/PklPeriod.php`
- `app/Models/BimbinganSlot.php`
- `app/Models/BimbinganBooking.php`
- `app/Models/BimbinganLog.php`
- `app/Models/JurnalScore.php`
- `app/Models/GradingConfiguration.php`
- `app/Models/SidangResult.php`
- `app/Models/SidangAuditLog.php`

Model existing yang diperluas:

- `app/Models/JadwalSidang.php`
- `app/Models/NilaiSidang.php`
- `app/Models/Siswa.php`
- `app/Models/Pembimbing.php`

Relasi baru mengikuti foreign key pada migration dan tidak membuat model duplikat untuk aspek sidang.

## 9. Batasan implementasi tahap ini

Database design dan model sudah disiapkan, tetapi controller, Form Request, service overlap, proses booking, finalisasi, backfill, dan UI belum diimplementasikan pada tahap ini. Migration juga belum dijalankan sampai ada persetujuan eksplisit.
