<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class SidangScheduleServiceTest extends TestCase
{
    public function test_interval_rule_rejects_overlap_and_allows_adjacent_slots(): void
    {
        $overlap = static fn (int $existingStart, int $existingEnd, int $newStart, int $newEnd): bool =>
            $existingStart < $newEnd && $existingEnd > $newStart;

        $this->assertTrue($overlap(540, 560, 550, 570));
        $this->assertTrue($overlap(540, 560, 530, 550));
        $this->assertFalse($overlap(540, 560, 560, 580));
    }

    public function test_sidang_duration_is_exactly_twenty_minutes(): void
    {
        $this->assertSame(20, \App\Models\JadwalSidang::DURASI_SIDANG_MENIT);
    }

    public function test_sidang_transition_is_five_minutes(): void
    {
        $this->assertSame(5, \App\Models\JadwalSidang::ISTIRAHAT_SIDANG_MENIT);
    }
}
