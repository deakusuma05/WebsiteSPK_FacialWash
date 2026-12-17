<?php

namespace App\Http\Controllers;

use App\Models\AhpSession;
use App\Models\AppSetting;
use App\Models\Brand;
use App\Models\ConsumerPreference;
use App\Models\ConsumerSession;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\PairwiseComparison;
use App\Models\Product;
use App\Models\SawSession;
use App\Services\AhpService;
use App\Services\RankingService;
use App\Services\SawService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class ConsumerWizardController extends Controller
{
    /**
     * Resolve a ConsumerSession and strictly enforce browser session ownership so a consumer
     * can NEVER read or mutate another consumer's personal session.
     */
    private function resolveOwnedSession(Request $request, string $token): ConsumerSession
    {
        $consumerSession = ConsumerSession::with(['preference', 'ahpSession.criterionWeights.criterion', 'sawSession', 'datasetVersion'])
            ->where('session_token', $token)
            ->firstOrFail();

        $ownedTokens = (array) $request->session()->get('owned_consumer_tokens', []);
        if (! in_array($token, $ownedTokens, true)) {
            abort(403, 'Sesi konsultasi pribadi ini tidak milik peramban Anda.');
        }

        return $consumerSession;
    }

    /**
     * Build the canonical 10 pairwise comparison questions for C1..C5.
     *
     * @return list<array<string, mixed>>
     */
    private function buildPairQuestions(): array
    {
        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get()->values();
        $icons = [
            'C1' => 'smile-plus',
            'C2' => 'wallet',
            'C3' => 'flask-conical',
            'C4' => 'badge-check',
            'C5' => 'waves',
        ];
        $shortHints = [
            'C1' => 'Klaim kecocokan produk untuk kulit berminyak pada kemasan.',
            'C2' => 'Keterjangkauan harga produk per takaran 100 ml.',
            'C3' => 'Kandungan bahan aktif seperti Salicylic Acid, Niacinamide, atau Zinc PCA.',
            'C4' => 'Seberapa familier atau dikenal merek produk tersebut.',
            'C5' => 'Kenyamanan bentuk gel, foam, atau krim sebelum dibusakan.',
        ];

        $questions = [];
        $num = 1;
        for ($i = 0; $i < $criteria->count(); $i++) {
            for ($j = $i + 1; $j < $criteria->count(); $j++) {
                $left = $criteria[$i];
                $right = $criteria[$j];
                $questions[] = [
                    'number' => $num++,
                    'key' => "{$left->code}_{$right->code}",
                    'left_code' => $left->code,
                    'left_name' => $left->name,
                    'left_icon' => $icons[$left->code] ?? 'star',
                    'left_hint' => $shortHints[$left->code] ?? $left->description,
                    'right_code' => $right->code,
                    'right_name' => $right->name,
                    'right_icon' => $icons[$right->code] ?? 'star',
                    'right_hint' => $shortHints[$right->code] ?? $right->description,
                    'prompt' => "Ketika memilih facial wash, manakah yang lebih penting bagimu: " . strtolower($left->name) . " atau " . strtolower($right->name) . "?",
                ];
            }
        }

        return $questions;
    }

    /**
     * Step 0: Find My Match landing & scope explanation.
     */
    public function landing(Request $request): View
    {
        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get();
        $brandsCount = Brand::where('is_active', true)->count();
        $productsCount = Product::where('is_active', true)->count();

        $activeSession = null;
        $ownedTokens = array_reverse((array) $request->session()->get('owned_consumer_tokens', []));
        if (! empty($ownedTokens)) {
            $activeSession = ConsumerSession::whereIn('session_token', $ownedTokens)
                ->latest('updated_at')
                ->first();
        }

        return view('public.wizard.landing', compact('criteria', 'brandsCount', 'productsCount', 'activeSession'));
    }

    /**
     * Create a fresh anonymous ConsumerSession and redirect to Step 1 (Needs Identification).
     */
    public function start(Request $request): RedirectResponse
    {
        $datasetVersion = DatasetVersion::current() ?? DatasetVersion::firstOrFail();
        $token = ConsumerSession::generateToken();

        $consumerSession = ConsumerSession::create([
            'session_token' => $token,
            'dataset_version_id' => $datasetVersion->id,
            'status' => 'in_progress',
            'current_step' => 1,
            'expires_at' => now()->addDays(7),
        ]);

        ConsumerPreference::create([
            'consumer_session_id' => $consumerSession->id,
            'skin_type' => 'oily',
            'budget_max_per_100ml' => null,
            'preferred_brand_ids' => [],
            'no_brand_preference' => true,
            'ranking_mode' => 'all_products',
        ]);

        $owned = (array) $request->session()->get('owned_consumer_tokens', []);
        $owned[] = $token;
        $request->session()->put('owned_consumer_tokens', array_values(array_unique($owned)));

        return redirect()->route('wizard.needs', $token);
    }

    /**
     * Step 1: Show Needs & Filter Preferences form.
     */
    public function showNeeds(Request $request, string $token): View
    {
        $consumerSession = $this->resolveOwnedSession($request, $token);
        $preference = $consumerSession->preference;
        $brands = Brand::where('is_active', true)->orderBy('name')->get();
        $verifiedPricesCount = Product::where('is_active', true)->whereNotNull('price_per_100ml_idr')->count();
        $totalProductsCount = Product::where('is_active', true)->count();

        $questionCount = count($this->buildPairQuestions());

        return view('public.wizard.needs', compact(
            'questionCount',
            'consumerSession',
            'preference',
            'brands',
            'verifiedPricesCount',
            'totalProductsCount'
        ));
    }

    /**
     * Step 1 Submit: Persist ConsumerPreference and move to Step 2 (10 AHP Questions),
     * or immediately recalculate personal SAW if the user already has a consistent AHP session.
     */
    public function saveNeeds(
        Request $request,
        string $token,
        SawService $sawService,
        RankingService $rankingService
    ): RedirectResponse {
        $consumerSession = $this->resolveOwnedSession($request, $token);

        $validated = $request->validate([
            'filter_by_skin' => ['sometimes', 'boolean'],
            'skin_type' => ['required', Rule::in(['oily', 'combination_oily', 'other', 'unknown'])],
            'budget_max_per_100ml' => ['nullable', Rule::in(['25000', '50000', '75000', '100000', ''])],
            'no_brand_preference' => ['nullable', 'boolean'],
            'preferred_brand_ids' => ['nullable', 'array'],
            'preferred_brand_ids.*' => ['integer', 'exists:brands,id'],
            'ranking_mode' => ['required', Rule::in(['all_products', 'filtered_only'])],
        ], [
            'skin_type.required' => 'Pilih kondisi jenis kulitmu terlebih dahulu.',
            'ranking_mode.required' => 'Pilih mode cakupan perangkingan produk.',
        ]);

        $brandIds = array_values(array_unique(array_map('intval', $validated['preferred_brand_ids'] ?? [])));
        $noBrandPref = $request->boolean('no_brand_preference') || empty($brandIds);
        if ($noBrandPref) {
            $brandIds = [];
        }

        $budget = ! empty($validated['budget_max_per_100ml'])
            ? (int) $validated['budget_max_per_100ml']
            : null;

        ConsumerPreference::updateOrCreate(
            ['consumer_session_id' => $consumerSession->id],
            [
                'skin_type' => $validated['skin_type'],
                'filter_by_skin' => $validated['skin_type'] !== 'unknown' && $request->boolean('filter_by_skin'),
                'budget_max_per_100ml' => $budget,
                'preferred_brand_ids' => $brandIds,
                'no_brand_preference' => $noBrandPref,
                'ranking_mode' => $validated['ranking_mode'],
            ]
        );

        $consumerSession->update(['current_step' => max(2, (int) $consumerSession->current_step)]);
        $consumerSession->load('preference');

        if ($consumerSession->ahpSession && $consumerSession->ahpSession->is_consistent) {
            $this->runPersonalSaw($consumerSession, $consumerSession->ahpSession, $sawService, $rankingService);

            if ($request->boolean('return_to_results')) {
                return redirect()->route('wizard.results', $token)
                    ->with('status', 'Filter rekomendasi personal berhasil diperbarui.');
            }
        }

        return redirect()->route('wizard.ahp', $token);
    }

    /**
     * Step 2: Interactive 10-question AHP Pairwise Wizard.
     */
    public function showAhp(Request $request, string $token): View
    {
        $consumerSession = $this->resolveOwnedSession($request, $token);
        $questions = $this->buildPairQuestions();
        $savedAnswers = $consumerSession->questionnaire_answers ?? [];

        $ahpSession = $consumerSession->ahpSession;
        $inconsistencySuggestions = [];
        if ($ahpSession && ! $ahpSession->is_consistent && is_array($ahpSession->calculation_snapshot)) {
            $inconsistencySuggestions = $ahpSession->calculation_snapshot['inconsistency_suggestions']['recommended_pairs_to_review'] ?? [];
        }

        return view('public.wizard.ahp', compact(
            'consumerSession',
            'questions',
            'savedAnswers',
            'ahpSession',
            'inconsistencySuggestions'
        ));
    }

    /**
     * Save in-progress AHP questionnaire answers during the session without computing yet.
     */
    public function saveAhpDraft(Request $request, string $token): RedirectResponse
    {
        $consumerSession = $this->resolveOwnedSession($request, $token);
        $answers = $request->input('answers', []);
        if (is_array($answers)) {
            $consumerSession->update(['questionnaire_answers' => $answers]);
        }

        return back()->with('status', 'Jawaban sementara berhasil disimpan di sesi ini.');
    }

    /**
     * Validate all 10 AHP answers, compute personal AHP weights & CR,
     * block if CR > 0.10 (recommending inconsistent triad pairs without auto-modifying answers),
     * or run personal SAW and redirect to personal recommendation results!
     */
    public function calculatePersonal(
        Request $request,
        string $token,
        AhpService $ahpService,
        SawService $sawService,
        RankingService $rankingService
    ): RedirectResponse {
        $consumerSession = $this->resolveOwnedSession($request, $token);
        $questions = $this->buildPairQuestions();
        $rawAnswers = (array) $request->input('answers', []);

        // Persist answers in session right away so user never loses work on validation/CR review
        $consumerSession->update(['questionnaire_answers' => $rawAnswers]);

        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get()->values();
        $orderedCodes = $criteria->pluck('code')->all();

        $pairsPayload = [];
        foreach ($questions as $q) {
            $key = $q['key'];
            $ans = $rawAnswers[$key] ?? null;
            $side = is_array($ans) ? ($ans['selected_side'] ?? null) : null;
            $scaleRaw = is_array($ans) ? ($ans['scale'] ?? null) : null;

            if (! in_array($side, ['left', 'equal', 'right'], true)) {
                return back()
                    ->withErrors(['answers' => "Pertanyaan #{$q['number']} ({$q['left_name']} vs {$q['right_name']}) belum dipilih."])
                    ->withInput();
            }

            if ($side === 'equal') {
                $scale = 1;
            } else {
                if ($scaleRaw === null || $scaleRaw === '' || ! is_numeric($scaleRaw)) {
                    return back()
                        ->withErrors(['answers' => "Pilih tingkat skala kepentingan (1–9) pada Pertanyaan #{$q['number']}."])
                        ->withInput();
                }
                $scale = (int) $scaleRaw;
                if ($scale < 1 || $scale > 9) {
                    return back()
                        ->withErrors(['answers' => "Skala pada Pertanyaan #{$q['number']} wajib bernilai antara 1 sampai 9."])
                        ->withInput();
                }
            }

            $pairsPayload[] = [
                'left' => $q['left_code'],
                'right' => $q['right_code'],
                'selected_side' => $side,
                'scale' => $scale,
            ];
        }

        try {
            $matrix = $ahpService->buildMatrixFromQuestionnairePairs($orderedCodes, $pairsPayload, true);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['answers' => $e->getMessage()])->withInput();
        }

        $pairMetaMap = [];
        foreach ($pairsPayload as $p) {
            $pairMetaMap["{$p['left']}:{$p['right']}"] = $p;
        }

        $ahpSessionCode = 'AHP-PERSONAL-' . $consumerSession->id;
        $ahpSession = DB::transaction(function () use ($consumerSession, $ahpSessionCode, $criteria, $matrix, $pairMetaMap): AhpSession {
            $session = AhpSession::updateOrCreate(
                ['session_code' => $ahpSessionCode],
                [
                    'name' => "Bobot AHP Personal (#{$consumerSession->id})",
                    'session_type' => 'consumer_personal',
                    'respondent_id' => null,
                    'consumer_session_id' => $consumerSession->id,
                    'criteria_count' => $criteria->count(),
                    'is_simulation' => false,
                    'confirmation_status' => 'confirmed',
                    'approval_status' => 'approved',
                    'is_published' => false,
                    'needs_recalculation' => true,
                ]
            );

            for ($i = 0; $i < $criteria->count(); $i++) {
                for ($j = 0; $j < $criteria->count(); $j++) {
                    $rowCrit = $criteria[$i];
                    $colCrit = $criteria[$j];
                    $isInput = $i < $j;
                    $meta = $pairMetaMap["{$rowCrit->code}:{$colCrit->code}"] ?? null;

                    PairwiseComparison::updateOrCreate(
                        [
                            'ahp_session_id' => $session->id,
                            'criterion_row_id' => $rowCrit->id,
                            'criterion_col_id' => $colCrit->id,
                        ],
                        [
                            'value' => $matrix[$i][$j],
                            'selected_side' => $isInput ? ($meta['selected_side'] ?? null) : null,
                            'saaty_scale' => $isInput ? ($meta['scale'] ?? null) : null,
                            'is_input_pair' => $isInput,
                        ]
                    );
                }
            }

            return $session;
        });

        $ahpSession = $ahpService->evaluateAndPersistSession($ahpSession, $criteria);

        // Strictly block SAW if CR > 0.10 without modifying consumer answers!
        if (! $ahpSession->is_consistent) {
            $consumerSession->update([
                'status' => 'needs_revision',
                'current_step' => 2,
            ]);

            return redirect()
                ->route('wizard.ahp', $token)
                ->withErrors([
                    'inconsistent' => sprintf(
                        'Perbandinganmu belum cukup konsisten (Consistency Ratio = %.4f, batas maksimal 0,10). Silakan tinjau pasangan pertanyaan yang disarankan di bawah, atau lihat Rekomendasi Umum.',
                        (float) $ahpSession->cr
                    ),
                ]);
        }

        // Consistent! Run personal SAW with the consumer's preferences & ranking mode
        $this->runPersonalSaw($consumerSession, $ahpSession, $sawService, $rankingService);

        $consumerSession->update([
            'status' => 'completed',
            'current_step' => 3,
            'completed_at' => now(),
        ]);

        return redirect()->route('wizard.results', $token);
    }

    /**
     * Execute and persist personal SAW session using the consumer's filter preferences & ranking mode.
     */
    private function runPersonalSaw(
        ConsumerSession $consumerSession,
        AhpSession $ahpSession,
        SawService $sawService,
        RankingService $rankingService
    ): SawSession {
        $datasetVersion = $consumerSession->datasetVersion;
        $pref = $consumerSession->preference;

        return $rankingService->executeAndPersist(
            $sawService,
            $datasetVersion,
            $ahpSession,
            'SAW-PERSONAL-' . $consumerSession->id,
            "Rekomendasi Personal (#{$consumerSession->id})",
            'consumer_personal',
            [
                'consumer_session_id' => $consumerSession->id,
                'skin_filter' => $pref?->filter_by_skin ? $pref->skin_type : null,
                'ranking_mode' => $pref?->ranking_mode ?? 'all_products',
                'preferred_brand_ids' => $pref?->preferred_brand_ids ?? [],
                'no_brand_preference' => $pref?->no_brand_preference ?? true,
                'budget_max_per_100ml' => $pref?->budget_max_per_100ml,
                'is_simulation' => false,
                'is_published' => false,
                'approval_status' => 'approved',
            ]
        );
    }

    /**
     * Step 3: Personal Weights & SAW Recommendation Results (+ Comparison with General Recommendation).
     */
    public function showResults(Request $request, string $token): View|RedirectResponse
    {
        $consumerSession = $this->resolveOwnedSession($request, $token);
        $ahpSession = $consumerSession->ahpSession;
        $sawSession = $consumerSession->sawSession;

        if (! $ahpSession || ! $ahpSession->is_consistent || ! $sawSession) {
            return redirect()->route('wizard.ahp', $token);
        }

        $preference = $consumerSession->preference;
        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get();
        $selectedBrands = ! empty($preference?->preferred_brand_ids)
            ? Brand::whereIn('id', $preference->preferred_brand_ids)->orderBy('name')->pluck('name')->all()
            : [];

        $snap = $sawSession->calculation_snapshot ?? [];
        $allRankings = $snap['rankings'] ?? [];
        $rankingMode = $snap['ranking_mode'] ?? ($preference?->ranking_mode ?? 'all_products');

        // Apply display filter in 'all_products' mode; in 'filtered_only' mode, $allRankings is already filtered before SAW
        $visibleRankings = $rankingMode === 'all_products'
            ? array_values(array_filter($allRankings, fn ($r) => $r['passes_display_filter'] ?? true))
            : $allRankings;

        $productsByCode = Product::whereIn('code', array_column($visibleRankings, 'code'))
            ->get()
            ->keyBy('code');
        $productSlugByCode = $productsByCode->map->slug;
        $productImageByCode = $productsByCode->map->resolvedImageUrl();

        // Load published General Recommendation for side-by-side comparison
        $publishedSawId = AppSetting::getValue('published_general_saw_session_id');
        $isGeneralPublished = (bool) AppSetting::getValue('general_recommendation_published', false);
        $generalSaw = ($isGeneralPublished && $publishedSawId && \App\Models\Respondent::hasConfirmedRevision())
            ? SawSession::where('id', $publishedSawId)->where('is_published', true)->where('is_simulation', false)->where('approval_status', 'approved')->first()
            : null;

        $generalRankByCode = [];
        $generalWeights = [];
        if ($generalSaw && is_array($generalSaw->calculation_snapshot)) {
            $generalWeights = $generalSaw->calculation_snapshot['weights'] ?? [];
            foreach ($generalSaw->calculation_snapshot['rankings'] ?? [] as $gr) {
                $generalRankByCode[$gr['code']] = $gr;
            }
        }

        return view('public.wizard.results', compact(
            'consumerSession',
            'preference',
            'ahpSession',
            'sawSession',
            'criteria',
            'selectedBrands',
            'snap',
            'rankingMode',
            'visibleRankings',
            'productSlugByCode',
            'productImageByCode',
            'generalSaw',
            'generalRankByCode',
            'generalWeights'
        ));
    }

    /**
     * Switch ranking mode or reset brand/budget filters on an existing completed personal session,
     * recalculating personal SAW dynamically without having to re-answer the 10 AHP questions!
     */
    public function updateFilterMode(
        Request $request,
        string $token,
        SawService $sawService,
        RankingService $rankingService
    ): RedirectResponse {
        $consumerSession = $this->resolveOwnedSession($request, $token);
        $ahpSession = $consumerSession->ahpSession;
        $preference = $consumerSession->preference;

        if (! $ahpSession || ! $ahpSession->is_consistent || ! $preference) {
            return redirect()->route('wizard.ahp', $token);
        }

        if ($request->boolean('reset_filters')) {
            $preference->update([
                'filter_by_skin' => false,
                'budget_max_per_100ml' => null,
                'preferred_brand_ids' => [],
                'no_brand_preference' => true,
            ]);
        } elseif ($request->filled('ranking_mode') && in_array($request->input('ranking_mode'), ['all_products', 'filtered_only'], true)) {
            $preference->update([
                'ranking_mode' => $request->input('ranking_mode'),
            ]);
        }

        $consumerSession->load('preference');
        $this->runPersonalSaw($consumerSession, $ahpSession, $sawService, $rankingService);

        return redirect()->route('wizard.results', $token)
            ->with('status', 'Pengaturan filter dan perhitungan SAW personal berhasil diperbarui.');
    }

    /**
     * Full Mathematical Calculation Details for the Consumer's Personal AHP & SAW Session.
     */
    public function showCalculations(Request $request, string $token): View|RedirectResponse
    {
        $consumerSession = $this->resolveOwnedSession($request, $token);
        $ahpSession = $consumerSession->ahpSession;
        $sawSession = $consumerSession->sawSession;

        if (! $ahpSession || ! $ahpSession->is_consistent || ! $sawSession) {
            return redirect()->route('wizard.ahp', $token);
        }

        return view('public.wizard.calculations', compact('consumerSession', 'ahpSession', 'sawSession'));
    }
}
