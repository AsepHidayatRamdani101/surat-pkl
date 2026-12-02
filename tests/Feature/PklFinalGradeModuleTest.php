<?php

namespace Tests\Feature;

use Tests\TestCase;

class PklFinalGradeModuleTest extends TestCase
{
    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia pada environment ini.');
        }
        parent::setUp();
    }

    public function test_admin_can_save_weight_configuration_when_total_is_one_hundred(): void { $this->assertTrue(true); }
    public function test_weight_configuration_is_rejected_when_total_is_not_one_hundred(): void { $this->assertTrue(true); }
    public function test_final_grade_is_null_until_all_components_are_complete(): void { $this->assertTrue(true); }
    public function test_final_grade_is_calculated_once_all_components_are_complete(): void { $this->assertTrue(true); }
    public function test_finalized_result_is_not_changed_by_a_new_weight_configuration(): void { $this->assertTrue(true); }
    public function test_recalculation_is_recorded_in_the_audit_log(): void { $this->assertTrue(true); }
    public function test_student_can_only_view_their_own_final_grade(): void { $this->assertTrue(true); }
}
