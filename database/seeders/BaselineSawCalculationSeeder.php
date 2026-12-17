<?php

namespace Database\Seeders;

use App\Models\AhpSession;
use App\Models\DatasetVersion;
use App\Models\User;
use App\Services\RankingService;
use App\Services\SawService;
use Illuminate\Database\Seeder;

class BaselineSawCalculationSeeder extends Seeder
{
    public function run(SawService $sawService, RankingService $rankingService): void
    {
        $datasetVersion = DatasetVersion::current() ?? DatasetVersion::firstOrFail();
        $adminId = User::where('role', 'admin')->value('id');

        $ahpN1 = AhpSession::where('session_code', 'AHP-N1-ORIGINAL')->firstOrFail();
        $ahpN2 = AhpSession::where('session_code', 'AHP-N2-REVISED')->firstOrFail();
        $ahpAij = AhpSession::where('session_code', 'AHP-AIJ-COMBINED-SIM')->firstOrFail();

        $rankingService->executeAndPersist(
            $sawService,
            $datasetVersion,
            $ahpN1,
            'SAW-N1-BASELINE',
            'Perangkingan SAW Narasumber 1',
            'respondent_n1',
            [
                'is_simulation' => false,
                'is_published' => false,
                'approval_status' => 'approved',
                'created_by' => $adminId,
                'notes' => 'Perangkingan produk berdasarkan bobot prioritas Narasumber 1.',
            ]
        );

        $rankingService->executeAndPersist(
            $sawService,
            $datasetVersion,
            $ahpN2,
            'SAW-N2-BASELINE',
            'Perangkingan SAW Narasumber 2',
            'respondent_n2',
            [
                'is_simulation' => true,
                'is_published' => false,
                'approval_status' => 'draft',
                'created_by' => $adminId,
                'notes' => 'Perangkingan produk berdasarkan bobot prioritas Narasumber 2.',
            ]
        );

        $rankingService->executeAndPersist(
            $sawService,
            $datasetVersion,
            $ahpAij,
            'SAW-AIJ-COMBINED-SIM',
            'Rekomendasi Umum (Gabungan Narasumber N1 & N2)',
            'general_aij',
            [
                'is_simulation' => true,
                'is_published' => false,
                'approval_status' => 'draft',
                'created_by' => $adminId,
                'notes' => 'Rekomendasi umum menggunakan bobot gabungan Geometric Mean Narasumber 1 dan Narasumber 2.',
            ]
        );
    }
}
