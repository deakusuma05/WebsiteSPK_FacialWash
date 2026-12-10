<?php

namespace Tests\Feature;

use App\Models\AhpSession;
use App\Models\ConsumerSession;
use App\Models\Criterion;
use App\Models\Product;
use App\Models\ProductEvaluation;
use App\Models\RankingResult;
use App\Models\SawDetail;
use App\Models\SawSession;
use App\Services\AhpService;
use App\Services\SawService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SawEngineAndRecommendationTest extends TestCase
{
    use RefreshDatabase;

    private function consistentPriceFirstPairs(): array
    {
        // User prioritizes C2 (Harga) strongly above all others
        return [
            'C1_C2' => ['selected_side' => 'right', 'scale' => 5],
            'C1_C3' => ['selected_side' => 'equal', 'scale' => 1],
            'C1_C4' => ['selected_side' => 'left', 'scale' => 3],
            'C1_C5' => ['selected_side' => 'left', 'scale' => 3],
            'C2_C3' => ['selected_side' => 'left', 'scale' => 5],
            'C2_C4' => ['selected_side' => 'left', 'scale' => 7],
            'C2_C5' => ['selected_side' => 'left', 'scale' => 7],
            'C3_C4' => ['selected_side' => 'left', 'scale' => 3],
            'C3_C5' => ['selected_side' => 'left', 'scale' => 3],
            'C4_C5' => ['selected_side' => 'equal', 'scale' => 1],
        ];
    }

    private function consistentBrandFirstPairs(): array
    {
        // User prioritizes C4 (Popularitas Merek) & C5 (Tekstur) strongly
        return [
            'C1_C2' => ['selected_side' => 'equal', 'scale' => 1],
            'C1_C3' => ['selected_side' => 'equal', 'scale' => 1],
            'C1_C4' => ['selected_side' => 'right', 'scale' => 7],
            'C1_C5' => ['selected_side' => 'right', 'scale' => 3],
            'C2_C3' => ['selected_side' => 'equal', 'scale' => 1],
            'C2_C4' => ['selected_side' => 'right', 'scale' => 7],
            'C2_C5' => ['selected_side' => 'right', 'scale' => 3],
            'C3_C4' => ['selected_side' => 'right', 'scale' => 7],
            'C3_C5' => ['selected_side' => 'right', 'scale' => 3],
            'C4_C5' => ['selected_side' => 'left', 'scale' => 3],
        ];
    }

    private function inconsistentPairs(): array
    {
        return [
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
    }

    public function test_saw_matches_spreadsheet_benchmarks_for_n1_n2_and_aij_within_1e_minus_8(): void
    {
        $this->seed(DatabaseSeeder::class);

        $json = json_decode((string) file_get_contents(base_path('data/verified_baseline_dataset.json')), true);
        $benchmarks = $json['saw_validation_benchmarks'];

        $sawService = app(SawService::class);
        $ahpService = app(AhpService::class);

        $sessionMap = [
            'AHP-N1-ORIGINAL' => $benchmarks['N1'],
            'AHP-N2-REVISED' => $benchmarks['N2'],
            'AHP-AIJ-COMBINED-SIM' => $benchmarks['AIJ_combined'],
        ];

        foreach ($sessionMap as $sessionCode => $expectedRows) {
            $ahpSession = AhpSession::with('criterionWeights.criterion')
                ->where('session_code', $sessionCode)
                ->firstOrFail();

            $ahpService->assertConsistentForSaw($ahpSession);

            $weightsByCode = [];
            foreach ($ahpSession->criterionWeights as $cw) {
                $weightsByCode[$cw->criterion->code] = (float) $cw->weight;
            }

            $sawResult = $sawService->calculateSaw($weightsByCode);

            // Verify dividers match spreadsheet [4, 2, 4, 4, 4]
            foreach ($benchmarks['dividers'] as $code => $expectedDivider) {
                $this->assertEqualsWithDelta($expectedDivider, $sawResult['dividers'][$code]['value'], 1e-12);
            }

            // Verify all 30 products, 150 normalized cells, 150 contributions, 30 scores, and 30 ranks
            $this->assertCount(30, $sawResult['rankings']);
            $actualByCode = collect($sawResult['rankings'])->keyBy('code');

            foreach ($expectedRows as $expected) {
                $actual = $actualByCode->get($expected['code']);
                $this->assertNotNull($actual, "Missing product {$expected['code']} in SAW result.");

                $this->assertSame($expected['rank'], $actual['rank'], "Rank mismatch on {$sessionCode} for {$expected['code']}");
                $this->assertEqualsWithDelta($expected['preference_score'], $actual['preference_score'], 1e-8);

                foreach (['C1', 'C2', 'C3', 'C4', 'C5'] as $cCode) {
                    $this->assertEqualsWithDelta($expected['normalized'][$cCode], $actual['normalized_scores'][$cCode], 1e-8);
                    $this->assertEqualsWithDelta($expected['contributions'][$cCode], $actual['contributions'][$cCode], 1e-8);
                }
            }
        }
    }

    public function test_saw_computes_dynamic_cost_min_across_all_30_products_without_excel_f4_bug(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Set product A10's C2 (Cost) score to 1 (lower than A1's 2) to prove dynamic min(C2) = 1
        $a10 = Product::where('code', 'A10')->firstOrFail();
        $c2 = Criterion::where('code', 'C2')->firstOrFail();
        ProductEvaluation::where('product_id', $a10->id)
            ->where('criterion_id', $c2->id)
            ->update(['score' => 1]);

        $sawService = app(SawService::class);
        $result = $sawService->calculateSaw([
            'C1' => 0.2,
            'C2' => 0.2,
            'C3' => 0.2,
            'C4' => 0.2,
            'C5' => 0.2,
        ]);

        $this->assertEqualsWithDelta(1.0, $result['dividers']['C2']['value'], 1e-12);

        $byCode = collect($result['rankings'])->keyBy('code');
        $this->assertEqualsWithDelta(1.0, $byCode->get('A10')['normalized_scores']['C2'], 1e-12);
        $this->assertEqualsWithDelta(0.5, $byCode->get('A1')['normalized_scores']['C2'], 1e-12);
    }

    public function test_saw_rejects_zero_or_missing_evaluation_scores_without_division_by_zero(): void
    {
        $this->seed(DatabaseSeeder::class);

        $a1 = Product::where('code', 'A1')->firstOrFail();
        $c2 = Criterion::where('code', 'C2')->firstOrFail();
        ProductEvaluation::where('product_id', $a1->id)
            ->where('criterion_id', $c2->id)
            ->update(['score' => 0]);

        $sawService = app(SawService::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('pembagian dengan nol');

        $sawService->calculateSaw([
            'C1' => 0.2,
            'C2' => 0.2,
            'C3' => 0.2,
            'C4' => 0.2,
            'C5' => 0.2,
        ]);
    }

    public function test_saw_blocks_missing_or_inconsistent_ahp_session_via_http(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. No AHP session yet
        $this->post('/saw/calculate')->assertRedirect('/ahp');
        $this->get('/saw/results')->assertRedirect('/ahp');

        // 2. Inconsistent AHP session (CR > 0.10)
        $this->post('/ahp/calculate', ['pairs' => $this->inconsistentPairs()])
            ->assertRedirect('/ahp/summary');

        $this->post('/saw/calculate')
            ->assertRedirect('/ahp/summary')
            ->assertSessionHasErrors(['saw_gate']);

        $this->get('/saw/results')
            ->assertRedirect('/ahp/summary')
            ->assertSessionHasErrors(['saw_gate']);

        $this->assertSame(0, SawSession::where('session_type', 'consumer_personal')->count());
    }

    public function test_end_to_end_ahp_to_saw_flow_persists_30_rankings_and_150_details(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/ahp/calculate', ['pairs' => $this->consistentPriceFirstPairs()])
            ->assertRedirect('/ahp/summary');

        $this->get('/ahp/summary')
            ->assertStatus(200)
            ->assertSee('Hitung Rekomendasi SAW');

        $this->post('/saw/calculate')
            ->assertRedirect('/saw/results');

        $response = $this->get('/saw/results');
        $response->assertStatus(200);
        $response->assertSee('Peringkat Lengkap 30 Produk Facial Wash');
        $response->assertSee('Total 30 Alternatif');

        $consumerSession = ConsumerSession::firstOrFail();
        $this->assertSame('saw_completed', $consumerSession->status);

        $sawSession = SawSession::where('consumer_session_id', $consumerSession->id)->firstOrFail();
        $this->assertSame(30, $sawSession->evaluated_product_count);
        $this->assertSame(150, SawDetail::where('saw_session_id', $sawSession->id)->count());
        $this->assertSame(30, RankingResult::where('saw_session_id', $sawSession->id)->count());

        $ranks = RankingResult::where('saw_session_id', $sawSession->id)
            ->orderBy('rank_position')
            ->pluck('rank_position')
            ->all();
        $this->assertSame(1, $ranks[0]);
        $this->assertCount(30, $ranks);
    }

    public function test_two_user_sessions_with_different_ahp_weights_produce_isolated_saw_rankings(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Session 1: Price-first AHP
        $this->post('/ahp/calculate', ['pairs' => $this->consistentPriceFirstPairs()])
            ->assertRedirect('/ahp/summary');
        $this->post('/saw/calculate')->assertRedirect('/saw/results');

        $session1Saw = session('saw_individual.result');
        $session1Token = session('ahp_individual_token');

        // Start a fresh session (simulating another user / new calculation)
        $this->post('/ahp/reset')->assertRedirect('/ahp');
        $this->assertNull(session('saw_individual'));
        $this->get('/saw/results')->assertRedirect('/ahp');

        // Session 2: Brand-first AHP
        $this->post('/ahp/calculate', ['pairs' => $this->consistentBrandFirstPairs()])
            ->assertRedirect('/ahp/summary');
        $this->post('/saw/calculate')->assertRedirect('/saw/results');

        $session2Saw = session('saw_individual.result');
        $session2Token = session('ahp_individual_token');

        $this->assertNotSame($session1Token, $session2Token);
        $this->assertNotEqualsWithDelta(
            $session1Saw['ahp_weights'][1]['weight'],
            $session2Saw['ahp_weights'][1]['weight'],
            1e-4
        );
        $this->assertNotSame(
            $session1Saw['top_product']['code'],
            $session2Saw['top_product']['code']
        );

        // Both personal SAW sessions exist independently in DB with 30 rankings each
        $personalSawIds = SawSession::where('session_type', 'consumer_personal')->pluck('id');
        $this->assertCount(2, $personalSawIds);
        $this->assertSame(60, RankingResult::whereIn('saw_session_id', $personalSawIds)->count());
        $this->assertSame(300, SawDetail::whereIn('saw_session_id', $personalSawIds)->count());
    }
}
