<?php

namespace App\Services;

use App\Models\KriteriaSidang;
use Illuminate\Support\Collection;

class SidangAssessmentCalculator
{
    public function calculate(Collection $nilai): ?float
    {
        if ($nilai->isEmpty()) {
            return null;
        }

        $missingSnapshotIds = $nilai
            ->filter(fn ($item) => !isset($item->bobot_snapshot) || $item->bobot_snapshot === null)
            ->pluck('kriteria_sidang_id')
            ->unique();

        $criteria = $missingSnapshotIds->isEmpty()
            ? collect()
            : KriteriaSidang::whereIn('id', $missingSnapshotIds)->get()->keyBy('id');

        $totalWeight = 0;
        $weightedTotal = 0;

        foreach ($nilai as $item) {
            $weight = $this->weightFor($item, $criteria);
            if ($weight <= 0) {
                continue;
            }

            $weightedTotal += (float) $item->nilai * $weight;
            $totalWeight += $weight;
        }

        if ($totalWeight === 0) {
            return round((float) $nilai->avg('nilai'), 2);
        }

        return round($weightedTotal / $totalWeight, 2);
    }

    public function weightFor(object $item, Collection $criteria): int
    {
        if (isset($item->bobot_snapshot) && $item->bobot_snapshot !== null) {
            return (int) $item->bobot_snapshot;
        }

        return (int) optional($criteria->get($item->kriteria_sidang_id))->bobot;
    }

    public function criteriaNameFor(object $item, Collection $criteria): ?string
    {
        if (isset($item->nama_kriteria_snapshot) && $item->nama_kriteria_snapshot !== null) {
            return $item->nama_kriteria_snapshot;
        }

        return optional($criteria->get($item->kriteria_sidang_id))->nama_kriteria;
    }

    public function predicate(float $value): string
    {
        return match (true) {
            $value >= 86 => 'Baik Sekali (A)',
            $value >= 70 => 'Baik (B)',
            $value >= 60 => 'Cukup (C)',
            $value >= 50 => 'Kurang (D)',
            default => 'Kurang Sekali (E)',
        };
    }
}
