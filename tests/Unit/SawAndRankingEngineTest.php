<?php

namespace Tests\Unit;

use App\Services\AhpService;
use App\Services\RankingService;
use App\Services\SawService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SawAndRankingEngineTest extends TestCase
{
    private SawService $sawService;
    private RankingService $rankingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rankingService = new RankingService();
        $this->sawService = new SawService(new AhpService(), $this->rankingService);
    }

    private function sampleCriteria(): array
    {
        return [
            'C1' => ['id' => 1, 'code' => 'C1', 'name' => 'Sasaran jenis kulit', 'attribute' => 'benefit', 'scale_min' => 1, 'scale_max' => 4],
            'C2' => ['id' => 2, 'code' => 'C2', 'name' => 'Harga per 100 ml',    'attribute' => 'cost',    'scale_min' => 1, 'scale_max' => 5],
            'C3' => ['id' => 3, 'code' => 'C3', 'name' => 'Kandungan aktif',     'attribute' => 'benefit', 'scale_min' => 1, 'scale_max' => 4],
        ];
    }

    public function test_calculates_dynamic_benefit_and_cost_normalization_and_competition_ties(): void
    {
        $criteria = $this->sampleCriteria();
        $weights = ['C1' => 0.30, 'C2' => 0.50, 'C3' => 0.20];

        // A10 and A2 have identical scores (tied for #1), A5 is #3 (competition rank 3, skipping 2!)
        $alternatives = [
            ['code' => 'A10', 'numeric_order' => 10, 'name' => 'Product Ten',  'scores' => ['C1' => 4, 'C2' => 2, 'C3' => 4]],
            ['code' => 'A2',  'numeric_order' => 2,  'name' => 'Product Two',  'scores' => ['C1' => 4, 'C2' => 2, 'C3' => 4]],
            ['code' => 'A5',  'numeric_order' => 5,  'name' => 'Product Five', 'scores' => ['C1' => 2, 'C2' => 4, 'C3' => 2]],
        ];

        $calc = $this->sawService->calculateArray($alternatives, $criteria, $weights);

        $this->assertSame(['C1' => 4.0, 'C2' => 2.0, 'C3' => 4.0], $calc['dividers']);
        $this->assertEqualsWithDelta(1.0, $calc['items']['A2']['preference_score'], 1e-12);
        // A5: C1=2/4=0.5*0.3=0.15, C2=2/4=0.5*0.5=0.25, C3=2/4=0.5*0.2=0.10 => Vi = 0.50
        $this->assertEqualsWithDelta(0.50, $calc['items']['A5']['preference_score'], 1e-12);

        $ranked = $this->rankingService->rankAlternatives($calc, $criteria);

        // Secondary sort places A2 (numeric_order=2) before A10 (numeric_order=10), both at Rank 1, then A5 at Rank 3
        $this->assertSame('A2', $ranked[0]['code']);
        $this->assertSame(1, $ranked[0]['rank_position']);
        $this->assertTrue($ranked[0]['is_tied']);

        $this->assertSame('A10', $ranked[1]['code']);
        $this->assertSame(1, $ranked[1]['rank_position']);
        $this->assertTrue($ranked[1]['is_tied']);

        $this->assertSame('A5', $ranked[2]['code']);
        $this->assertSame(3, $ranked[2]['rank_position']);
        $this->assertFalse($ranked[2]['is_tied']);
    }

    public function test_rejects_incomplete_data_zero_divider_out_of_rubric_and_invalid_weight_sum(): void
    {
        $criteria = $this->sampleCriteria();
        $weights = ['C1' => 0.30, 'C2' => 0.50, 'C3' => 0.20];

        // 1. Incomplete data (missing C3)
        try {
            $this->sawService->calculateArray([
                ['code' => 'A1', 'name' => 'Incomplete', 'scores' => ['C1' => 3, 'C2' => 2]],
            ], $criteria, $weights);
            $this->fail('Expected exception for incomplete criteria scores.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('tidak lengkap', $e->getMessage());
        }

        // 2. Zero score (would cause division by zero on Cost or zero divider)
        try {
            $this->sawService->calculateArray([
                ['code' => 'A1', 'name' => 'Zero Score', 'scores' => ['C1' => 3, 'C2' => 0, 'C3' => 2]],
            ], $criteria, $weights, false);
            $this->fail('Expected exception for zero score.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('pembagian dengan nol', $e->getMessage());
        }

        // 3. Out of rubric bounds (C1 max is 4, given 5)
        try {
            $this->sawService->calculateArray([
                ['code' => 'A1', 'name' => 'Out Of Bounds', 'scores' => ['C1' => 5, 'C2' => 2, 'C3' => 2]],
            ], $criteria, $weights, true);
            $this->fail('Expected exception for score out of rubric scale.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('di luar skala rubrik', $e->getMessage());
        }

        // 4. Invalid weight sum != 1
        $this->expectException(InvalidArgumentException::class);
        $this->sawService->calculateArray([
            ['code' => 'A1', 'name' => 'Valid Product', 'scores' => ['C1' => 3, 'C2' => 2, 'C3' => 2]],
        ], $criteria, ['C1' => 0.50, 'C2' => 0.50, 'C3' => 0.50]);
    }
}
