<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AhpSession;
use App\Models\Brand;
use App\Models\Criterion;
use App\Models\DataSource;
use App\Models\Product;
use App\Models\Respondent;
use App\Models\SawSession;
use App\Services\PublicationWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class DashboardController extends Controller
{
    public function index(PublicationWorkflowService $workflowService): View
    {
        $readiness = $workflowService->getReadinessReport();

        $verificationCounts = [
            'verified' => Product::where('verification_status', 'verified')->count(),
            'partial' => Product::where('verification_status', 'partial_needs_verification')->count(),
            'unverified' => Product::where('verification_status', 'unverified')->count(),
            'with_actual_price' => Product::whereNotNull('price_per_100ml_idr')->count(),
        ];

        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get();
        $draftRubricsCount = Criterion::where('rubric_status', 'draft')->count();

        $ahpSessions = AhpSession::with('criterionWeights.criterion')
            ->whereIn('session_code', ['AHP-N1-ORIGINAL', 'AHP-N2-REVISED', 'AHP-AIJ-COMBINED-SIM'])
            ->get()
            ->keyBy('session_code');

        $weightChart = [
            'labels' => $criteria->map(fn ($c) => "{$c->code} ({$c->name})")->values()->all(),
            'n1' => [],
            'n2' => [],
            'aij' => [],
        ];

        foreach ($criteria as $criterion) {
            $weightChart['n1'][] = round((float) ($ahpSessions->get('AHP-N1-ORIGINAL')?->criterionWeights->firstWhere('criterion_id', $criterion->id)?->weight ?? 0), 6);
            $weightChart['n2'][] = round((float) ($ahpSessions->get('AHP-N2-REVISED')?->criterionWeights->firstWhere('criterion_id', $criterion->id)?->weight ?? 0), 6);
            $weightChart['aij'][] = round((float) ($ahpSessions->get('AHP-AIJ-COMBINED-SIM')?->criterionWeights->firstWhere('criterion_id', $criterion->id)?->weight ?? 0), 6);
        }

        $sawAij = SawSession::with('rankingResults')
            ->where('session_code', 'SAW-AIJ-COMBINED-SIM')
            ->first();

        $topRankings = $sawAij?->rankingResults->take(10) ?? collect();
        $topChart = [
            'labels' => $topRankings->map(fn ($r) => "{$r->product_code_snapshot} ({$r->brand_name_snapshot})")->values()->all(),
            'scores' => $topRankings->map(fn ($r) => round((float) $r->preference_score, 6))->values()->all(),
        ];

        $summaryCounts = [
            'products_total' => Product::count(),
            'products_active' => Product::where('is_active', true)->count(),
            'brands_total' => Brand::count(),
            'criteria_total' => $criteria->count(),
            'draft_rubrics' => $draftRubricsCount,
            'respondents_total' => Respondent::count(),
            'respondents_confirmed' => Respondent::where('confirmation_status', 'confirmed')->count(),
            'data_sources_total' => DataSource::count(),
            'saw_sessions_total' => SawSession::count(),
        ];

        return view('admin.dashboard', compact(
            'readiness',
            'verificationCounts',
            'summaryCounts',
            'ahpSessions',
            'sawAij',
            'topRankings',
            'weightChart',
            'topChart'
        ));
    }

    public function recalculateAll(PublicationWorkflowService $workflowService): RedirectResponse
    {
        try {
            $workflowService->recalculateAllPipelines(Auth::id());

            return back()->with('status', 'Seluruh sesi AHP (N1, N2, AIJ) dan SAW (N1, N2, Gabungan AIJ) berhasil dihitung ulang secara dinamis.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['workflow' => $e->getMessage()]);
        }
    }
}
