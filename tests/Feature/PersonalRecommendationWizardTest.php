<?php

namespace Tests\Feature;

use App\Models\AhpSession;
use App\Models\Brand;
use App\Models\ConsumerSession;
use App\Models\Product;
use App\Models\ProductEvaluation;
use App\Models\SawSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalRecommendationWizardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Build a consistent 10-pair AHP questionnaire payload prioritizing C2 (Price) and C3 (Ingredients).
     *
     * @return array<string, array{selected_side: string, scale: int}>
     */
    private function consistentPersonalAnswers(): array
    {
        return [
            'C1_C2' => ['selected_side' => 'right', 'scale' => 3], // C2 > C1 (1/3)
            'C1_C3' => ['selected_side' => 'right', 'scale' => 2], // C3 > C1 (1/2)
            'C1_C4' => ['selected_side' => 'left',  'scale' => 3], // C1 > C4 (3)
            'C1_C5' => ['selected_side' => 'left',  'scale' => 2], // C1 > C5 (2)
            'C2_C3' => ['selected_side' => 'left',  'scale' => 2], // C2 > C3 (2)
            'C2_C4' => ['selected_side' => 'left',  'scale' => 5], // C2 > C4 (5)
            'C2_C5' => ['selected_side' => 'left',  'scale' => 4], // C2 > C5 (4)
            'C3_C4' => ['selected_side' => 'left',  'scale' => 4], // C3 > C4 (4)
            'C3_C5' => ['selected_side' => 'left',  'scale' => 3], // C3 > C5 (3)
            'C4_C5' => ['selected_side' => 'right', 'scale' => 2], // C5 > C4 (1/2)
        ];
    }

    /**
     * Build a deliberately inconsistent 10-pair AHP payload (circular triad C1 >> C2 >> C3 >> C1).
     *
     * @return array<string, array{selected_side: string, scale: int}>
     */
    private function inconsistentPersonalAnswers(): array
    {
        return [
            'C1_C2' => ['selected_side' => 'left',  'scale' => 9], // C1 >> C2
            'C1_C3' => ['selected_side' => 'right', 'scale' => 9], // C3 >> C1 (contradicts C1 >> C2 >> C3)
            'C1_C4' => ['selected_side' => 'equal', 'scale' => 1],
            'C1_C5' => ['selected_side' => 'equal', 'scale' => 1],
            'C2_C3' => ['selected_side' => 'left',  'scale' => 9], // C2 >> C3
            'C2_C4' => ['selected_side' => 'equal', 'scale' => 1],
            'C2_C5' => ['selected_side' => 'equal', 'scale' => 1],
            'C3_C4' => ['selected_side' => 'equal', 'scale' => 1],
            'C3_C5' => ['selected_side' => 'equal', 'scale' => 1],
            'C4_C5' => ['selected_side' => 'equal', 'scale' => 1],
        ];
    }

    public function test_complete_anonymous_personal_wizard_flow_preserves_official_sessions_and_master_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $officialCombinedAhpBefore = AhpSession::where('session_code', 'AHP-AIJ-COMBINED-SIM')->firstOrFail();
        $officialWeightsBefore = $officialCombinedAhpBefore->criterionWeights()
            ->orderBy('criterion_id')
            ->pluck('weight', 'criterion_id')
            ->all();

        // Step 0: Landing page shows ONLY Mulai Konsultasi Baru & Lihat Rekomendasi Umum (duplicate direct mode removed)
        $this->get('/find-my-match')
            ->assertStatus(200)
            ->assertSee('Mulai Konsultasi Baru')
            ->assertSee('Lihat Rekomendasi Umum')
            ->assertDontSee('Perbandingan Berpasangan Kriteria (Mode Langsung)')
            ->assertSee('30 produk');

        $this->get('/ahp')->assertStatus(404);
        $this->get('/saw/results')->assertStatus(404);

        // Start anonymous session
        $startResp = $this->post('/find-my-match/start');
        $consumerSession = ConsumerSession::firstOrFail();
        $token = $consumerSession->session_token;
        $startResp->assertRedirect(route('wizard.needs', $token));

        // Step 1: Needs & Filter Preferences
        $this->get(route('wizard.needs', $token))
            ->assertStatus(200)
            ->assertSee('Bagaimana kondisi kulit wajahmu sehari-hari?');

        $this->post(route('wizard.needs.save', $token), [
            'skin_type' => 'combination_oily',
            'budget_max_per_100ml' => '50000',
            'no_brand_preference' => '1',
            'preferred_brand_ids' => [],
            'ranking_mode' => 'all_products',
        ])->assertRedirect(route('wizard.ahp', $token));

        // Step 2: Save temporary AHP draft
        $draftAnswers = ['C1_C2' => ['selected_side' => 'right', 'scale' => 3]];
        $this->post(route('wizard.ahp.draft', $token), ['answers' => $draftAnswers])
            ->assertRedirect();
        $this->assertSame('right', $consumerSession->fresh()->questionnaire_answers['C1_C2']['selected_side']);

        // Step 2 Submit: Calculate consistent personal AHP + SAW
        $calcResp = $this->post(route('wizard.calculate', $token), [
            'answers' => $this->consistentPersonalAnswers(),
        ]);
        $calcResp->assertRedirect(route('wizard.results', $token));

        $consumerSession->refresh();
        $this->assertSame('completed', $consumerSession->status);
        $this->assertNotNull($consumerSession->ahpSession);
        $this->assertNotNull($consumerSession->sawSession);
        $this->assertTrue($consumerSession->ahpSession->is_consistent);
        $this->assertLessThanOrEqual(0.10, (float) $consumerSession->ahpSession->cr);
        $this->assertSame('consumer_personal', $consumerSession->ahpSession->session_type);
        $this->assertSame('consumer_personal', $consumerSession->sawSession->session_type);
        $this->assertFalse($consumerSession->ahpSession->is_published);
        $this->assertFalse($consumerSession->sawSession->is_published);

        // Step 3: Results & Calculations pages render 200 with C2 rubric H1–H2 filtering applied (excluding H5 brands like COSRX)
        $this->get(route('wizard.results', $token))
            ->assertStatus(200)
            ->assertSee('Rekomendasi Personal')
            ->assertSee('Daftar Peringkat Personal vs Rekomendasi Umum')
            ->assertSee('Rentang Harga: s.d. Rp49.999 / 100 ml (H1–H2 • Skor C2 ≤ 2)')
            ->assertSee('Garnier Pure Active Anti-Acne White Foam')
            ->assertDontSee('COSRX Low pH Good Morning Gel Cleanser');

        $this->get(route('wizard.calculations', $token))
            ->assertStatus(200)
            ->assertSee('Rincian Matriks AHP &amp; SAW Pribadimu', false)
            ->assertSee('Matriks Perbandingan Berpasangan');

        // Master data (30 products, 150 evaluations) and official AIJ weights MUST remain untouched
        $this->assertSame(30, Product::count());
        $this->assertSame(150, ProductEvaluation::count());

        $officialWeightsAfter = AhpSession::where('session_code', 'AHP-AIJ-COMBINED-SIM')
            ->firstOrFail()
            ->criterionWeights()
            ->orderBy('criterion_id')
            ->pluck('weight', 'criterion_id')
            ->all();
        $this->assertSame($officialWeightsBefore, $officialWeightsAfter);
    }

    public function test_inconsistent_personal_ahp_is_blocked_from_saw_preserves_answers_and_recommends_triad_pairs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/find-my-match/start');
        $consumerSession = ConsumerSession::firstOrFail();
        $token = $consumerSession->session_token;

        $inconsistentAnswers = $this->inconsistentPersonalAnswers();
        $resp = $this->post(route('wizard.calculate', $token), [
            'answers' => $inconsistentAnswers,
        ]);

        $resp->assertRedirect(route('wizard.ahp', $token));
        $resp->assertSessionHasErrors(['inconsistent']);

        $consumerSession->refresh();
        $this->assertSame('needs_revision', $consumerSession->status);
        $this->assertNotNull($consumerSession->ahpSession);
        $this->assertFalse($consumerSession->ahpSession->is_consistent);
        $this->assertGreaterThan(0.10, (float) $consumerSession->ahpSession->cr);

        // SAW session MUST NOT be created for inconsistent AHP!
        $this->assertNull($consumerSession->sawSession);
        $this->assertSame(0, SawSession::where('consumer_session_id', $consumerSession->id)->count());

        // Consumer's raw answers MUST be preserved untouched (zero auto-modification!)
        $this->assertSame('left', $consumerSession->questionnaire_answers['C1_C2']['selected_side']);
        $this->assertEquals(9, $consumerSession->questionnaire_answers['C1_C2']['scale']);
        $this->assertSame('right', $consumerSession->questionnaire_answers['C1_C3']['selected_side']);
        $this->assertEquals(9, $consumerSession->questionnaire_answers['C1_C3']['scale']);

        // Follow redirect to AHP page and verify triad suggestion UI + fallback General Recommendation link
        $this->get(route('wizard.ahp', $token))
            ->assertStatus(200)
            ->assertSee('Perbandinganmu Perlu Sedikit Penyesuaian')
            ->assertSee('Pasangan pertanyaan yang paling disarankan untuk ditinjau kembali')
            ->assertSee('Lihat Rekomendasi Umum');
    }

    public function test_equal_weights_and_inconsistent_revision_do_not_misrepresent_results(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->post(route('wizard.start'));
        $token = ConsumerSession::firstOrFail()->session_token;
        $equal = array_fill_keys(array_keys($this->consistentPersonalAnswers()), ['selected_side' => 'equal', 'scale' => 1]);
        $this->post(route('wizard.calculate', $token), ['answers' => $equal])
            ->assertRedirect(route('wizard.results', $token));
        $this->get(route('wizard.results', $token))->assertSee('Semua kriteria sama penting')->assertSee('20,00%');

        $this->post(route('wizard.calculate', $token), ['answers' => $this->inconsistentPersonalAnswers()])
            ->assertSessionHasErrors('inconsistent');
        $this->get(route('wizard.calculations', $token))->assertRedirect(route('wizard.ahp', $token));
        $this->get(route('wizard.results', $token))->assertRedirect(route('wizard.ahp', $token));
    }

    public function test_skin_claim_filter_works_in_both_modes_and_can_be_reset(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->post(route('wizard.start'));
        $session = ConsumerSession::firstOrFail();
        $token = $session->session_token;
        $this->post(route('wizard.needs.save', $token), [
            'skin_type' => 'combination_oily',
            'filter_by_skin' => '1',
            'no_brand_preference' => '1',
            'ranking_mode' => 'all_products',
        ])->assertSessionHasNoErrors();
        $this->post(route('wizard.calculate', $token), ['answers' => $this->consistentPersonalAnswers()])
            ->assertRedirect(route('wizard.results', $token));

        $expected = Product::whereIn('skin_type_claim', ['Kulit kombinasi dan berminyak', 'Semua jenis kulit'])->pluck('code');
        $all = collect($session->fresh()->sawSession->calculation_snapshot['rankings']);
        $this->assertCount(30, $all);
        $this->assertEqualsCanonicalizing($expected->all(), $all->where('passes_display_filter', true)->pluck('code')->all());
        $this->post(route('wizard.filter-mode', $token), ['ranking_mode' => 'filtered_only']);
        $filtered = $session->fresh()->sawSession->calculation_snapshot;
        $this->assertEqualsCanonicalizing($expected->all(), array_column($filtered['rankings'], 'code'));
        $this->post(route('wizard.filter-mode', $token), ['reset_filters' => 1]);
        $reset = $session->fresh()->sawSession->calculation_snapshot;
        $this->assertNull($reset['active_filters']['skin_filter']);
        $this->assertCount(30, $reset['rankings']);
        $this->assertSame($filtered['weights'], $reset['weights']);
    }

    public function test_missing_or_out_of_range_ahp_answers_are_rejected_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/find-my-match/start');
        $token = ConsumerSession::firstOrFail()->session_token;

        // Missing answers
        $partial = $this->consistentPersonalAnswers();
        unset($partial['C3_C5']);

        $this->from(route('wizard.ahp', $token))
            ->post(route('wizard.calculate', $token), ['answers' => $partial])
            ->assertRedirect(route('wizard.ahp', $token))
            ->assertSessionHasErrors(['answers']);

        // Out-of-bounds scale (15 > 9)
        $invalidScale = $this->consistentPersonalAnswers();
        $invalidScale['C1_C2']['scale'] = 15;

        $this->from(route('wizard.ahp', $token))
            ->post(route('wizard.calculate', $token), ['answers' => $invalidScale])
            ->assertRedirect(route('wizard.ahp', $token))
            ->assertSessionHasErrors(['answers']);
    }

    public function test_session_token_ownership_strictly_isolates_different_consumers_with_403(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Consumer A creates and completes a session
        $this->post('/find-my-match/start');
        $sessionA = ConsumerSession::firstOrFail();
        $tokenA = $sessionA->session_token;

        $this->post(route('wizard.calculate', $tokenA), [
            'answers' => $this->consistentPersonalAnswers(),
        ])->assertRedirect(route('wizard.results', $tokenA));

        // Simulate Consumer B in a separate browser session (flushing HTTP session cookies)
        $this->flushSession();

        // Consumer B cannot read or mutate Consumer A's needs, AHP, results, or calculations
        $this->get(route('wizard.needs', $tokenA))->assertStatus(403);
        $this->get(route('wizard.ahp', $tokenA))->assertStatus(403);
        $this->get(route('wizard.results', $tokenA))->assertStatus(403);
        $this->get(route('wizard.calculations', $tokenA))->assertStatus(403);
        $this->post(route('wizard.filter-mode', $tokenA), ['reset_filters' => 1])->assertStatus(403);

        // Consumer B starts their own independent session with equal weights
        $this->post('/find-my-match/start');
        $sessionB = ConsumerSession::where('session_token', '!=', $tokenA)->firstOrFail();
        $tokenB = $sessionB->session_token;

        $equalAnswers = [];
        foreach (array_keys($this->consistentPersonalAnswers()) as $k) {
            $equalAnswers[$k] = ['selected_side' => 'equal', 'scale' => 1];
        }
        $this->post(route('wizard.calculate', $tokenB), ['answers' => $equalAnswers])
            ->assertRedirect(route('wizard.results', $tokenB));

        $this->assertNotEquals(
            $sessionA->fresh()->sawSession->calculation_snapshot['weights'],
            $sessionB->fresh()->sawSession->calculation_snapshot['weights']
        );
    }

    public function test_brand_and_verified_price_filters_support_both_ranking_modes_empty_state_and_reset_recovery(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Enter verified actual prices per 100 ml on two specific brands to test real numeric budget filtering & empty state
        $laRoche = Brand::where('name', 'La Roche-Posay')->firstOrFail(); // Has 2 products (A10, A19)
        $emina = Brand::where('name', 'Emina')->firstOrFail(); // Has 1 product (A1)

        Product::where('brand_id', $laRoche->id)->update([
            'actual_price_idr' => 180000,
            'package_volume_value' => 100,
            'package_volume_unit' => 'ml',
            'price_per_100ml_idr' => 180000,
        ]);
        Product::where('brand_id', $emina->id)->update([
            'actual_price_idr' => 22000,
            'package_volume_value' => 100,
            'package_volume_unit' => 'ml',
            'price_per_100ml_idr' => 22000,
        ]);

        $eminaProduct = Product::where('brand_id', $emina->id)->firstOrFail();
        $originalEminaC4 = (float) ProductEvaluation::where('product_id', $eminaProduct->id)
            ->whereHas('criterion', fn ($q) => $q->where('code', 'C4'))
            ->value('score');

        // Start session selecting ONLY La Roche-Posay + Emina, without budget limit first, in 'all_products' mode
        $this->post('/find-my-match/start');
        $consumerSession = ConsumerSession::firstOrFail();
        $token = $consumerSession->session_token;

        $this->post(route('wizard.needs.save', $token), [
            'skin_type' => 'oily',
            'budget_max_per_100ml' => '',
            'no_brand_preference' => '0',
            'preferred_brand_ids' => [$laRoche->id, $emina->id],
            'ranking_mode' => 'all_products',
        ])->assertRedirect(route('wizard.ahp', $token));

        $this->post(route('wizard.calculate', $token), [
            'answers' => $this->consistentPersonalAnswers(),
        ])->assertRedirect(route('wizard.results', $token));

        $snapAll = $consumerSession->fresh()->sawSession->calculation_snapshot;
        // In 'all_products' mode, all 30 alternatives are evaluated in SAW, while 3 pass display filter
        $this->assertSame(30, $snapAll['evaluated_product_count']);
        $visibleAll = array_values(array_filter($snapAll['rankings'], fn ($r) => $r['passes_display_filter']));
        $this->assertCount(3, $visibleAll);

        // Brand filter MUST NOT boost Emina's C4 score in decision matrix!
        $this->assertEquals($originalEminaC4, $snapAll['decision_matrix'][$eminaProduct->code]['C4']);

        // Switch to 'filtered_only' mode via /filter-mode -> SAW evaluates ONLY the 3 filtered products
        $this->post(route('wizard.filter-mode', $token), [
            'ranking_mode' => 'filtered_only',
        ])->assertRedirect(route('wizard.results', $token));

        $snapFiltered = $consumerSession->fresh()->sawSession->calculation_snapshot;
        $this->assertSame('filtered_only', $snapFiltered['ranking_mode']);
        $this->assertSame(3, $snapFiltered['evaluated_product_count']);

        // Now set budget <= Rp 25.000 AND brand = La Roche-Posay only (Rp 180.000) -> 0 products match!
        $this->post(route('wizard.needs.save', $token), [
            'skin_type' => 'oily',
            'budget_max_per_100ml' => '25000',
            'no_brand_preference' => '0',
            'preferred_brand_ids' => [$laRoche->id],
            'ranking_mode' => 'filtered_only',
        ]);
        $this->post(route('wizard.filter-mode', $token), ['ranking_mode' => 'filtered_only']);

        $this->get(route('wizard.results', $token))
            ->assertStatus(200)
            ->assertSee('Belum Ada Produk yang Cocok dengan Kombinasi Filtermu')
            ->assertSee('Reset Filter');

        // One-click Reset Filter recovers all 30 products immediately
        $this->post(route('wizard.filter-mode', $token), ['reset_filters' => '1'])
            ->assertRedirect(route('wizard.results', $token));

        $snapReset = $consumerSession->fresh()->sawSession->calculation_snapshot;
        $this->assertSame(30, $snapReset['evaluated_product_count']);
    }
}
