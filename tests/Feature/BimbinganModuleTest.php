<?php

namespace Tests\Feature;

use App\Models\BimbinganSlot;
use App\Models\BimbinganBooking;
use App\Models\Pembimbing;
use App\Models\PklPeriod;
use App\Models\Siswa;
use App\Models\User;
use App\Models\Jurusan;
use App\Models\Kelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BimbinganModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia pada environment ini.');
        }

        parent::setUp();
    }

    public function test_teacher_can_open_slot_for_the_active_period(): void
    {
        [$teacherUser, $teacher, $student] = $this->makeAssignment();
        PklPeriod::create(['kode' => 'PKL-2026', 'nama' => 'PKL 2026', 'status' => 'aktif']);

        $response = $this->actingAs($teacherUser)->post(route('bimbingan.slot.store'), [
            'tanggal' => '2026-10-10',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'kuota' => 2,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bimbingan_slots', ['pembimbing_id' => $teacher->id, 'kuota' => 2]);
    }

    public function test_student_can_book_only_an_assigned_teacher_slot(): void
    {
        [$teacherUser, $teacher, $student] = $this->makeAssignment();
        $period = PklPeriod::create(['kode' => 'PKL-2026', 'nama' => 'PKL 2026', 'status' => 'aktif']);
        $slot = BimbinganSlot::create([
            'pkl_period_id' => $period->id,
            'pembimbing_id' => $teacher->id,
            'tanggal' => '2026-10-10',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'kuota' => 1,
            'status' => 'terbuka',
        ]);
        $studentUser = User::create(['name' => 'Student', 'username' => $student->nis, 'email' => 'student@example.test', 'password' => 'password', 'role' => 'siswa']);

        $response = $this->actingAs($studentUser)->post(route('bimbingan.slot.book', $slot));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bimbingan_bookings', ['bimbingan_slot_id' => $slot->id, 'siswa_id' => $student->id]);
        $this->assertSame('penuh', $slot->fresh()->status);
    }

    public function test_teacher_cannot_access_another_teachers_slot_students(): void
    {
        [$teacherUser, $teacher, $student] = $this->makeAssignment();
        $otherTeacher = Pembimbing::create(['nama_pembimbing' => 'Guru Lain', 'jabatan_pembimbing' => 'Guru', 'nip_pembimbing' => '222']);
        $period = PklPeriod::create(['kode' => 'PKL-2026', 'nama' => 'PKL 2026', 'status' => 'aktif']);
        $slot = BimbinganSlot::create([
            'pkl_period_id' => $period->id,
            'pembimbing_id' => $otherTeacher->id,
            'tanggal' => '2026-10-10',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'kuota' => 1,
            'status' => 'terbuka',
        ]);

        $this->actingAs($teacherUser)->get(route('bimbingan.slot.students', $slot))->assertForbidden();
    }

    public function test_teacher_can_update_their_own_slot(): void
    {
        [$teacherUser, $teacher] = $this->makeAssignment();
        $period = PklPeriod::create(['kode' => 'PKL-2026', 'nama' => 'PKL 2026', 'status' => 'aktif']);
        $slot = BimbinganSlot::create([
            'pkl_period_id' => $period->id, 'pembimbing_id' => $teacher->id,
            'tanggal' => '2026-10-10', 'jam_mulai' => '09:00', 'jam_selesai' => '10:00',
            'kuota' => 2, 'status' => 'terbuka',
        ]);

        $response = $this->actingAs($teacherUser)->put(route('bimbingan.slot.update', $slot), [
            'tanggal' => '2026-10-11', 'jam_mulai' => '10:00', 'jam_selesai' => '11:00',
            'kuota' => 3, 'catatan' => 'Membawa laporan.',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bimbingan_slots', [
            'id' => $slot->id, 'tanggal' => '2026-10-11', 'jam_mulai' => '10:00',
            'jam_selesai' => '11:00', 'kuota' => 3, 'catatan' => 'Membawa laporan.',
        ]);
    }

    public function test_teacher_cannot_reduce_quota_below_active_bookings(): void
    {
        [$teacherUser, $teacher, $student] = $this->makeAssignment();
        $period = PklPeriod::create(['kode' => 'PKL-2026', 'nama' => 'PKL 2026', 'status' => 'aktif']);
        $slot = BimbinganSlot::create([
            'pkl_period_id' => $period->id, 'pembimbing_id' => $teacher->id,
            'tanggal' => '2026-10-10', 'jam_mulai' => '09:00', 'jam_selesai' => '10:00',
            'kuota' => 2, 'status' => 'terbuka',
        ]);
        BimbinganBooking::create([
            'bimbingan_slot_id' => $slot->id, 'siswa_id' => $student->id,
            'status' => 'terpilih', 'dibooking_at' => now(),
        ]);
        $secondStudent = Siswa::create([
            'nis' => 'NIS-2', 'nama_siswa' => 'Siswa Kedua',
            'kelas_id' => $student->kelas_id, 'status' => 'aktif',
        ]);
        BimbinganBooking::create([
            'bimbingan_slot_id' => $slot->id, 'siswa_id' => $secondStudent->id,
            'status' => 'selesai', 'dibooking_at' => now(),
        ]);

        $response = $this->actingAs($teacherUser)->put(route('bimbingan.slot.update', $slot), [
            'tanggal' => '2026-10-10', 'jam_mulai' => '09:00', 'jam_selesai' => '10:00', 'kuota' => 1,
        ]);

        $response->assertSessionHasErrors('kuota');
        $this->assertSame(2, $slot->fresh()->kuota);
    }

    public function test_teacher_cannot_update_another_teachers_slot(): void
    {
        [$teacherUser] = $this->makeAssignment();
        $otherTeacher = Pembimbing::create(['nama_pembimbing' => 'Guru Lain', 'jabatan_pembimbing' => 'Guru', 'nip_pembimbing' => '222']);
        $period = PklPeriod::create(['kode' => 'PKL-2026', 'nama' => 'PKL 2026', 'status' => 'aktif']);
        $slot = BimbinganSlot::create([
            'pkl_period_id' => $period->id, 'pembimbing_id' => $otherTeacher->id,
            'tanggal' => '2026-10-10', 'jam_mulai' => '09:00', 'jam_selesai' => '10:00',
            'kuota' => 2, 'status' => 'terbuka',
        ]);

        $this->actingAs($teacherUser)->put(route('bimbingan.slot.update', $slot), [
            'tanggal' => '2026-10-11', 'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'kuota' => 3,
        ])->assertForbidden();
    }

    private function makeAssignment(): array
    {
        $teacher = Pembimbing::create(['nama_pembimbing' => 'Guru Test', 'jabatan_pembimbing' => 'Guru', 'nip_pembimbing' => '111']);
        $jurusan = Jurusan::create(['nama_jurusan' => 'TKJ', 'kode_jurusan' => 'TKJ']);
        $kelas = Kelas::create(['nama_kelas' => 'X TKJ 1', 'jurusan_id' => $jurusan->id]);
        $student = Siswa::create(['nis' => 'NIS-1', 'nama_siswa' => 'Siswa Test', 'kelas_id' => $kelas->id, 'status' => 'aktif']);
        DB::table('pembimbing_siswa')->insert(['pembimbing_id' => $teacher->id, 'siswa_id' => $student->id, 'created_at' => now(), 'updated_at' => now()]);
        $teacherUser = User::create(['name' => 'Teacher', 'username' => $teacher->nip_pembimbing, 'email' => 'teacher@example.test', 'password' => 'password', 'role' => 'pembimbing']);

        return [$teacherUser, $teacher, $student];
    }
}
