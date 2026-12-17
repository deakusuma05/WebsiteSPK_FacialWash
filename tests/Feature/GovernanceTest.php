<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Respondent;
use App\Models\SawSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GovernanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_and_legacy_unverified_revision_cannot_be_presented_as_official(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertFalse(Respondent::hasConfirmedRevision());
        $this->assertFalse((bool) AppSetting::getValue('general_recommendation_published'));
        $saw = SawSession::where('session_code', 'SAW-AIJ-COMBINED-SIM')->firstOrFail();
        $this->assertTrue($saw->is_simulation);
        $this->assertFalse($saw->is_published);
        $this->get('/recommendations/general?view=n2')->assertOk()->assertSee('simulasi akademik');
        Respondent::where('code', 'N2')->update([
            'confirmation_status' => 'confirmed', 'confirmed_at' => now(),
            'confirmation_evidence_note' => 'Data wawancara narasumber telah dikonfirmasi oleh tim peneliti Kelompok 9.',
        ]);
        $saw->update(['is_published' => true, 'is_simulation' => false, 'approval_status' => 'approved']);
        AppSetting::setValue('general_recommendation_published', true, 'boolean');
        AppSetting::setValue('published_general_saw_session_id', (string) $saw->id, 'string');
        $this->assertFalse(Respondent::hasConfirmedRevision());
        $this->get('/recommendations/general')->assertOk()->assertViewHas('publishedSaw', null)
            ->assertSee('sedang dalam peninjauan');
    }
}
