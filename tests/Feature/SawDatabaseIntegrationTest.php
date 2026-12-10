<?php

namespace Tests\Feature;

use App\Models\AhpSession;
use App\Models\Brand;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\PairwiseComparison;
use App\Models\Product;
use App\Models\ProductEvaluation;
use App\Models\SawSession;
use App\Services\AhpService;
use App\Services\RankingService;
use App\Services\SawService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SawDatabaseIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_90_preference_scores_and_rankings_across_n1_n2_and_aij_match_phase1_benchmark(): void
    {
        $this->seed(DatabaseSeeder::class);

        $fixture = json_decode((string) file_get_contents(base_path('data/verified_baseline_dataset.json')), true);
        $benchmarks = $fixture['saw_validation_benchmarks'];

        $scenarioMap = [
            'SAW-N1-BASELINE' => $benchmarks['N1'],
            'SAW-N2-BASELINE' => $benchmarks['N2'],
            'SAW-AIJ-COMBINED-SIM' => $benchmarks['AIJ_combined'],
        ];

        $totalComparedScores = 0;

        foreach ($scenarioMap as $sessionCode => $expectedRows) {
            $sawSession = SawSession::with('rankingResults')->where('session_code', $sessionCode)->firstOrFail();

            $this->assertSame(30, $sawSession->evaluated_product_count);
            $this->assertSame(['C1' => 4, 'C2' => 2, 'C3' => 4, 'C4' => 4, 'C5' => 4], array_map('intval', $sawSession->dividers));

            $actualByCode = $sawSession->rankingResults->keyBy('product_code_snapshot');
            $snapNorm = $sawSession->calculation_snapshot['normalized_matrix'];
            $snapContrib = $sawSession->calculation_snapshot['contribution_matrix'];

            $this->assertCount(30, $actualByCode);

            foreach ($expectedRows as $exp) {
                $code = $exp['code'];
                $actual = $actualByCode->get($code);
                $this->assertNotNull($actual, "Missing ranking result for {$code} in {$sessionCode}");

                // Compare preference score within 1e-8 and exact competition rank
                $this->assertEqualsWithDelta((float) $exp['preference_score'], $actual->preference_score, 1e-8, "Score mismatch on {$sessionCode}:{$code}");
                $this->assertSame((int) $exp['rank'], $actual->rank_position, "Rank mismatch on {$sessionCode}:{$code}");

                foreach ($exp['normalized'] as $cCode => $expNorm) {
                    $this->assertEqualsWithDelta((float) $expNorm, (float) $snapNorm[$code][$cCode], 1e-8);
                }
                foreach ($exp['contributions'] as $cCode => $expContrib) {
                    $this->assertEqualsWithDelta((float) $expContrib, (float) $snapContrib[$code][$cCode], 1e-8);
                }

                $totalComparedScores++;
            }

            // Explicit tie verification on A2 & A30 (#5 tied, next rank is #7)
            $this->assertSame(5, $actualByCode['A2']->rank_position);
            $this->assertSame(5, $actualByCode['A30']->rank_position);
            $this->assertTrue($actualByCode['A2']->is_tied);
            $this->assertTrue($actualByCode['A30']->is_tied);
            $this->assertFalse($sawSession->rankingResults->contains('rank_position', 6));
        }

        $this->assertSame(90, $totalComparedScores);
    }

    public function test_adding_product_deleting_product_and_changing_scores_update_dividers_while_preserving_old_snapshots(): void
    {
        $this->seed(DatabaseSeeder::class);

        $sawService = app(SawService::class);
        $rankingService = app(RankingService::class);

        $datasetVersion = DatasetVersion::current();
        $ahpN1 = AhpSession::where('session_code', 'AHP-N1-ORIGINAL')->firstOrFail();
        $oldSawN1 = SawSession::with(['rankingResults', 'details'])->where('session_code', 'SAW-N1-BASELINE')->firstOrFail();

        $originalTopScoreA27 = $oldSawN1->rankingResults->firstWhere('product_code_snapshot', 'A27')->preference_score;
        $this->assertFalse($oldSawN1->needs_recalculation);

        // 1. Add new product A31 with C2 = 1 (new cheapest product! Shifts C2 Cost divider from 2 -> 1)
        $brand = Brand::firstOrFail();
        $a31 = Product::create([
            'code' => 'A31',
            'numeric_order' => 31,
            'brand_id' => $brand->id,
            'name' => 'New Ultra Affordable Gel Cleanser',
            'slug' => 'a31-new-ultra-affordable-gel-cleanser',
            'is_active' => true,
        ]);

        $criteria = Criterion::orderBy('display_order')->get()->keyBy('code');
        foreach (['C1' => 4, 'C2' => 1, 'C3' => 4, 'C4' => 4, 'C5' => 4] as $cCode => $score) {
            ProductEvaluation::create([
                'dataset_version_id' => $datasetVersion->id,
                'product_id' => $a31->id,
                'criterion_id' => $criteria[$cCode]->id,
                'score' => $score,
            ]);
        }

        // Old SAW session is flagged needs_recalculation, while its historical snapshot & 30 rows stay 100% intact!
        $oldSawN1->refresh();
        $this->assertTrue($oldSawN1->needs_recalculation);
        $this->assertSame(30, $oldSawN1->rankingResults()->count());
        $this->assertCount(30, $oldSawN1->calculation_snapshot['rankings']);

        // Run a new SAW session with 31 products: C2 divider dynamically shifts from 2 -> 1!
        $sawWithA31 = $rankingService->executeAndPersist(
            $sawService,
            $datasetVersion,
            $ahpN1,
            'SAW-N1-WITH-A31',
            'SAW dengan Produk A31',
            'respondent_n1'
        );
        $this->assertSame(31, $sawWithA31->evaluated_product_count);
        $this->assertEqualsWithDelta(1.0, (float) $sawWithA31->dividers['C2'], 1e-12);
        $this->assertSame('A31', $sawWithA31->rankingResults->first()->product_code_snapshot);

        // 2. Hard-delete A30 from master products: old SAW-N1-BASELINE must STILL keep all 30 rankingResults & 150 details!
        $a30 = Product::where('code', 'A30')->firstOrFail();
        $a30->delete();

        $oldSawN1->refresh();
        $this->assertSame(30, $oldSawN1->rankingResults()->count());
        $this->assertSame(150, $oldSawN1->details()->count());
        $preservedA30 = $oldSawN1->rankingResults()->where('product_code_snapshot', 'A30')->first();
        $this->assertNotNull($preservedA30);
        $this->assertSame('Scora Salicylic Acid Gentle Low pH Cleanser', $preservedA30->product_name_snapshot);
        $this->assertEqualsWithDelta($originalTopScoreA27, $oldSawN1->rankingResults()->where('product_code_snapshot', 'A27')->value('preference_score'), 1e-12);

        // 3. Modify A27 C2 score from 2 -> 5 and run a new SAW session: A27 drops in preference score
        $a27 = Product::where('code', 'A27')->firstOrFail();
        ProductEvaluation::where('dataset_version_id', $datasetVersion->id)
            ->where('product_id', $a27->id)
            ->where('criterion_id', $criteria['C2']->id)
            ->update(['score' => 5]);

        // Also delete A31 so C2 divider returns to 2 on remaining 29 products
        $a31->delete();

        $sawAfterPriceChange = $rankingService->executeAndPersist(
            $sawService,
            $datasetVersion,
            $ahpN1,
            'SAW-N1-AFTER-EDIT',
            'SAW Setelah Perubahan Skor',
            'respondent_n1'
        );
        $this->assertSame(29, $sawAfterPriceChange->evaluated_product_count);
        $newScoreA27 = $sawAfterPriceChange->rankingResults->firstWhere('product_code_snapshot', 'A27')->preference_score;
        $this->assertLessThan($originalTopScoreA27, $newScoreA27);
    }

    public function test_changing_ahp_weights_flags_saw_and_incomplete_db_matrix_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ahpService = app(AhpService::class);
        $sawService = app(SawService::class);
        $rankingService = app(RankingService::class);

        $datasetVersion = DatasetVersion::current();
        $ahpN1 = AhpSession::where('session_code', 'AHP-N1-ORIGINAL')->firstOrFail();
        $sawN1 = SawSession::where('session_code', 'SAW-N1-BASELINE')->firstOrFail();
        $scoreBefore = $sawN1->rankingResults()->where('product_code_snapshot', 'A27')->value('preference_score');

        // Change C4 vs C5 in N1 from 5 to 3 (reciprocal 1/5 -> 1/3)
        $c4 = Criterion::where('code', 'C4')->firstOrFail();
        $c5 = Criterion::where('code', 'C5')->firstOrFail();

        PairwiseComparison::where('ahp_session_id', $ahpN1->id)
            ->where('criterion_row_id', $c4->id)
            ->where('criterion_col_id', $c5->id)
            ->update(['value' => 3.0, 'saaty_scale' => 3]);

        PairwiseComparison::where('ahp_session_id', $ahpN1->id)
            ->where('criterion_row_id', $c5->id)
            ->where('criterion_col_id', $c4->id)
            ->update(['value' => 1 / 3]);

        $ahpN1 = $ahpService->evaluateAndPersistSession($ahpN1);
        $this->assertTrue($sawN1->fresh()->needs_recalculation);

        $recalculatedSaw = $rankingService->executeAndPersist(
            $sawService,
            $datasetVersion,
            $ahpN1,
            'SAW-N1-REWEIGHTED',
            'SAW Bobot Baru',
            'respondent_n1'
        );
        $scoreAfter = $recalculatedSaw->rankingResults->firstWhere('product_code_snapshot', 'A27')->preference_score;
        $this->assertNotEqualsWithDelta((float) $scoreBefore, (float) $scoreAfter, 1e-6);

        // Incomplete DB matrix must be rejected
        $a1 = Product::where('code', 'A1')->firstOrFail();
        ProductEvaluation::where('dataset_version_id', $datasetVersion->id)
            ->where('product_id', $a1->id)
            ->where('criterion_id', $c5->id)
            ->delete();

        $this->expectException(InvalidArgumentException::class);
        $sawService->evaluateDataset($datasetVersion, $ahpN1);
    }

    public function test_saw_calculations_inspector_page_renders_all_scenarios(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/saw-calculations')
            ->assertStatus(200)
            ->assertSee('Garnier Pure Active Anti-Acne White Foam')
            ->assertSee('0,9843761480');

        $this->get('/saw-calculations?scenario=SAW-N1-BASELINE')
            ->assertStatus(200)
            ->assertSee('0,9844059034');

        $this->get('/saw-calculations?scenario=SAW-N2-BASELINE')
            ->assertStatus(200)
            ->assertSee('0,9846148973');
    }
}
