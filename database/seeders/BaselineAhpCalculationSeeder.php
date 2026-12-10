<?php

namespace Database\Seeders;

use App\Models\AhpSession;
use App\Models\User;
use App\Services\AhpAggregationService;
use App\Services\AhpService;
use Illuminate\Database\Seeder;

class BaselineAhpCalculationSeeder extends Seeder
{
    public function run(AhpService $ahpService, AhpAggregationService $aggregationService): void
    {
        $n1 = AhpSession::where('session_code', 'AHP-N1-ORIGINAL')->firstOrFail();
        $n2Raw = AhpSession::where('session_code', 'AHP-N2-RAW-ORIGINAL')->firstOrFail();
        $n2Rev = AhpSession::where('session_code', 'AHP-N2-REVISED')->firstOrFail();

        $n1 = $ahpService->evaluateAndPersistSession($n1);
        $ahpService->evaluateAndPersistSession($n2Raw);
        $n2Rev = $ahpService->evaluateAndPersistSession($n2Rev);

        $adminId = User::where('role', 'admin')->value('id');
        $aij = $aggregationService->aggregateSessions(
            [$n1, $n2Rev],
            'AHP-AIJ-COMBINED-SIM',
            'AHP Gabungan Narasumber N1 & N2 (Geometric Mean)',
            $adminId
        );

        $aij->update([
            'approval_status' => 'approved',
            'is_published' => true,
            'approved_by' => $adminId,
            'approved_at' => now(),
        ]);
    }
}
