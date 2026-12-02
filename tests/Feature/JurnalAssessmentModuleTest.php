<?php

namespace Tests\Feature;

use Tests\TestCase;

class JurnalAssessmentModuleTest extends TestCase
{
    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) $this->markTestSkipped('pdo_sqlite tidak tersedia pada environment ini.');
        parent::setUp();
    }

    public function test_jurnal_routes_are_available(): void
    {
        $this->get(route('jurnal.index'))->assertRedirect();
    }
}
