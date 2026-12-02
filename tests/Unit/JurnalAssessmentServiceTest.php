<?php

namespace Tests\Unit;

use App\Services\JurnalAssessmentService;
use PHPUnit\Framework\TestCase;

class JurnalAssessmentServiceTest extends TestCase
{
    public function test_average_is_null_when_all_months_are_empty(): void
    {
        $this->assertNull((new JurnalAssessmentService())->average([
            (object) ['nilai' => null], (object) ['nilai' => null], (object) ['nilai' => null],
        ]));
    }

    public function test_average_ignores_unentered_months_without_turning_them_into_zero(): void
    {
        $this->assertSame(80.0, (new JurnalAssessmentService())->average([
            (object) ['nilai' => 80], (object) ['nilai' => null], (object) ['nilai' => null],
        ]));
    }
}
