<?php

namespace Tests\Feature;

use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\PairwiseComparison;
use App\Services\AhpAggregationService;
use App\Services\AhpService;
use Tests\PublishedScenarioSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class AhpDatabaseIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_ahp_sessions_persist_accurate_weights_cr_and_simulation_governance(): void
    {
        $this->seed(PublishedScenarioSeeder::class);

        $ahpService = app(AhpService::class);
        $aggregationService = app(AhpAggregationService::class);

        $n1 = AhpSession::with('criterionWeights.criterion')->where('session_code', 'AHP-N1-ORIGINAL')->firstOrFail();
        $n2Raw = AhpSession::where('session_code', 'AHP-N2-RAW-ORIGINAL')->firstOrFail();
        $n2Rev = AhpSession::with('criterionWeights.criterion')->where('session_code', 'AHP-N2-REVISED')->firstOrFail();
        $aij = AhpSession::with(['criterionWeights.criterion', 'memberLinks'])->where('session_code', 'AHP-AIJ-COMBINED-SIM')->firstOrFail();

        // N1 consistent & confirmed
        $this->assertTrue($n1->is_consistent);
        $this->assertFalse($n1->is_simulation);
        $this->assertEqualsWithDelta(0.0152507193, $n1->cr, 1e-8);

        // N2 Raw inconsistent & blocked from SAW and AIJ
        $this->assertFalse($n2Raw->is_consistent);
        $this->assertGreaterThan(0.10, $n2Raw->cr);

        $blockedSaw = false;
        try {
            $ahpService->assertConsistentForSaw($n2Raw);
        } catch (InvalidArgumentException) {
            $blockedSaw = true;
        }
        $this->assertTrue($blockedSaw, 'Inconsistent AHP session must be blocked from SAW.');

        $blockedAij = false;
        try {
            $aggregationService->aggregateSessions([$n1, $n2Raw], 'AHP-INVALID-AIJ');
        } catch (InvalidArgumentException) {
            $blockedAij = true;
        }
        $this->assertTrue($blockedAij, 'Inconsistent AHP session must be blocked from AIJ aggregation.');

        // N2 Revised & AIJ Combined match benchmarks and are confirmed & published
        $this->assertTrue($n2Rev->is_consistent);
        $this->assertFalse($n2Rev->is_simulation);
        $this->assertEqualsWithDelta(0.0717866651, $n2Rev->cr, 1e-8);

        $this->assertTrue($aij->is_consistent);
        $this->assertFalse($aij->is_simulation);
        $this->assertTrue($aij->is_published);
        $this->assertSame('confirmed', $aij->confirmation_status);
        $this->assertCount(2, $aij->memberLinks);
        $this->assertEqualsWithDelta(0.0319791516, $aij->cr, 1e-8);
    }

    public function test_updating_respondent_ahp_comparison_flags_parent_aij_session_and_recalculates_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ahpService = app(AhpService::class);
        $aggregationService = app(AhpAggregationService::class);

        $n1 = AhpSession::where('session_code', 'AHP-N1-ORIGINAL')->firstOrFail();
        $n2Rev = AhpSession::where('session_code', 'AHP-N2-REVISED')->firstOrFail();
        $aijBefore = AhpSession::where('session_code', 'AHP-AIJ-COMBINED-SIM')->firstOrFail();
        $oldAijCr = $aijBefore->cr;

        // Change C1 vs C2 in N1 from 1/3 to 1/2 (and reciprocal C2 vs C1 from 3 to 2)
        $c1 = Criterion::where('code', 'C1')->firstOrFail();
        $c2 = Criterion::where('code', 'C2')->firstOrFail();

        PairwiseComparison::where('ahp_session_id', $n1->id)
            ->where('criterion_row_id', $c1->id)
            ->where('criterion_col_id', $c2->id)
            ->update(['value' => 0.5, 'saaty_scale' => 2]);

        PairwiseComparison::where('ahp_session_id', $n1->id)
            ->where('criterion_row_id', $c2->id)
            ->where('criterion_col_id', $c1->id)
            ->update(['value' => 2.0]);

        $n1 = $ahpService->evaluateAndPersistSession($n1);

        // Parent AIJ session must automatically be flagged as needing recalculation
        $this->assertTrue($aijBefore->fresh()->needs_recalculation);

        // Recalculate AIJ
        $aijAfter = $aggregationService->aggregateSessions([$n1, $n2Rev], 'AHP-AIJ-COMBINED-SIM');
        $this->assertFalse($aijAfter->needs_recalculation);
        $this->assertNotEqualsWithDelta($oldAijCr, $aijAfter->cr, 1e-6);
    }
}
