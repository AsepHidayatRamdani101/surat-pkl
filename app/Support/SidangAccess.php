<?php

namespace App\Support;

use App\Models\Siswa;

class SidangAccess
{
    public static function pembimbingCanAccessSiswa(int $pembimbingId, int $siswaId): bool
    {
        return Siswa::query()
            ->whereKey($siswaId)
            ->where(function ($query) use ($pembimbingId) {
                $query->whereHas('pembimbingBimbingan', fn ($q) => $q->whereKey($pembimbingId))
                    ->orWhereHas('kelompokBimbingan', function ($q) use ($pembimbingId) {
                        $q->where('kelompok_bimbingan.pembimbing_id', $pembimbingId)
                            ->orWhereHas('pembimbings', fn ($q) => $q->whereKey($pembimbingId));
                    })
                    ->orWhereHas('jadwalSidangPembimbing', fn ($q) => $q->where('pembimbing_id', $pembimbingId));
            })
            ->exists();
    }
}
