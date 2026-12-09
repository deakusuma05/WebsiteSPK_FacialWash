<?php

namespace Tests\Unit;

use App\Services\AhpService;
use App\Services\SawService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SawServiceUnitTest extends TestCase
{
    private SawService $sawService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sawService = new SawService(new AhpService());
    }

    public function test_rejects_missing_or_inconsistent_ahp_result_and_invalid_weight_sum(): void
    {
        try {
            $this->sawService->assertValidAhpResultForSaw(null);
            $this->fail('Expected exception when AHP result is null.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('belum tersedia', $e->getMessage());
        }

        try {
            $this->sawService->assertValidAhpResultForSaw([
                'is_consistent' => false,
                'cr' => 0.15,
                'weights' => [0.2, 0.2, 0.2, 0.2, 0.2],
            ]);
            $this->fail('Expected exception when CR > 0.10.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('belum konsisten', $e->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->sawService->validateWeightsByCode([
            'C1' => 0.5,
            'C2' => 0.5,
            'C3' => 0.5,
            'C4' => 0.0,
            'C5' => 0.0,
        ]);
    }
}
