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

        // Dynamically calculate all 3 individual sessions via AhpService
        $n1 = $ahpService->evaluateAndPersistSession($n1);
        $ahpService->evaluateAndPersistSession($n2Raw);
        $n2Rev = $ahpService->evaluateAndPersistSession($n2Rev);

        // Dynamically aggregate N1 + N2 Revised via Geometric Mean (AIJ) and run full AHP on combined matrix
        $adminId = User::where('role', 'admin')->value('id');
        $aggregationService->aggregateSessions(
            [$n1, $n2Rev],
            'AHP-AIJ-COMBINED-SIM',
            'AHP Gabungan Narasumber N1 & N2 (Geometric Mean / AIJ — Simulasi)',
            $adminId
        );
    }
}
