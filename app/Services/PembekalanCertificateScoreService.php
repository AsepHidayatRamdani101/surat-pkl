<?php

namespace App\Services;

use Illuminate\Support\Collection;

class PembekalanCertificateScoreService
{
    public function attendanceSummary(Collection $records): array
    {
        $total = $records->count();
        $present = $records->where('status', 'hadir')->count();

        return [
            'total' => $total,
            'present' => $present,
            'score' => $total > 0 ? (int) round(($present / $total) * 100) : 0,
        ];
    }

    public function taskAverage(Collection $scores): ?float
    {
        $values = $scores
            ->filter(fn ($score) => $score !== null && $score !== '')
            ->map(fn ($score) => (float) $score);

        return $values->isEmpty() ? null : round($values->avg(), 2);
    }
}
