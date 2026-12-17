<?php

namespace Tests;

use App\Models\Respondent;
use App\Models\User;
use App\Services\PublicationWorkflowService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Seeder;

/** Explicit fixture for existing tests that require a reviewed publication. Never used by app seeders. */
class PublishedScenarioSeeder extends Seeder
{
    public function run(PublicationWorkflowService $workflow): void
    {
        abort_unless(app()->environment('testing'), 403);
        $this->call(DatabaseSeeder::class);
        $id = User::where('role', 'admin')->firstOrFail()->id;
        Respondent::where('code', 'N2')->firstOrFail()->update([
            'confirmation_status' => 'confirmed',
            'confirmed_at' => now(),
            'confirmation_evidence_note' => 'Fixture PHPUnit: konfirmasi sintetis untuk pengujian.',
        ]);
        $workflow->recalculateAllPipelines($id);
        $workflow->approveCombinedSessionForPublication($id);
        $workflow->publishCombinedSession($id);
    }
}
