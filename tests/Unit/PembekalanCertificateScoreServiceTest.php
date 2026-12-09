<?php

namespace Tests\Unit;

use App\Services\PembekalanCertificateScoreService;
use PHPUnit\Framework\TestCase;

class PembekalanCertificateScoreServiceTest extends TestCase
{
    public function test_attendance_score_changes_when_one_session_is_updated(): void
    {
        $service = new PembekalanCertificateScoreService();

        $before = $service->attendanceSummary(collect([
            (object) ['status' => 'hadir'],
            (object) ['status' => 'alpa'],
        ]));
        $after = $service->attendanceSummary(collect([
            (object) ['status' => 'hadir'],
            (object) ['status' => 'hadir'],
        ]));

        $this->assertSame(50, $before['score']);
        $this->assertSame(100, $after['score']);
    }

    public function test_task_average_uses_current_non_empty_scores(): void
    {
        $service = new PembekalanCertificateScoreService();

        $this->assertSame(85.0, $service->taskAverage(collect([80, 90, null])));
        $this->assertSame(95.0, $service->taskAverage(collect([100, 90, null])));
    }
}
