<?php

namespace Tests\Unit;

use App\Services\AhpService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class IndividualAhpServiceTest extends TestCase
{
    private AhpService $ahpService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ahpService = new AhpService();
    }

    public function test_returns_exact_five_approved_criteria_and_ten_unique_pairs(): void
    {
        $criteria = $this->ahpService->getIndividualCriteria();
        $this->assertCount(5, $criteria);
        $this->assertSame([
            ['C1', 'Kesesuaian Jenis Kulit'],
            ['C2', 'Harga'],
            ['C3', 'Kandungan Bahan Aktif'],
            ['C4', 'Popularitas Merek'],
            ['C5', 'Tekstur'],
        ], array_map(fn ($c) => [$c['code'], $c['name']], $criteria));

        $pairs = $this->ahpService->getIndividualPairDefinitions();
        $this->assertCount(10, $pairs);
        $this->assertSame([
            'C1_C2', 'C1_C3', 'C1_C4', 'C1_C5',
            'C2_C3', 'C2_C4', 'C2_C5',
            'C3_C4', 'C3_C5',
            'C4_C5',
        ], array_column($pairs, 'key'));

        $scales = $this->ahpService->getSaatyScales();
        $this->assertCount(9, $scales);
        $this->assertSame('Sama penting', $scales[1]);
        $this->assertSame('Mutlak lebih penting', $scales[9]);
    }

    public function test_calculates_individual_ahp_consistently_with_full_precision(): void
    {
        // Consistent comparison where C1 > C2 (3), C1 > C3 (5), C1 > C4 (7), C1 > C5 (9), etc.
        $submitted = [
            'C1_C2' => ['selected_side' => 'left', 'scale' => 3],
            'C1_C3' => ['selected_side' => 'left', 'scale' => 5],
            'C1_C4' => ['selected_side' => 'left', 'scale' => 7],
            'C1_C5' => ['selected_side' => 'left', 'scale' => 9],
            'C2_C3' => ['selected_side' => 'left', 'scale' => 3],
            'C2_C4' => ['selected_side' => 'left', 'scale' => 5],
            'C2_C5' => ['selected_side' => 'left', 'scale' => 7],
            'C3_C4' => ['selected_side' => 'left', 'scale' => 3],
            'C3_C5' => ['selected_side' => 'left', 'scale' => 5],
            'C4_C5' => ['selected_side' => 'left', 'scale' => 3],
        ];

        $result = $this->ahpService->calculateIndividualAhp($submitted);

        $this->assertTrue($result['is_consistent']);
        $this->assertTrue($result['can_proceed_to_saw']);
        $this->assertLessThanOrEqual(0.10, $result['cr']);
        $this->assertEqualsWithDelta(1.12, $result['ri'], 1e-12);
        $this->assertEqualsWithDelta(1.0, $result['weight_sum'], 1e-10);
        $this->assertEqualsWithDelta(($result['lambda_max'] - 5) / 4, $result['ci'], 1e-12);
        $this->assertEqualsWithDelta($result['ci'] / 1.12, $result['cr'], 1e-12);

        // Verify matrix diagonal = 1 and C1 vs C2 = 3 => C2 vs C1 = 1/3
        $this->assertSame(1.0, $result['matrix'][0][0]);
        $this->assertSame(3.0, $result['matrix'][0][1]);
        $this->assertEqualsWithDelta(1 / 3, $result['matrix'][1][0], 1e-12);

        // Verify priority order: C1 > C2 > C3 > C4 > C5
        $ranks = array_column($result['criteria'], 'rank_order', 'code');
        $this->assertSame(['C1' => 1, 'C2' => 2, 'C3' => 3, 'C4' => 4, 'C5' => 5], $ranks);
    }

    public function test_blocks_saw_readiness_when_cr_exceeds_0_10_and_rejects_missing_pairs(): void
    {
        $inconsistent = [
            'C1_C2' => ['selected_side' => 'left', 'scale' => 9],
            'C1_C3' => ['selected_side' => 'right', 'scale' => 9],
            'C1_C4' => ['selected_side' => 'equal', 'scale' => 1],
            'C1_C5' => ['selected_side' => 'equal', 'scale' => 1],
            'C2_C3' => ['selected_side' => 'left', 'scale' => 9],
            'C2_C4' => ['selected_side' => 'equal', 'scale' => 1],
            'C2_C5' => ['selected_side' => 'equal', 'scale' => 1],
            'C3_C4' => ['selected_side' => 'equal', 'scale' => 1],
            'C3_C5' => ['selected_side' => 'equal', 'scale' => 1],
            'C4_C5' => ['selected_side' => 'equal', 'scale' => 1],
        ];

        $result = $this->ahpService->calculateIndividualAhp($inconsistent);
        $this->assertFalse($result['is_consistent']);
        $this->assertFalse($result['can_proceed_to_saw']);
        $this->assertGreaterThan(0.10, $result['cr']);

        $this->expectException(InvalidArgumentException::class);
        $this->ahpService->calculateIndividualAhp(['C1_C2' => ['selected_side' => 'equal', 'scale' => 1]]);
    }
}
