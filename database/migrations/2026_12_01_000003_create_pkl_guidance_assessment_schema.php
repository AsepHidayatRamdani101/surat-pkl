<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $hasIndex = static function (string $table, string $index): bool {
            return collect(DB::select('SHOW INDEX FROM `' . $table . '`'))->contains('Key_name', $index);
        };

        if (!Schema::hasTable('pkl_periods')) {
            Schema::create('pkl_periods', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama', 150);
            $table->date('mulai')->nullable();
            $table->date('selesai')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->index(['status', 'mulai'], 'pkl_period_status_mulai_idx');
            });
        }

        if (!Schema::hasTable('bimbingan_slots')) {
            Schema::create('bimbingan_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_period_id')->constrained('pkl_periods')->restrictOnDelete();
            $table->foreignId('pembimbing_id')->constrained('pembimbings')->restrictOnDelete();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedInteger('kuota');
            $table->string('status', 20)->default('terbuka');
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->unique(['pkl_period_id', 'pembimbing_id', 'tanggal', 'jam_mulai'], 'bim_slot_schedule_uq');
            $table->index(['pkl_period_id', 'tanggal', 'status'], 'bim_slot_period_date_idx');
            });
        }
        // MySQL dapat sudah membuat tabel sebelum gagal saat menambahkan
        // indeks. Pastikan indeks tetap dipasang ketika migration dijalankan
        // ulang setelah kegagalan parsial tersebut.
        if (!$hasIndex('bimbingan_slots', 'bim_slot_schedule_uq')) {
            Schema::table('bimbingan_slots', fn (Blueprint $table) => $table->unique(
                ['pkl_period_id', 'pembimbing_id', 'tanggal', 'jam_mulai'],
                'bim_slot_schedule_uq'
            ));
        }
        if (!$hasIndex('bimbingan_slots', 'bim_slot_period_date_idx')) {
            Schema::table('bimbingan_slots', fn (Blueprint $table) => $table->index(
                ['pkl_period_id', 'tanggal', 'status'],
                'bim_slot_period_date_idx'
            ));
        }

        if (!Schema::hasTable('bimbingan_bookings')) Schema::create('bimbingan_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bimbingan_slot_id')->constrained('bimbingan_slots')->restrictOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->string('status', 20)->default('terpilih');
            $table->timestamp('dibooking_at')->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('alasan_pembatalan')->nullable();
            $table->timestamps();
            $table->unique(['bimbingan_slot_id', 'siswa_id'], 'bim_booking_slot_siswa_uq');
            $table->index(['siswa_id', 'status'], 'bim_booking_siswa_status_idx');
        });

        if (!Schema::hasTable('bimbingan_logs')) Schema::create('bimbingan_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bimbingan_booking_id')->constrained('bimbingan_bookings')->restrictOnDelete();
            $table->foreignId('pkl_period_id')->constrained('pkl_periods')->restrictOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->foreignId('pembimbing_id')->constrained('pembimbings')->restrictOnDelete();
            $table->unsignedInteger('nomor_pertemuan');
            $table->date('tanggal');
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->text('materi');
            $table->text('hasil_konsultasi')->nullable();
            $table->text('catatan_pembimbing')->nullable();
            $table->text('tindak_lanjut')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('dipublikasikan_at')->nullable();
            $table->timestamps();
            $table->unique('bimbingan_booking_id');
            $table->unique(['siswa_id', 'pkl_period_id', 'nomor_pertemuan'], 'bim_log_siswa_period_no_uq');
            $table->index(['pembimbing_id', 'tanggal'], 'bim_log_guru_date_idx');
        });

        if (!Schema::hasTable('jurnal_scores')) Schema::create('jurnal_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_period_id')->constrained('pkl_periods')->restrictOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->foreignId('pembimbing_id')->constrained('pembimbings')->restrictOnDelete();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->decimal('nilai', 5, 2)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('difinalisasi_at')->nullable();
            $table->foreignId('difinalisasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['pkl_period_id', 'siswa_id', 'bulan', 'tahun'], 'jurnal_period_siswa_month_uq');
            $table->index(['pkl_period_id', 'pembimbing_id', 'status'], 'jurnal_period_guru_status_idx');
        });

        if (!Schema::hasTable('grading_configurations')) Schema::create('grading_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_period_id')->constrained('pkl_periods')->restrictOnDelete();
            $table->unsignedSmallInteger('versi')->default(1);
            $table->decimal('bobot_jurnal', 5, 2);
            $table->decimal('bobot_sidang', 5, 2);
            $table->boolean('aktif')->default(false);
            $table->timestamp('berlaku_mulai')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['pkl_period_id', 'versi'], 'grading_period_version_uq');
            $table->index(['pkl_period_id', 'aktif'], 'grading_period_active_idx');
        });

        if (!Schema::hasTable('sidang_results')) Schema::create('sidang_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_period_id')->constrained('pkl_periods')->restrictOnDelete();
            $table->foreignId('jadwal_sidang_id')->nullable()->constrained('jadwal_sidangs')->nullOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->foreignId('grading_configuration_id')->nullable()->constrained('grading_configurations')->nullOnDelete();
            $table->decimal('rata_rata_jurnal', 5, 2)->nullable();
            $table->decimal('nilai_sidang', 5, 2)->nullable();
            $table->decimal('bobot_jurnal', 5, 2)->nullable();
            $table->decimal('bobot_sidang', 5, 2)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('status', 20)->default('draft');
            $table->json('snapshot')->nullable();
            $table->timestamp('difinalisasi_at')->nullable();
            $table->foreignId('difinalisasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['pkl_period_id', 'siswa_id'], 'sidang_result_period_siswa_uq');
            $table->unique('jadwal_sidang_id');
            $table->index(['pkl_period_id', 'status'], 'sidang_result_period_status_idx');
        });

        if (!Schema::hasTable('sidang_audit_logs')) Schema::create('sidang_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pkl_period_id')->nullable()->constrained('pkl_periods')->nullOnDelete();
            $table->foreignId('jadwal_sidang_id')->nullable()->constrained('jadwal_sidangs')->nullOnDelete();
            $table->foreignId('sidang_result_id')->nullable()->constrained('sidang_results')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 50);
            $table->json('sebelum')->nullable();
            $table->json('sesudah')->nullable();
            $table->text('alasan')->nullable();
            $table->timestamps();
            $table->index(['pkl_period_id', 'aksi', 'created_at'], 'sidang_audit_period_action_idx');
        });

        Schema::table('jadwal_sidangs', function (Blueprint $table) {
            if (!Schema::hasColumn('jadwal_sidangs', 'pkl_period_id')) $table->foreignId('pkl_period_id')->nullable()->after('id')->constrained('pkl_periods')->restrictOnDelete();
            if (!Schema::hasColumn('jadwal_sidangs', 'status')) $table->string('status', 20)->default('terjadwal')->after('jenis');
            if (!Schema::hasColumn('jadwal_sidangs', 'active_slot_key')) $table->string('active_slot_key', 80)->nullable()->after('status');
            if (!Schema::hasColumn('jadwal_sidangs', 'dibatalkan_at')) $table->timestamp('dibatalkan_at')->nullable()->after('terkunci');
            if (!Schema::hasColumn('jadwal_sidangs', 'dibatalkan_oleh')) $table->foreignId('dibatalkan_oleh')->nullable()->after('dibatalkan_at')->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('jadwal_sidangs', 'alasan_pembatalan')) $table->text('alasan_pembatalan')->nullable()->after('dibatalkan_oleh');
            if (!Schema::hasColumn('jadwal_sidangs', 'dibuat_oleh')) $table->foreignId('dibuat_oleh')->nullable()->after('alasan_pembatalan')->constrained('users')->nullOnDelete();
        });
        if (!$hasIndex('jadwal_sidangs', 'jadwal_period_jenis_status_idx')) Schema::table('jadwal_sidangs', fn (Blueprint $table) => $table->index(['pkl_period_id', 'jenis', 'tanggal', 'status'], 'jadwal_period_jenis_status_idx'));
        if (!$hasIndex('jadwal_sidangs', 'jadwal_period_pembimbing_idx')) Schema::table('jadwal_sidangs', fn (Blueprint $table) => $table->index(['pkl_period_id', 'pembimbing_id', 'tanggal', 'jam_mulai', 'jam_selesai'], 'jadwal_period_pembimbing_idx'));
        if (!$hasIndex('jadwal_sidangs', 'jadwal_period_ruangan_idx')) Schema::table('jadwal_sidangs', fn (Blueprint $table) => $table->index(['pkl_period_id', 'ruangan_sidang_id', 'tanggal', 'jam_mulai', 'jam_selesai'], 'jadwal_period_ruangan_idx'));
        if (!$hasIndex('jadwal_sidangs', 'jadwal_period_siswa_idx')) Schema::table('jadwal_sidangs', fn (Blueprint $table) => $table->index(['pkl_period_id', 'siswa_id', 'tanggal', 'jam_mulai', 'jam_selesai'], 'jadwal_period_siswa_idx'));
        if (!$hasIndex('jadwal_sidangs', 'jadwal_active_slot_unique')) Schema::table('jadwal_sidangs', fn (Blueprint $table) => $table->unique('active_slot_key', 'jadwal_active_slot_unique'));

        Schema::table('nilai_sidangs', function (Blueprint $table) {
            if (!Schema::hasColumn('nilai_sidangs', 'pkl_period_id')) $table->foreignId('pkl_period_id')->nullable()->after('id')->constrained('pkl_periods')->restrictOnDelete();
            if (!Schema::hasColumn('nilai_sidangs', 'jadwal_sidang_id')) $table->foreignId('jadwal_sidang_id')->nullable()->after('pkl_period_id')->constrained('jadwal_sidangs')->nullOnDelete();
            if (!Schema::hasColumn('nilai_sidangs', 'status')) $table->string('status', 20)->default('draft')->after('catatan');
            if (!Schema::hasColumn('nilai_sidangs', 'difinalisasi_at')) $table->timestamp('difinalisasi_at')->nullable()->after('status');
            if (!Schema::hasColumn('nilai_sidangs', 'difinalisasi_oleh')) $table->foreignId('difinalisasi_oleh')->nullable()->after('difinalisasi_at')->constrained('users')->nullOnDelete();
        });
        if (!$hasIndex('nilai_sidangs', 'nilai_period_siswa_status_idx')) Schema::table('nilai_sidangs', fn (Blueprint $table) => $table->index(['pkl_period_id', 'siswa_id', 'status'], 'nilai_period_siswa_status_idx'));
        if (!$hasIndex('nilai_sidangs', 'nilai_jadwal_kriteria_idx')) Schema::table('nilai_sidangs', fn (Blueprint $table) => $table->index(['jadwal_sidang_id', 'kriteria_sidang_id'], 'nilai_jadwal_kriteria_idx'));

        if ($hasIndex('nilai_sidangs', 'nilai_sidangs_siswa_id_kriteria_sidang_id_unique')) {
            if (!$hasIndex('nilai_sidangs', 'nilai_siswa_fk_idx')) {
                Schema::table('nilai_sidangs', fn (Blueprint $table) => $table->index('siswa_id', 'nilai_siswa_fk_idx'));
            }
            Schema::table('nilai_sidangs', fn (Blueprint $table) => $table->dropUnique('nilai_sidangs_siswa_id_kriteria_sidang_id_unique'));
        }
        if (!$hasIndex('nilai_sidangs', 'nilai_sidangs_period_siswa_kriteria_unique')) {
            Schema::table('nilai_sidangs', fn (Blueprint $table) => $table->unique(['pkl_period_id', 'siswa_id', 'kriteria_sidang_id'], 'nilai_sidangs_period_siswa_kriteria_unique'));
        }
    }

    public function down(): void
    {
        Schema::table('nilai_sidangs', function (Blueprint $table) {
            $table->dropUnique('nilai_sidangs_period_siswa_kriteria_unique');
            $table->unique(['siswa_id', 'kriteria_sidang_id']);
            $table->dropForeign(['pkl_period_id']);
            $table->dropForeign(['jadwal_sidang_id']);
            $table->dropForeign(['difinalisasi_oleh']);
            $table->dropColumn(['pkl_period_id', 'jadwal_sidang_id', 'status', 'difinalisasi_at', 'difinalisasi_oleh']);
        });

        Schema::table('jadwal_sidangs', function (Blueprint $table) {
            $table->dropUnique(['active_slot_key']);
            $table->dropForeign(['pkl_period_id']);
            $table->dropForeign(['dibatalkan_oleh']);
            $table->dropForeign(['dibuat_oleh']);
            $table->dropColumn(['pkl_period_id', 'status', 'active_slot_key', 'dibatalkan_at', 'dibatalkan_oleh', 'alasan_pembatalan', 'dibuat_oleh']);
        });

        Schema::dropIfExists('sidang_audit_logs');
        Schema::dropIfExists('sidang_results');
        Schema::dropIfExists('grading_configurations');
        Schema::dropIfExists('jurnal_scores');
        Schema::dropIfExists('bimbingan_logs');
        Schema::dropIfExists('bimbingan_bookings');
        Schema::dropIfExists('bimbingan_slots');
        Schema::dropIfExists('pkl_periods');
    }
};
