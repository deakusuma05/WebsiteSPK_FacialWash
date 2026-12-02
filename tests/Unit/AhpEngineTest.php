<?php

namespace Tests\Unit;

use App\Services\AhpAggregationService;
use App\Services\AhpService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AhpEngineTest extends TestCase
{
    private AhpService $ahpService;
    private AhpAggregationService $aggregationService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ahpService = new AhpService();
        $this->aggregationService = new AhpAggregationService($this->ahpService);
    }

    public function test_builds_reciprocal_matrix_with_unit_diagonal_from_10_pairs(): void
    {
        $codes = ['C1', 'C2', 'C3', 'C4', 'C5'];
        $pairs = [
            ['left' => 'C1', 'right' => 'C2', 'selected_side' => 'right', 'scale' => 3],
            ['left' => 'C1', 'right' => 'C3', 'selected_side' => 'right', 'scale' => 2],
            ['left' => 'C1', 'right' => 'C4', 'selected_side' => 'right', 'scale' => 4],
            ['left' => 'C1', 'right' => 'C5', 'selected_side' => 'left',  'scale' => 2],
            ['left' => 'C2', 'right' => 'C3', 'selected_side' => 'left',  'scale' => 2],
            ['left' => 'C2', 'right' => 'C4', 'selected_side' => 'right', 'scale' => 2],
            ['left' => 'C2', 'right' => 'C5', 'selected_side' => 'left',  'scale' => 4],
            ['left' => 'C3', 'right' => 'C4', 'selected_side' => 'right', 'scale' => 3],
            ['left' => 'C3', 'right' => 'C5', 'selected_side' => 'left',  'scale' => 3],
            ['left' => 'C4', 'right' => 'C5', 'selected_side' => 'left',  'scale' => 5],
        ];

        $matrix = $this->ahpService->buildMatrixFromQuestionnairePairs($codes, $pairs);

        for ($i = 0; $i < 5; $i++) {
            $this->assertEqualsWithDelta(1.0, $matrix[$i][$i], 1e-12);
            for ($j = 0; $j < 5; $j++) {
                $this->assertEqualsWithDelta(1.0, $matrix[$i][$j] * $matrix[$j][$i], 1e-12);
            }
        }

        $res = $this->ahpService->calculateMatrix($matrix, $codes);
        $this->assertEqualsWithDelta(1.0, $res['weight_sum'], 1e-12);
        $this->assertTrue($res['is_consistent']);

        // Section P Benchmark N1
        $expectedN1 = [0.09857277289, 0.2617879881, 0.1610504070, 0.4162124455, 0.06237638655];
        foreach ($expectedN1 as $idx => $w) {
            $this->assertEqualsWithDelta($w, $res['weights'][$idx], 1e-8);
        }
        $this->assertEqualsWithDelta(0.0152507193, $res['cr'], 1e-8);
    }

    public function test_matches_n2_and_aij_combined_benchmarks_within_1e_minus_8(): void
    {
        $codes = ['C1', 'C2', 'C3', 'C4', 'C5'];

        $matN1 = [
            [1.0, 1 / 3, 1 / 2, 1 / 4, 2.0],
            [3.0, 1.0,   2.0,   1 / 2, 4.0],
            [2.0, 1 / 2, 1.0,   1 / 3, 3.0],
            [4.0, 2.0,   3.0,   1.0,   5.0],
            [1 / 2, 1 / 4, 1 / 3, 1 / 5, 1.0],
        ];

        $matN2 = [
            [1.0, 1 / 2, 1 / 4, 1 / 2, 2.0],
            [2.0, 1.0,   2.0,   1 / 2, 4.0],
            [4.0, 1 / 2, 1.0,   1 / 3, 3.0],
            [2.0, 2.0,   3.0,   1.0,   5.0],
            [1 / 2, 1 / 4, 1 / 3, 1 / 5, 1.0],
        ];

        $resN2 = $this->ahpService->calculateMatrix($matN2, $codes);
        $expectedN2 = [0.1183173309, 0.2427305979, 0.2044354744, 0.3729761858, 0.06154041097];
        foreach ($expectedN2 as $idx => $w) {
            $this->assertEqualsWithDelta($w, $resN2['weights'][$idx], 1e-8);
        }
        $this->assertEqualsWithDelta(0.0717866651, $resN2['cr'], 1e-8);

        $combinedMatrix = $this->aggregationService->aggregateMatricesGeometricMean([$matN1, $matN2]);

        // Ensure combined geometric mean is NOT rounded to integers (e.g. sqrt(1/3 * 1/2) = 0.40824829046...)
        $this->assertEqualsWithDelta(sqrt((1 / 3) * (1 / 2)), $combinedMatrix[0][1], 1e-12);

        $resAij = $this->ahpService->calculateMatrix($combinedMatrix, $codes);
        $expectedAij = [0.10732101, 0.25414199, 0.18077491, 0.39526668, 0.06249541];
        foreach ($expectedAij as $idx => $w) {
            $this->assertEqualsWithDelta($w, $resAij['weights'][$idx], 1e-8);
        }
        $this->assertEqualsWithDelta(0.0319791516, $resAij['cr'], 1e-8);
    }

    public function test_rejects_empty_missing_non_reciprocal_and_out_of_scale_inputs(): void
    {
        $codes = ['C1', 'C2', 'C3'];

        // Missing pairs (only 2 instead of 3)
        try {
            $this->ahpService->buildMatrixFromQuestionnairePairs($codes, [
                ['left' => 'C1', 'right' => 'C2', 'selected_side' => 'left', 'scale' => 3],
                ['left' => 'C1', 'right' => 'C3', 'selected_side' => 'left', 'scale' => 5],
            ]);
            $this->fail('Expected exception for missing pair.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('harus tepat 3', $e->getMessage());
        }

        // Out of Saaty scale (scale = 10)
        try {
            $this->ahpService->buildMatrixFromQuestionnairePairs($codes, [
                ['left' => 'C1', 'right' => 'C2', 'selected_side' => 'left', 'scale' => 10],
                ['left' => 'C1', 'right' => 'C3', 'selected_side' => 'left', 'scale' => 5],
                ['left' => 'C2', 'right' => 'C3', 'selected_side' => 'left', 'scale' => 2],
            ]);
            $this->fail('Expected exception for scale > 9.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('1 sampai 9', $e->getMessage());
        }

        // Empty scale
        try {
            $this->ahpService->buildMatrixFromQuestionnairePairs($codes, [
                ['left' => 'C1', 'right' => 'C2', 'selected_side' => 'left', 'scale' => ''],
                ['left' => 'C1', 'right' => 'C3', 'selected_side' => 'left', 'scale' => 5],
                ['left' => 'C2', 'right' => 'C3', 'selected_side' => 'left', 'scale' => 2],
            ]);
            $this->fail('Expected exception for empty scale.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('kosong', $e->getMessage());
        }

        // Non-reciprocal matrix rejected
        $this->expectException(InvalidArgumentException::class);
        $this->ahpService->calculateMatrix([
            [1.0, 3.0, 5.0],
            [0.5, 1.0, 2.0], // 3 * 0.5 = 1.5 != 1
            [0.2, 0.5, 1.0],
        ]);
    }

    public function test_detects_inconsistency_when_cr_exceeds_0_10_and_recommends_triad_pairs(): void
    {
        $codes = ['C1', 'C2', 'C3', 'C4', 'C5'];
        // Circular triad contradiction: C1 > C2 (9), C2 > C3 (9), yet C3 > C1 (9)
        $pairs = [
            ['left' => 'C1', 'right' => 'C2', 'selected_side' => 'left',  'scale' => 9],
            ['left' => 'C1', 'right' => 'C3', 'selected_side' => 'right', 'scale' => 9],
            ['left' => 'C1', 'right' => 'C4', 'selected_side' => 'equal', 'scale' => 1],
            ['left' => 'C1', 'right' => 'C5', 'selected_side' => 'equal', 'scale' => 1],
            ['left' => 'C2', 'right' => 'C3', 'selected_side' => 'left',  'scale' => 9],
            ['left' => 'C2', 'right' => 'C4', 'selected_side' => 'equal', 'scale' => 1],
            ['left' => 'C2', 'right' => 'C5', 'selected_side' => 'equal', 'scale' => 1],
            ['left' => 'C3', 'right' => 'C4', 'selected_side' => 'equal', 'scale' => 1],
            ['left' => 'C3', 'right' => 'C5', 'selected_side' => 'equal', 'scale' => 1],
            ['left' => 'C4', 'right' => 'C5', 'selected_side' => 'equal', 'scale' => 1],
        ];

        $matrix = $this->ahpService->buildMatrixFromQuestionnairePairs($codes, $pairs);
        $res = $this->ahpService->calculateMatrix($matrix, $codes);

        $this->assertFalse($res['is_consistent']);
        $this->assertGreaterThan(0.10, $res['cr']);
        $this->assertNotEmpty($res['inconsistency_suggestions']['top_triads']);
        $this->assertNotEmpty($res['inconsistency_suggestions']['recommended_pairs_to_review']);

        // Matrix values remain untouched (never auto-modified)
        $this->assertSame(9.0, $res['matrix'][0][1]);
        $this->assertEqualsWithDelta(1 / 9, $res['matrix'][0][2], 1e-12);
    }
}
