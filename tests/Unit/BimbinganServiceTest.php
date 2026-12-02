<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class BimbinganServiceTest extends TestCase
{
    public function test_interval_overlap_rule_detects_intersection_but_allows_adjacent_slots(): void
    {
        $overlaps = static fn (string $existingStart, string $existingEnd, string $requestedStart, string $requestedEnd): bool =>
            $existingStart < $requestedEnd && $existingEnd > $requestedStart;

        $this->assertTrue($overlaps('09:00', '10:00', '09:30', '10:30'));
        $this->assertTrue($overlaps('09:00', '10:00', '08:30', '09:30'));
        $this->assertFalse($overlaps('09:00', '10:00', '10:00', '11:00'));
    }
}
