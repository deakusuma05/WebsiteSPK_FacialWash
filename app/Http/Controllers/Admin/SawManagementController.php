<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\SawSession;
use App\Services\PublicationWorkflowService;
use App\Services\RankingService;
use App\Services\SawService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class SawManagementController extends Controller
{
    public function index(Request $request): View
    {
        $scenarioCodes = ['SAW-AIJ-COMBINED-SIM', 'SAW-N1-BASELINE', 'SAW-N2-BASELINE'];
        $sessions = SawSession::with(['ahpSession', 'datasetVersion'])
            ->whereIn('session_code', $scenarioCodes)
            ->get()
            ->keyBy('session_code');

        $selectedCode = (string) $request->query('scenario', 'SAW-AIJ-COMBINED-SIM');
        if (! $sessions->has($selectedCode)) {
            $selectedCode = 'SAW-AIJ-COMBINED-SIM';
        }
        $activeSession = $sessions->get($selectedCode) ?? $sessions->first();

        return view('admin.saw.index', compact('sessions', 'activeSession', 'selectedCode'));
    }

    public function recalculateScenario(
        string $sessionCode,
        SawService $sawService,
        RankingService $rankingService,
        PublicationWorkflowService $workflowService
    ): RedirectResponse {
        try {
            if ($sessionCode === 'ALL') {
                $workflowService->recalculateAllPipelines(Auth::id());

                return back()->with('status', 'Seluruh skenario AHP dan SAW (N1, N2, dan Gabungan AIJ) berhasil dihitung ulang.');
            }

            $datasetVersion = DatasetVersion::current() ?? throw new InvalidArgumentException('Dataset aktif tidak ditemukan.');
            $map = [
                'SAW-N1-BASELINE' => ['ahp' => 'AHP-N1-ORIGINAL', 'type' => 'respondent_n1', 'name' => 'Perangkingan SAW Narasumber 1'],
                'SAW-N2-BASELINE' => ['ahp' => 'AHP-N2-REVISED', 'type' => 'respondent_n2', 'name' => 'Perangkingan SAW Narasumber 2'],
                'SAW-AIJ-COMBINED-SIM' => ['ahp' => 'AHP-AIJ-COMBINED-SIM', 'type' => 'general_aij', 'name' => 'Perangkingan SAW Gabungan AIJ'],
            ];

            if (! isset($map[$sessionCode])) {
                throw new InvalidArgumentException("Kode skenario SAW {$sessionCode} tidak dikenal.");
            }

            $cfg = $map[$sessionCode];
            $ahp = AhpSession::where('session_code', $cfg['ahp'])->firstOrFail();

            $saw = $rankingService->executeAndPersist(
                $sawService,
                $datasetVersion,
                $ahp,
                $sessionCode,
                $cfg['name'],
                $cfg['type'],
                [
                    'is_simulation' => $ahp->is_simulation,
                    'is_published' => false,
                    'approval_status' => $ahp->is_simulation ? 'draft' : 'pending_approval',
                    'created_by' => Auth::id(),
                ]
            );

            return back()->with('status', "Sesi {$saw->session_code} berhasil dihitung ulang secara dinamis ({$saw->evaluated_product_count} produk).");
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['saw' => $e->getMessage()]);
        }
    }

    public function ranking(Request $request, string $sessionCode): View
    {
        $sawSession = SawSession::with(['ahpSession', 'datasetVersion'])
            ->where('session_code', $sessionCode)
            ->firstOrFail();

        $search = trim((string) $request->query('q', ''));
        $resultsQuery = $sawSession->rankingResults();

        if ($search !== '') {
            $resultsQuery->where(function ($q) use ($search) {
                $q->where('product_code_snapshot', 'like', "%{$search}%")
                    ->orWhere('product_name_snapshot', 'like', "%{$search}%")
                    ->orWhere('brand_name_snapshot', 'like', "%{$search}%");
            });
        }

        $rankings = $resultsQuery->orderBy('rank_position')->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.rankings.show', compact('sawSession', 'rankings', 'search'));
    }

    public function comparison(RankingService $rankingService): View
    {
        $comparison = $rankingService->compareScenarios(['SAW-N1-BASELINE', 'SAW-N2-BASELINE', 'SAW-AIJ-COMBINED-SIM']);

        return view('admin.rankings.comparison', compact('comparison'));
    }

    public function analysis(Request $request, SawService $sawService): View
    {
        $sawAij = SawSession::with('ahpSession')->where('session_code', 'SAW-AIJ-COMBINED-SIM')->firstOrFail();
        $datasetVersion = DatasetVersion::current() ?? $sawAij->datasetVersion;
        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get();

        $snap = $sawAij->calculation_snapshot ?? [];
        $baseWeights = $snap['weights'] ?? [];
        $baseRankings = $snap['rankings'] ?? [];

        // Live Sensitivity Preview without mutating official AHP weights:
        // Wj_new = Wj_old * (1 - Wi_new) / (1 - Wi_old)
        $targetCode = (string) $request->query('target_criterion', 'C4');
        if (! isset($baseWeights[$targetCode])) {
            $targetCode = array_key_first($baseWeights) ?? 'C1';
        }

        $oldTargetWeight = (float) ($baseWeights[$targetCode] ?? 0.20);
        $newTargetWeight = $request->has('new_weight') && is_numeric($request->query('new_weight'))
            ? max(0.0, min(1.0, (float) $request->query('new_weight')))
            : $oldTargetWeight;

        $scenarioWeights = [];
        if (abs(1.0 - $oldTargetWeight) <= 1e-12) {
            $otherCount = max(1, count($baseWeights) - 1);
            foreach ($baseWeights as $c => $w) {
                $scenarioWeights[$c] = $c === $targetCode ? $newTargetWeight : ((1.0 - $newTargetWeight) / $otherCount);
            }
        } else {
            $scaleFactor = (1.0 - $newTargetWeight) / (1.0 - $oldTargetWeight);
            foreach ($baseWeights as $c => $w) {
                $scenarioWeights[$c] = $c === $targetCode ? $newTargetWeight : (((float) $w) * $scaleFactor);
            }
        }

        $sensitivityEval = $sawService->evaluateDataset($datasetVersion, $sawAij->ahpSession, [
            'override_weights_by_code' => $scenarioWeights,
        ]);
        $scenarioRankings = $sensitivityEval['rankings'];

        return view('admin.analysis.index', compact(
            'sawAij',
            'criteria',
            'baseWeights',
            'baseRankings',
            'targetCode',
            'oldTargetWeight',
            'newTargetWeight',
            'scenarioWeights',
            'scenarioRankings'
        ));
    }

    public function history(): View
    {
        $sawHistory = SawSession::with(['ahpSession', 'datasetVersion', 'creator', 'approver'])
            ->orderByDesc('updated_at')
            ->paginate(12, ['*'], 'saw_page');

        $ahpHistory = AhpSession::with(['respondent', 'creator', 'approver'])
            ->orderByDesc('updated_at')
            ->paginate(12, ['*'], 'ahp_page');

        $datasetVersions = DatasetVersion::with('creator')->orderByDesc('id')->get();

        return view('admin.history.index', compact('sawHistory', 'ahpHistory', 'datasetVersions'));
    }

    public function historySnapshot(SawSession $sawSession): View
    {
        return view('admin.history.snapshot', compact('sawSession'));
    }
}
