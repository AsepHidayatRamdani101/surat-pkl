<?php

namespace Tests\Unit;

use App\Services\GradingConfigurationService;
use PHPUnit\Framework\TestCase;

class GradingConfigurationServiceTest extends TestCase
{
    public function test_weights_summing_to_one_hundred_are_valid(): void
    {
        $service = new GradingConfigurationService();

        $this->assertSame([], $service->validateWeights(60, 40));
        $this->assertSame([], $service->validateWeights(33.33, 66.67));
    }

    public function test_weights_not_summing_to_one_hundred_are_rejected(): void
    {
        $service = new GradingConfigurationService();

        $errors = $service->validateWeights(60, 30);

        $this->assertArrayHasKey('bobot_jurnal', $errors);
    }

    public function test_negative_or_over_one_hundred_weight_is_rejected(): void
    {
        $service = new GradingConfigurationService();

        $errors = $service->validateWeights(-10, 110);

        $this->assertArrayHasKey('bobot_jurnal', $errors);
    }

    public function test_weights_over_one_hundred_total_is_rejected(): void
    {
        $service = new GradingConfigurationService();

        $errors = $service->validateWeights(70, 70);

        $this->assertArrayHasKey('bobot_jurnal', $errors);
    }

    public function test_decimal_weights_within_rounding_tolerance_are_accepted(): void
    {
        $service = new GradingConfigurationService();

        // 50 + 49.995 = 99.995, well within the 0.01 rounding tolerance.
        $this->assertSame([], $service->validateWeights(50, 49.995));
    }
}
