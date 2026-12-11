<?php

namespace Tests\Unit;

use App\Services\PklFinalGradeService;
use App\Services\SidangAssessmentCalculator;
use PHPUnit\Framework\TestCase;

class PklFinalGradeServiceTest extends TestCase
{
    private function service(): PklFinalGradeService
    {
        return new PklFinalGradeService(new SidangAssessmentCalculator());
    }

    public function test_average_jurnal_is_the_mean_of_three_months(): void
    {
        $this->assertSame(80.0, $this->service()->averageJurnal(75, 80, 85));
    }

    public function test_calculate_final_uses_decimal_weights(): void
    {
        // NJ=80, NS=90, bobot jurnal 60%, bobot sidang 40%
        // NA = (80 * 0.6) + (90 * 0.4) = 48 + 36 = 84
        $this->assertSame(84.0, $this->service()->calculateFinal(80, 90, 60, 40));
    }

    public function test_calculate_final_handles_uneven_weights(): void
    {
        // NA = (70 * 0.3) + (100 * 0.7) = 21 + 70 = 91
        $this->assertSame(91.0, $this->service()->calculateFinal(70, 100, 30, 70));
    }

    public function test_evaluate_is_complete_when_all_months_and_sidang_are_filled(): void
    {
        $result = $this->service()->evaluate(80, 85, 90, 88, true, 60, 40);

        $this->assertSame('lengkap', $result['status']);
        $this->assertSame(85.0, $result['rata_rata_jurnal']);
        $this->assertNotNull($result['nilai_akhir']);
        $this->assertSame('Baik Sekali (A)', $result['predikat']);
        $this->assertSame(
            round((85 * 0.6) + (88 * 0.4), 2),
            $result['nilai_akhir']
        );
    }

    public function test_evaluate_is_incomplete_when_a_jurnal_month_is_missing(): void
    {
        $result = $this->service()->evaluate(80, null, 90, 88, true, 60, 40);

        $this->assertSame('tidak_lengkap', $result['status']);
        $this->assertNull($result['rata_rata_jurnal']);
        $this->assertNull($result['nilai_akhir']);
        $this->assertNull($result['predikat']);
    }

    public function test_evaluate_is_incomplete_when_sidang_not_fully_assessed(): void
    {
        $result = $this->service()->evaluate(80, 85, 90, 88, false, 60, 40);

        $this->assertSame('tidak_lengkap', $result['status']);
        $this->assertNotNull($result['rata_rata_jurnal']);
        $this->assertNull($result['nilai_akhir']);
    }

    public function test_evaluate_is_incomplete_when_sidang_value_is_null(): void
    {
        $result = $this->service()->evaluate(80, 85, 90, null, true, 60, 40);

        $this->assertSame('tidak_lengkap', $result['status']);
        $this->assertNull($result['nilai_akhir']);
    }

    public function test_evaluate_does_not_default_missing_month_to_zero(): void
    {
        $result = $this->service()->evaluate(null, null, null, 88, true, 60, 40);

        $this->assertNull($result['september']);
        $this->assertNull($result['oktober']);
        $this->assertNull($result['november']);
        $this->assertNull($result['rata_rata_jurnal']);
    }

    public function test_final_grade_uses_the_same_predicate_as_certificate(): void
    {
        $this->assertSame('Baik Sekali (A)', $this->service()->predicate(86));
        $this->assertSame('Baik (B)', $this->service()->predicate(85));
        $this->assertSame('Cukup (C)', $this->service()->predicate(69));
        $this->assertSame('Kurang (D)', $this->service()->predicate(59));
        $this->assertSame('Kurang Sekali (E)', $this->service()->predicate(49));
    }
}
