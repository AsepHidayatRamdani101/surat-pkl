<?php

namespace Tests\Unit;

use App\Services\SidangAssessmentCalculator;
use PHPUnit\Framework\TestCase;

class SidangAssessmentCalculatorTest extends TestCase
{
    public function test_it_calculates_weighted_score_from_snapshots(): void
    {
        $calculator = new SidangAssessmentCalculator();
        $nilai = collect([
            (object) ['kriteria_sidang_id' => 1, 'nilai' => 80, 'bobot_snapshot' => 40],
            (object) ['kriteria_sidang_id' => 2, 'nilai' => 90, 'bobot_snapshot' => 60],
        ]);

        $this->assertSame(86.0, $calculator->calculate($nilai));
    }

    public function test_it_uses_average_when_all_weights_are_zero(): void
    {
        $calculator = new SidangAssessmentCalculator();
        $nilai = collect([
            (object) ['kriteria_sidang_id' => 1, 'nilai' => 80, 'bobot_snapshot' => 0],
            (object) ['kriteria_sidang_id' => 2, 'nilai' => 90, 'bobot_snapshot' => 0],
        ]);

        $this->assertSame(85.0, $calculator->calculate($nilai));
    }

    public function test_it_returns_expected_predicates(): void
    {
        $calculator = new SidangAssessmentCalculator();

        $this->assertSame('Baik Sekali (A)', $calculator->predicate(86));
        $this->assertSame('Baik (B)', $calculator->predicate(85));
        $this->assertSame('Cukup (C)', $calculator->predicate(69));
        $this->assertSame('Kurang (D)', $calculator->predicate(59));
        $this->assertSame('Kurang Sekali (E)', $calculator->predicate(49));
    }
}
