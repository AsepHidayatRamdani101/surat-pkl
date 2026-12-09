<?php

namespace App\Services;

use App\Models\BimbinganBooking;
use App\Models\BimbinganChecklist;
use App\Models\BimbinganLog;
use App\Models\BimbinganSlot;
use App\Models\PklPeriod;
use App\Models\Siswa;
use App\Models\Pembimbing;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BimbinganService
{
    public const CHECKLIST_ITEMS = [
        1 => 'Identitas siswa dan perusahaan sudah benar',
        2 => 'Resume September sudah lengkap',
        3 => 'Resume Oktober sudah lengkap',
        4 => 'Resume November sudah lengkap',
        5 => 'Dokumentasi kegiatan tersedia dan relevan',
        6 => 'STAR September sudah diperiksa',
        7 => 'STAR Oktober sudah diperiksa',
        8 => 'STAR November sudah diperiksa',
        9 => 'Rekapitulasi kegiatan sudah dibuat',
        10 => 'Hard skills dan soft skills sudah dijelaskan',
        11 => 'Kesimpulan dan evaluasi diri sudah dibuat',
        12 => 'Siswa sudah melakukan simulasi presentasi',
    ];

    public function checklistFor(Siswa $siswa, PklPeriod $period, int $pembimbingId): BimbinganChecklist
    {
        return BimbinganChecklist::firstOrCreate(
            ['pkl_period_id' => $period->id, 'siswa_id' => $siswa->id],
            ['pembimbing_id' => $pembimbingId, 'items' => array_fill_keys(array_keys(self::CHECKLIST_ITEMS), false)]
        );
    }

    public function saveChecklist(Siswa $siswa, PklPeriod $period, int $pembimbingId, array $checked, int $actorId): BimbinganChecklist
    {
        abort_unless($this->teacherOwnsStudent($pembimbingId, (int) $siswa->id), 403);
        $items = array_fill_keys(array_keys(self::CHECKLIST_ITEMS), false);
        foreach ($checked as $item) {
            if (array_key_exists((int) $item, self::CHECKLIST_ITEMS)) $items[(int) $item] = true;
        }

        return BimbinganChecklist::updateOrCreate(
            ['pkl_period_id' => $period->id, 'siswa_id' => $siswa->id],
            ['pembimbing_id' => $pembimbingId, 'items' => $items, 'diperbarui_oleh' => $actorId]
        );
    }
    public function book(BimbinganSlot $slot, Siswa $siswa): BimbinganBooking
    {
        return DB::transaction(function () use ($slot, $siswa) {
            $slot = BimbinganSlot::query()->whereKey($slot->id)->lockForUpdate()->firstOrFail();

            if ($slot->status !== 'terbuka') {
                throw ValidationException::withMessages(['slot' => 'Jadwal bimbingan tidak sedang terbuka.']);
            }

            if (!$this->teacherOwnsStudent((int) $slot->pembimbing_id, (int) $siswa->id)) {
                throw ValidationException::withMessages(['slot' => 'Jadwal ini bukan milik guru pembimbing Anda.']);
            }

            $activeBookings = $slot->bookings()->whereIn('status', ['terpilih', 'selesai'])->lockForUpdate()->count();
            if ($activeBookings >= $slot->kuota) {
                throw ValidationException::withMessages(['slot' => 'Kuota jadwal bimbingan sudah penuh.']);
            }

            $booking = $slot->bookings()
                ->where('siswa_id', $siswa->id)
                ->lockForUpdate()
                ->first();
            if ($booking && in_array($booking->status, ['terpilih', 'selesai'], true)) {
                throw ValidationException::withMessages(['slot' => 'Anda sudah terdaftar pada jadwal ini.']);
            }

            $overlap = $this->studentOverlap($slot, $siswa->id);
            if ($overlap) {
                throw ValidationException::withMessages([
                    'slot' => 'Jadwal bertabrakan dengan bimbingan Anda pada '
                        . Carbon::parse($overlap->jam_mulai)->format('H:i') . '–'
                        . Carbon::parse($overlap->jam_selesai)->format('H:i') . '.',
                ]);
            }

            if ($booking) {
                $booking->update([
                    'status' => 'terpilih',
                    'dibooking_at' => now(),
                    'dibatalkan_at' => null,
                    'dibatalkan_oleh' => null,
                    'alasan_pembatalan' => null,
                ]);
            } else {
                $booking = $slot->bookings()->create([
                    'siswa_id' => $siswa->id,
                    'status' => 'terpilih',
                    'dibooking_at' => now(),
                ]);
            }

            $newCount = $activeBookings + 1;
            if ($newCount >= $slot->kuota) {
                $slot->update(['status' => 'penuh']);
            }

            return $booking;
        });
    }

    public function cancelBooking(BimbinganBooking $booking, string $actorRole, int $actorId): BimbinganBooking
    {
        return DB::transaction(function () use ($booking, $actorRole, $actorId) {
            $booking = BimbinganBooking::query()
                ->with('slot')
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(!in_array($booking->status, ['terpilih'], true), 422, 'Pendaftaran bimbingan ini sudah tidak aktif.');

            if ($actorRole === 'pembimbing') {
                abort_unless((int) $booking->slot->pembimbing_id === $actorId, 403, 'Jadwal ini bukan milik Anda.');
            } else {
                abort_unless((int) $booking->siswa_id === $actorId, 403, 'Anda hanya dapat membatalkan pendaftaran sendiri.');
            }

            $booking->update([
                'status' => 'dibatalkan',
                'dibatalkan_at' => now(),
                'dibatalkan_oleh' => auth()->id(),
                'alasan_pembatalan' => $actorRole === 'pembimbing'
                    ? 'Dikeluarkan oleh guru pembimbing.'
                    : 'Dibatalkan oleh siswa.',
            ]);

            $slot = BimbinganSlot::query()->whereKey($booking->bimbingan_slot_id)->lockForUpdate()->firstOrFail();
            $activeCount = $slot->bookings()->whereIn('status', ['terpilih', 'selesai'])->count();
            $slot->update(['status' => $activeCount >= $slot->kuota ? 'penuh' : 'terbuka']);

            return $booking;
        });
    }

    public function studentOverlap(BimbinganSlot $slot, int $siswaId): ?BimbinganSlot
    {
        return BimbinganSlot::query()
            ->where('pkl_period_id', $slot->pkl_period_id)
            ->whereDate('tanggal', $slot->tanggal)
            ->whereHas('bookings', function ($query) use ($siswaId) {
                $query->where('siswa_id', $siswaId)->whereIn('status', ['terpilih', 'selesai']);
            })
            ->where('jam_mulai', '<', $slot->jam_selesai)
            ->where('jam_selesai', '>', $slot->jam_mulai)
            ->first();
    }

    public function createLog(BimbinganBooking $booking, array $data, int $pembimbingId): BimbinganLog
    {
        return DB::transaction(function () use ($booking, $data, $pembimbingId) {
            $booking = BimbinganBooking::query()
                ->with('slot')
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless((int) $booking->slot->pembimbing_id === $pembimbingId, 403);
            // Serialisasi penyimpanan per siswa mencegah dua request bersamaan
            // membuat nomor pertemuan yang sama.
            Siswa::query()->whereKey($booking->siswa_id)->lockForUpdate()->firstOrFail();
            // Satu siswa hanya memiliki satu catatan utama dalam periode PKL.
            // Pada bimbingan berikutnya, perbarui catatan pertama tersebut
            // agar tidak mencoba membuat nomor pertemuan duplikat.
            $existingLog = $booking->logs()->latest('id')->lockForUpdate()->first()
                ?: BimbinganLog::query()
                    ->where('siswa_id', $booking->siswa_id)
                    ->where('pkl_period_id', $booking->slot->pkl_period_id)
                    ->orderBy('nomor_pertemuan')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();
            $status = $data['status'] ?? 'draft';

            if ($existingLog) {
                $existingLog->update([
                    'tanggal' => $data['tanggal'] ?? $booking->slot->tanggal,
                    'jam_mulai' => $data['jam_mulai'] ?? $booking->slot->jam_mulai,
                    'jam_selesai' => $data['jam_selesai'] ?? $booking->slot->jam_selesai,
                    'materi' => $data['materi'],
                    'hasil_konsultasi' => $data['hasil_konsultasi'] ?? null,
                    'catatan_pembimbing' => $data['catatan_pembimbing'] ?? null,
                    'tindak_lanjut' => $data['tindak_lanjut'] ?? null,
                    'status' => $status,
                    'dipublikasikan_at' => $status === 'selesai' ? now() : null,
                ]);
                if ($status === 'selesai') {
                    $booking->update(['status' => 'selesai']);
                }

                return $existingLog->fresh();
            }

            $lastNumber = BimbinganLog::query()
                ->where('siswa_id', $booking->siswa_id)
                ->where('pkl_period_id', $booking->slot->pkl_period_id)
                ->lockForUpdate()
                ->max('nomor_pertemuan');

            $log = BimbinganLog::create([
                'bimbingan_booking_id' => $booking->id,
                'pkl_period_id' => $booking->slot->pkl_period_id,
                'siswa_id' => $booking->siswa_id,
                'pembimbing_id' => $pembimbingId,
                'nomor_pertemuan' => ((int) $lastNumber) + 1,
                'tanggal' => $data['tanggal'] ?? $booking->slot->tanggal,
                'jam_mulai' => $data['jam_mulai'] ?? $booking->slot->jam_mulai,
                'jam_selesai' => $data['jam_selesai'] ?? $booking->slot->jam_selesai,
                'materi' => $data['materi'],
                'hasil_konsultasi' => $data['hasil_konsultasi'] ?? null,
                'catatan_pembimbing' => $data['catatan_pembimbing'] ?? null,
                'tindak_lanjut' => $data['tindak_lanjut'] ?? null,
                'status' => $status,
                'dipublikasikan_at' => $status === 'selesai' ? now() : null,
            ]);
            if ($status === 'selesai') {
                $booking->update(['status' => 'selesai']);
            }

            return $log;
        });
    }

    public function activePeriod(): PklPeriod
    {
        return PklPeriod::query()->where('status', 'aktif')->orderByDesc('mulai')->firstOrFail();
    }

    private function teacherOwnsStudent(int $pembimbingId, int $siswaId): bool
    {
        return Siswa::query()->whereKey($siswaId)->where(function ($query) use ($pembimbingId) {
            $query->whereHas('pembimbingBimbingan', fn ($q) => $q->whereKey($pembimbingId))
                ->orWhereHas('kelompokBimbingan', function ($q) use ($pembimbingId) {
                    $q->where('kelompok_bimbingan.pembimbing_id', $pembimbingId)
                        ->orWhereHas('pembimbings', fn ($q) => $q->whereKey($pembimbingId));
                });
        })->exists();
    }
}
