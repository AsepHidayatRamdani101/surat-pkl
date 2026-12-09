<?php

namespace App\Services;

use App\Models\JadwalSidang;
use App\Models\PklPeriod;
use App\Models\RuanganSidang;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SidangScheduleService
{
    public function save(array $data, int $pembimbingId, int $actorId, ?int $scheduleId = null): JadwalSidang
    {
        return DB::transaction(function () use ($data, $pembimbingId, $actorId, $scheduleId) {
            $period = PklPeriod::where('status', 'aktif')->orderByDesc('mulai')->lockForUpdate()->firstOrFail();
            $room = RuanganSidang::whereKey($data['ruangan_sidang_id'])->lockForUpdate()->firstOrFail();
            $start = Carbon::parse($data['tanggal'] . ' ' . $data['jam_mulai']);
            $end = $start->copy()->addMinutes(JadwalSidang::DURASI_SIDANG_MENIT);
            if ($end->format('Y-m-d') !== $start->format('Y-m-d')) throw ValidationException::withMessages(['jam_mulai' => 'Jadwal sidang harus selesai pada hari yang sama.']);
            $this->assertWorkHours($start, $end);

            $existing = JadwalSidang::where('pkl_period_id', $period->id)->where('jenis', 'sidang')->where('status', '!=', 'dibatalkan')->whereDate('tanggal', $start->toDateString())
                ->where(function ($q) use ($pembimbingId, $room, $data) { $q->where('pembimbing_id', $pembimbingId)->orWhere('ruangan_sidang_id', $room->id)->orWhere('siswa_id', $data['siswa_id']); })
                ->when($scheduleId, fn ($q) => $q->where('id', '!=', $scheduleId))->lockForUpdate()->get();
            foreach ($existing as $row) {
                $rowStart = Carbon::parse($start->toDateString() . ' ' . $row->jam_mulai);
                $rowEnd = Carbon::parse($start->toDateString() . ' ' . $row->jam_selesai)
                    ->addMinutes((int) $row->jeda_menit);
                $endWithTransition = $end->copy()->addMinutes(JadwalSidang::ISTIRAHAT_SIDANG_MENIT);
                if ($rowStart->lt($endWithTransition) && $rowEnd->gt($start)) {
                    $owner = (int) $row->ruangan_sidang_id === (int) $room->id ? 'Ruangan' : ((int) $row->pembimbing_id === $pembimbingId ? 'Guru pembimbing' : 'Siswa');
                    throw ValidationException::withMessages(['jam_mulai' => $owner . ' sudah memiliki jadwal pada ' . $rowStart->format('H:i') . '–' . $rowEnd->format('H:i') . '.']);
                }
            }

            $schedule = $scheduleId ? JadwalSidang::whereKey($scheduleId)->lockForUpdate()->firstOrFail() : new JadwalSidang();
            if ($schedule->exists && $schedule->status === 'dibatalkan') throw ValidationException::withMessages(['jadwal' => 'Jadwal yang dibatalkan tidak dapat diubah.']);
            $schedule->fill(['pkl_period_id' => $period->id, 'siswa_id' => $data['siswa_id'], 'pembimbing_id' => $pembimbingId, 'ruangan_sidang_id' => $room->id, 'jenis' => 'sidang', 'tanggal' => $start->toDateString(), 'jam_mulai' => $start->format('H:i'), 'jam_selesai' => $end->format('H:i'), 'jeda_menit' => JadwalSidang::ISTIRAHAT_SIDANG_MENIT, 'terkunci' => true, 'status' => 'terjadwal', 'active_slot_key' => implode('|', [$period->id, $room->id, $start->format('Y-m-d'), $start->format('H:i')]), 'catatan' => $data['catatan'] ?? null, 'dibuat_oleh' => $schedule->dibuat_oleh ?: $actorId]);
            $schedule->save();
            return $schedule;
        });
    }

    public function cancel(JadwalSidang $schedule, int $actorId, string $reason): void
    {
        DB::transaction(function () use ($schedule, $actorId, $reason) {
            $schedule = JadwalSidang::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            if ($schedule->status === 'dibatalkan') return;
            $schedule->update(['status' => 'dibatalkan', 'terkunci' => false, 'active_slot_key' => null, 'dibatalkan_at' => now(), 'dibatalkan_oleh' => $actorId, 'alasan_pembatalan' => $reason]);
        });
    }

    private function assertWorkHours(Carbon $start, Carbon $end): void
    {
        if ($start->format('H:i') < '06:30' || $end->format('H:i') > '15:00') throw ValidationException::withMessages(['jam_mulai' => 'Jadwal sidang harus berada dalam jam kerja 06:30–15:00.']);
    }
}
