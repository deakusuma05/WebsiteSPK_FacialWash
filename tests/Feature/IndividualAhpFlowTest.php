<?php

namespace Tests\Feature;

use App\Models\AhpSession;
use App\Models\ConsumerSession;
use App\Models\CriterionWeight;
use App\Models\PairwiseComparison;
use App\Models\SawSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndividualAhpFlowTest extends TestCase
{
    use RefreshDatabase;

    private function consistentPairsPayload(): array
    {
        return [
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
    }

    private function inconsistentPairsPayload(): array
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

    public function test_ahp_input_page_displays_all_five_criteria_ten_pairs_and_saaty_scales(): void
    {
        $response = $this->get('/ahp');

        $response->assertStatus(200);
        $response->assertSee('Kesesuaian Jenis Kulit');
        $response->assertSee('Harga');
        $response->assertSee('Kandungan Bahan Aktif');
        $response->assertSee('Popularitas Merek');
        $response->assertSee('Tekstur');
        $response->assertSee('Pasangan 1 / 10');
        $response->assertSee('Pasangan 10 / 10');
        $response->assertSee('Sama penting');
        $response->assertSee('Mutlak lebih penting');

        // /find-my-match routes to the same AHP input page
        $this->get('/find-my-match')
            ->assertStatus(200)
            ->assertSee('Perbandingan Berpasangan Kriteria');
    }

    public function test_validation_requires_all_ten_pairs_and_valid_saaty_scale(): void
    {
        $incomplete = $this->consistentPairsPayload();
        unset($incomplete['C4_C5']);

        $this->from('/ahp')
            ->post('/ahp/calculate', ['pairs' => $incomplete])
            ->assertRedirect('/ahp')
            ->assertSessionHasErrors(['pairs.C4_C5']);

        $outOfRange = $this->consistentPairsPayload();
        $outOfRange['C1_C2']['scale'] = 10;

        $this->from('/ahp')
            ->post('/ahp/calculate', ['pairs' => $outOfRange])
            ->assertRedirect('/ahp')
            ->assertSessionHasErrors(['pairs.C1_C2.scale']);

        $badEqual = $this->consistentPairsPayload();
        $badEqual['C1_C2'] = ['selected_side' => 'equal', 'scale' => 4];

        $this->from('/ahp')
            ->post('/ahp/calculate', ['pairs' => $badEqual])
            ->assertRedirect('/ahp')
            ->assertSessionHasErrors(['pairs.C1_C2.scale']);
    }

    public function test_consistent_submission_saves_session_and_persists_db_weights_without_running_saw(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/ahp/calculate', [
            'pairs' => $this->consistentPairsPayload(),
        ]);

        $response->assertRedirect('/ahp/summary');

        $summary = $this->get('/ahp/summary');
        $summary->assertStatus(200);
        $summary->assertSee('Konsisten (CR ≤ 0,10)');
        $summary->assertSee('Siap Lanjut ke Perangkingan SAW');
        $summary->assertSee('Kesesuaian Jenis Kulit');
        $summary->assertSee('Popularitas Merek');

        // Verify individual DB persistence (no cross-user aggregation, no SAW session created)
        $consumerSession = ConsumerSession::firstOrFail();
        $this->assertSame('ahp_completed', $consumerSession->status);

        $ahpSession = AhpSession::where('consumer_session_id', $consumerSession->id)->firstOrFail();
        $this->assertSame('consumer_personal', $ahpSession->session_type);
        $this->assertTrue($ahpSession->is_consistent);
        $this->assertLessThanOrEqual(0.10, $ahpSession->cr);
        $this->assertSame(25, PairwiseComparison::where('ahp_session_id', $ahpSession->id)->count());
        $this->assertSame(5, CriterionWeight::where('ahp_session_id', $ahpSession->id)->count());
        $this->assertSame(0, SawSession::where('session_type', 'consumer_personal')->count());
    }

    public function test_inconsistent_submission_blocks_saw_and_allows_user_to_revise_and_recalculate(): void
    {
        $this->post('/ahp/calculate', [
            'pairs' => $this->inconsistentPairsPayload(),
        ])->assertRedirect('/ahp/summary');

        $this->get('/ahp/summary')
            ->assertStatus(200)
            ->assertSee('Belum Konsisten (CR &gt; 0,10)', false)
            ->assertSee('Perangkingan SAW Belum Diizinkan')
            ->assertSee('Perbaiki 10 Perbandingan');

        // User goes back to /ahp and revises with consistent answers
        $this->get('/ahp')
            ->assertStatus(200)
            ->assertSee('Penilaian sebelumnya belum konsisten');

        $this->post('/ahp/calculate', [
            'pairs' => $this->consistentPairsPayload(),
        ])->assertRedirect('/ahp/summary');

        $this->get('/ahp/summary')
            ->assertStatus(200)
            ->assertSee('Konsisten (CR ≤ 0,10)')
            ->assertSee('Siap Lanjut ke Perangkingan SAW');
    }

    public function test_reset_starts_brand_new_session_and_sessions_remain_isolated(): void
    {
        $this->seed(DatabaseSeeder::class);

        // User 1 submits consistent matrix favoring C1
        $this->post('/ahp/calculate', [
            'pairs' => $this->consistentPairsPayload(),
        ])->assertRedirect('/ahp/summary');

        $firstToken = session('ahp_individual_token');
        $this->assertNotEmpty($firstToken);

        // Reset starts a completely fresh session
        $this->post('/ahp/reset')
            ->assertRedirect('/ahp');

        $secondToken = session('ahp_individual_token');
        $this->assertNotSame($firstToken, $secondToken);

        // Visiting summary after reset redirects back to /ahp because no active calculation exists
        $this->get('/ahp/summary')->assertRedirect('/ahp');

        // Submitting new all-equal comparisons produces equal weights (20% each), unaffected by previous session
        $equalPairs = [];
        foreach (array_keys($this->consistentPairsPayload()) as $key) {
            $equalPairs[$key] = ['selected_side' => 'equal', 'scale' => 1];
        }

        $this->post('/ahp/calculate', ['pairs' => $equalPairs])
            ->assertRedirect('/ahp/summary');

        $sessionResult = session('ahp_individual.result');
        $this->assertEqualsWithDelta(0.20, $sessionResult['weights'][0], 1e-10);
        $this->assertEqualsWithDelta(0.0, $sessionResult['cr'], 1e-10);

        // First user's DB record still exists untouched and separate from second user's DB record
        $this->assertSame(2, ConsumerSession::count());
        $this->assertSame(2, AhpSession::where('session_type', 'consumer_personal')->count());
    }
}
