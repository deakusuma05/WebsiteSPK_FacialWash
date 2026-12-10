<?php

namespace App\Services;

use App\Models\AhpSession;
use App\Models\ConsumerSession;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\Product;
use App\Models\ProductEvaluation;
use App\Models\RankingResult;
use App\Models\SawDetail;
use App\Models\SawSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SawService
{
    public const EXPECTED_CRITERIA_CODES = ['C1', 'C2', 'C3', 'C4', 'C5'];
    public const EXPECTED_ALTERNATIVE_COUNT = 30;
    public const SCORE_TIE_TOLERANCE = 1e-10;
    public const WEIGHT_SUM_TOLERANCE = 1e-6;

    protected RankingService $rankingService;

    public function __construct(
        protected AhpService $ahpService,
        ?RankingService $rankingService = null
    ) {
        $this->rankingService = $rankingService ?? new RankingService();
    }

    /**
     * Pure mathematical SAW engine over an in-memory array of alternatives, criteria metadata, and weights.
     * Dynamically computes Benefit (Max) and Cost (Min) dividers — never hardcoded.
     *
     * @param  list<array<string, mixed>>  $alternatives
     * @param  array<string, array<string, mixed>>  $criteriaMeta  Keyed by criterion code
     * @param  array<string, float|int>  $weightsByCode  Keyed by criterion code
     * @return array<string, mixed>
     */
    public function calculateArray(
        array $alternatives,
        array $criteriaMeta,
        array $weightsByCode,
        bool $enforceRubricBounds = true
    ): array {
        if (empty($criteriaMeta)) {
            throw new InvalidArgumentException('Definisi kriteria tidak boleh kosong untuk perhitungan SAW.');
        }

        // Validate weights exist for every active criterion and sum to ~1.0
        $weightSum = 0.0;
        foreach ($criteriaMeta as $cCode => $meta) {
            if (! array_key_exists($cCode, $weightsByCode) || ! is_numeric($weightsByCode[$cCode])) {
                throw new InvalidArgumentException("Bobot kriteria {$cCode} tidak ditemukan atau bukan angka.");
            }
            $w = (float) $weightsByCode[$cCode];
            if (! is_finite($w) || $w < 0.0) {
                throw new InvalidArgumentException("Bobot kriteria {$cCode} tidak boleh negatif.");
            }
            $weightSum += $w;
        }

        if (abs($weightSum - 1.0) > self::WEIGHT_SUM_TOLERANCE) {
            throw new InvalidArgumentException(
                sprintf('Total bobot kriteria harus sama dengan 1 (diterima: %.8f).', $weightSum)
            );
        }

        if (empty($alternatives)) {
            return [
                'dividers' => [],
                'decision_matrix' => [],
                'normalized_matrix' => [],
                'contribution_matrix' => [],
                'items' => [],
            ];
        }

        $seenAltCodes = [];
        $scoresByCriterion = array_fill_keys(array_keys($criteriaMeta), []);
        $decisionMatrix = [];

        foreach ($alternatives as $alt) {
            $code = trim((string) ($alt['code'] ?? ''));
            if ($code === '') {
                throw new InvalidArgumentException('Terdapat alternatif tanpa kode produk.');
            }
            if (isset($seenAltCodes[$code])) {
                throw new InvalidArgumentException("Duplikasi kode alternatif {$code} pada cakupan perhitungan SAW.");
            }
            $seenAltCodes[$code] = true;

            $scores = $alt['scores'] ?? null;
            if (! is_array($scores)) {
                throw new InvalidArgumentException("Alternatif {$code} tidak memiliki data penilaian kriteria.");
            }

            if (count($scores) !== count($criteriaMeta)) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Data penilaian alternatif %s tidak lengkap (%d dari %d kriteria terisi).',
                        $code,
                        count($scores),
                        count($criteriaMeta)
                    )
                );
            }

            $decisionMatrix[$code] = [];
            foreach ($criteriaMeta as $cCode => $meta) {
                if (! array_key_exists($cCode, $scores) || $scores[$cCode] === null || $scores[$cCode] === '' || ! is_numeric($scores[$cCode])) {
                    throw new InvalidArgumentException("Nilai alternatif {$code} pada kriteria {$cCode} kosong (null) atau tidak valid.");
                }

                $xij = (float) $scores[$cCode];
                if (! is_finite($xij) || $xij <= 0.0) {
                    throw new InvalidArgumentException(
                        "Nilai alternatif {$code} pada kriteria {$cCode} harus lebih besar dari 0 untuk mencegah pembagian dengan nol (diterima: {$xij})."
                    );
                }

                if ($enforceRubricBounds && isset($meta['scale_min'], $meta['scale_max'])) {
                    $minScale = (float) $meta['scale_min'];
                    $maxScale = (float) $meta['scale_max'];
                    if ($xij < $minScale - 1e-9 || $xij > $maxScale + 1e-9) {
                        throw new InvalidArgumentException(
                            "Skor alternatif {$code} pada kriteria {$cCode} ({$xij}) berada di luar skala rubrik [{$minScale}..{$maxScale}]."
                        );
                    }
                }

                $decisionMatrix[$code][$cCode] = $xij;
                $scoresByCriterion[$cCode][] = $xij;
            }
        }

        // Dynamic Benefit (Max) and Cost (Min) Dividers — NEVER hardcoded!
        $dividers = [];
        foreach ($criteriaMeta as $cCode => $meta) {
            $colValues = $scoresByCriterion[$cCode];
            $divider = strtolower((string) $meta['attribute']) === 'benefit'
                ? max($colValues)
                : min($colValues);

            if ($divider <= 0.0 || ! is_finite($divider)) {
                throw new InvalidArgumentException("Pembagi normalisasi kriteria {$cCode} bernilai nol atau tidak valid.");
            }
            $dividers[$cCode] = (float) $divider;
        }

        // Normalization Rij & Weighted Contributions Wj * Rij & Preference Score Vi
        $normalizedMatrix = [];
        $contributionMatrix = [];
        $items = [];

        foreach ($alternatives as $alt) {
            $code = (string) $alt['code'];
            $normalizedRow = [];
            $contribRow = [];
            $vi = 0.0;

            foreach ($criteriaMeta as $cCode => $meta) {
                $xij = $decisionMatrix[$code][$cCode];
                $dj = $dividers[$cCode];

                $rij = strtolower((string) $meta['attribute']) === 'benefit'
                    ? ($xij / $dj)
                    : ($dj / $xij);

                $wj = (float) $weightsByCode[$cCode];
                $contrib = $wj * $rij;

                $normalizedRow[$cCode] = $rij;
                $contribRow[$cCode] = $contrib;
                $vi += $contrib;
            }

            $normalizedMatrix[$code] = $normalizedRow;
            $contributionMatrix[$code] = $contribRow;

            $items[$code] = [
                'product_id' => $alt['product_id'] ?? null,
                'code' => $code,
                'numeric_order' => (int) ($alt['numeric_order'] ?? (int) ltrim($code, 'A')),
                'name' => $alt['name'],
                'brand_name' => $alt['brand_name'] ?? null,
                'raw_scores' => $decisionMatrix[$code],
                'normalized' => $normalizedRow,
                'contributions' => $contribRow,
                'preference_score' => $vi,
            ];
        }

        return [
            'dividers' => $dividers,
            'decision_matrix' => $decisionMatrix,
            'normalized_matrix' => $normalizedMatrix,
            'contribution_matrix' => $contributionMatrix,
            'items' => $items,
        ];
    }

    /**
     * Evaluate SAW on the shared database decision matrix for a specific DatasetVersion and consistent AhpSession.
     *
     * Supports two ranking modes:
     * - 'all_products': Computes SAW over all active products; optional filters only flag passes_display_filter.
     * - 'filtered_only': Filters alternatives BEFORE computing dynamic dividers and SAW normalization.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function evaluateDataset(
        DatasetVersion $datasetVersion,
        AhpSession $ahpSession,
        array $options = []
    ): array {
        $this->ahpService->assertConsistentForSaw($ahpSession);

        $criteriaModels = Criterion::where('is_active', true)->orderBy('display_order')->get();
        if ($criteriaModels->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada master kriteria aktif di database.');
        }

        $ahpSession->loadMissing('criterionWeights');
        $weightMapById = $ahpSession->criterionWeights->pluck('weight', 'criterion_id');

        $criteriaMeta = [];
        $weightsByCode = [];
        $overrideWeights = $options['override_weights_by_code'] ?? null;

        foreach ($criteriaModels as $criterion) {
            $criteriaMeta[$criterion->code] = [
                'id' => $criterion->id,
                'code' => $criterion->code,
                'name' => $criterion->name,
                'attribute' => $criterion->attribute,
                'scale_min' => $criterion->scale_min,
                'scale_max' => $criterion->scale_max,
            ];

            if (is_array($overrideWeights) && array_key_exists($criterion->code, $overrideWeights)) {
                $weightsByCode[$criterion->code] = (float) $overrideWeights[$criterion->code];
            } else {
                if (! $weightMapById->has($criterion->id)) {
                    throw new InvalidArgumentException(
                        "Sesi AHP {$ahpSession->session_code} tidak memiliki bobot untuk kriteria {$criterion->code}."
                    );
                }
                $weightsByCode[$criterion->code] = (float) $weightMapById->get($criterion->id);
            }
        }

        $productsQuery = Product::with('brand')
            ->where('is_active', true)
            ->orderBy('numeric_order');

        if (! empty($options['product_ids'])) {
            $productsQuery->whereIn('id', $options['product_ids']);
        }

        $allActiveProducts = $productsQuery->get();
        if ($allActiveProducts->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada produk aktif yang dapat dievaluasi.');
        }

        $evaluations = ProductEvaluation::where('dataset_version_id', $datasetVersion->id)
            ->whereIn('product_id', $allActiveProducts->pluck('id'))
            ->get();

        $criterionCodeById = $criteriaModels->pluck('code', 'id');
        $evalMap = [];
        foreach ($evaluations as $ev) {
            $cCode = $criterionCodeById->get($ev->criterion_id);
            if (! $cCode) {
                continue;
            }
            if (isset($evalMap[$ev->product_id][$cCode])) {
                throw new InvalidArgumentException("Duplikasi nilai evaluasi untuk produk ID {$ev->product_id} kriteria {$cCode}.");
            }
            $evalMap[$ev->product_id][$cCode] = (float) $ev->score;
        }

        $rankingMode = (string) ($options['ranking_mode'] ?? 'all_products');
        if (! in_array($rankingMode, ['all_products', 'filtered_only'], true)) {
            throw new InvalidArgumentException("Mode ranking tidak valid: {$rankingMode}.");
        }

        $preferredBrandIds = array_values(array_filter(array_map('intval', (array) ($options['preferred_brand_ids'] ?? []))));
        $noBrandPreference = (bool) ($options['no_brand_preference'] ?? empty($preferredBrandIds));
        $budgetMax = isset($options['budget_max_per_100ml']) && $options['budget_max_per_100ml'] !== null
            ? (int) $options['budget_max_per_100ml']
            : null;

        // Official Kelompok 9 C2 (Harga per 100 ml) rubric mapping:
        // H1 (< Rp25.000) => Skor 1 | H2 (Rp25.000–Rp49.999) => Skor 2 | H3 (Rp50.000–Rp74.999) => Skor 3
        // H4 (Rp75.000–Rp99.999) => Skor 4 | H5 (>= Rp100.000) => Skor 5
        $maxC2RubricScore = match ($budgetMax) {
            25000 => 1,
            50000 => 2,
            75000 => 3,
            100000 => 4,
            default => null,
        };

        $passesFilterMap = [];
        foreach ($allActiveProducts as $product) {
            $passesBrand = $noBrandPreference || empty($preferredBrandIds) || in_array((int) $product->brand_id, $preferredBrandIds, true);
            $passesBudget = true;
            if ($budgetMax !== null) {
                if ($product->hasVerifiedPricePer100Ml()) {
                    $passesBudget = ((float) $product->price_per_100ml_idr) < $budgetMax;
                } elseif ($maxC2RubricScore !== null && isset($evalMap[$product->id]['C2'])) {
                    $passesBudget = ((int) round((float) $evalMap[$product->id]['C2'])) <= $maxC2RubricScore;
                }
            }
            $passesFilterMap[$product->code] = ($passesBrand && $passesBudget);
        }

        $scopedProducts = $rankingMode === 'filtered_only'
            ? $allActiveProducts->filter(fn (Product $p) => $passesFilterMap[$p->code] ?? false)->values()
            : $allActiveProducts;

        $alternativesPayload = [];
        foreach ($scopedProducts as $product) {
            $productScores = $evalMap[$product->id] ?? [];
            if (count($productScores) !== count($criteriaMeta)) {
                throw new InvalidArgumentException(
                    "Matriks keputusan tidak lengkap pada produk {$product->code} ({$product->name}) di versi dataset {$datasetVersion->version_code}."
                );
            }

            $alternativesPayload[] = [
                'product_id' => $product->id,
                'code' => $product->code,
                'numeric_order' => $product->numeric_order,
                'name' => $product->name,
                'brand_name' => $product->brand?->name,
                'scores' => $productScores,
            ];
        }

        $sawComputation = $this->calculateArray(
            $alternativesPayload,
            $criteriaMeta,
            $weightsByCode,
            (bool) ($options['enforce_rubric_bounds'] ?? true)
        );

        $rankings = empty($alternativesPayload)
            ? []
            : $this->rankingService->rankAlternatives(
                $sawComputation,
                $criteriaMeta,
                $rankingMode === 'all_products' ? $passesFilterMap : []
            );

        return [
            'ranking_mode' => $rankingMode,
            'active_filters' => [
                'preferred_brand_ids' => $noBrandPreference ? [] : $preferredBrandIds,
                'no_brand_preference' => $noBrandPreference,
                'budget_max_per_100ml' => $budgetMax,
                'max_c2_rubric_score' => $maxC2RubricScore,
                'price_filter_applied' => ($budgetMax !== null),
                'price_filter_notice' => null,
            ],
            'criteria' => $criteriaMeta,
            'weights' => $weightsByCode,
            'dividers' => $sawComputation['dividers'],
            'decision_matrix' => $sawComputation['decision_matrix'],
            'normalized_matrix' => $sawComputation['normalized_matrix'],
            'contribution_matrix' => $sawComputation['contribution_matrix'],
            'rankings' => $rankings,
        ];
    }

    /**
     * Ensure an AHP calculation result from the active user session is valid,
     * consistent (CR <= 0.10), ordered C1..C5, and has weights summing to ~1.
     *
     * @param  array<string, mixed>|null  $ahpResult
     * @return array<string, float>  Weights keyed by C1..C5
     */
    public function assertValidAhpResultForSaw(?array $ahpResult): array
    {
        if (! is_array($ahpResult) || empty($ahpResult)) {
            throw new InvalidArgumentException('Hasil perhitungan AHP belum tersedia. Selesaikan tahap AHP terlebih dahulu.');
        }

        $cr = $ahpResult['cr'] ?? null;
        $isConsistent = (bool) ($ahpResult['is_consistent'] ?? false);
        if (! is_numeric($cr) || ! $isConsistent || (float) $cr < 0.0 || (float) $cr > AhpService::CONSISTENCY_THRESHOLD) {
            throw new InvalidArgumentException(
                'Perhitungan SAW ditolak karena matriks AHP belum konsisten (CR > 0,10). Silakan perbaiki perbandingan berpasangan AHP.'
            );
        }

        $weightsByCode = [];
        if (is_array($ahpResult['criteria'] ?? null)) {
            foreach ($ahpResult['criteria'] as $row) {
                $code = $row['code'] ?? null;
                $weight = $row['weight'] ?? null;
                if (is_string($code) && is_numeric($weight)) {
                    $weightsByCode[$code] = (float) $weight;
                }
            }
        } elseif (is_array($ahpResult['weights'] ?? null) && count($ahpResult['weights']) === count(self::EXPECTED_CRITERIA_CODES)) {
            foreach (self::EXPECTED_CRITERIA_CODES as $idx => $code) {
                $weightsByCode[$code] = (float) $ahpResult['weights'][$idx];
            }
        }

        return $this->validateWeightsByCode($weightsByCode);
    }

    /**
     * Validate weights map keyed strictly by C1..C5.
     *
     * @param  array<string, float|int>  $weightsByCode
     * @return array<string, float>
     */
    public function validateWeightsByCode(array $weightsByCode): array
    {
        $ordered = [];
        foreach (self::EXPECTED_CRITERIA_CODES as $code) {
            if (! array_key_exists($code, $weightsByCode) || ! is_numeric($weightsByCode[$code])) {
                throw new InvalidArgumentException("Bobot AHP untuk kriteria {$code} tidak ditemukan atau tidak valid.");
            }
            $w = (float) $weightsByCode[$code];
            if (! is_finite($w) || $w < 0.0) {
                throw new InvalidArgumentException("Bobot AHP untuk kriteria {$code} tidak boleh bernilai negatif atau non-numerik.");
            }
            $ordered[$code] = $w;
        }

        $weightSum = array_sum($ordered);
        if (abs($weightSum - 1.0) > self::WEIGHT_SUM_TOLERANCE) {
            throw new InvalidArgumentException(
                sprintf('Total bobot AHP harus mendekati 1 (diterima: %.8f).', $weightSum)
            );
        }

        return $ordered;
    }

    /**
     * Stage 1 & 2: Load the active dataset version, 5 criteria (with database benefit/cost types),
     * and all 30 active products with complete evaluations.
     *
     * @return array{
     *   dataset_version: DatasetVersion,
     *   criteria: Collection<string, Criterion>,
     *   products: Collection<int, Product>,
     *   raw_matrix: array<int, array<string, float>>
     * }
     */
    public function loadDecisionMatrixFromDatabase(?DatasetVersion $datasetVersion = null, bool $enforceStrictAlternativeCount = true): array
    {
        $datasetVersion = $datasetVersion ?? DatasetVersion::current();
        if (! $datasetVersion) {
            throw new InvalidArgumentException('Dataset aktif tidak ditemukan di database.');
        }

        $criteria = Criterion::whereIn('code', self::EXPECTED_CRITERIA_CODES)
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->keyBy('code');

        foreach (self::EXPECTED_CRITERIA_CODES as $code) {
            $criterion = $criteria->get($code);
            if (! $criterion) {
                throw new InvalidArgumentException("Kriteria {$code} tidak ditemukan atau tidak aktif di database.");
            }
            if (! in_array($criterion->attribute, ['benefit', 'cost'], true)) {
                throw new InvalidArgumentException("Jenis atribut kriteria {$code} tidak valid: {$criterion->attribute}.");
            }
        }

        $products = Product::with([
            'brand',
            'evaluations' => fn ($q) => $q->where('dataset_version_id', $datasetVersion->id),
        ])
            ->where('is_active', true)
            ->orderBy('numeric_order')
            ->get();

        if ($products->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada alternatif produk aktif di database.');
        }

        if ($enforceStrictAlternativeCount && $products->count() !== self::EXPECTED_ALTERNATIVE_COUNT) {
            throw new InvalidArgumentException(
                sprintf('Jumlah alternatif aktif harus %d produk, ditemukan %d.', self::EXPECTED_ALTERNATIVE_COUNT, $products->count())
            );
        }

        $rawMatrix = [];
        foreach ($products as $product) {
            $evalsByCriterionId = $product->evaluations->keyBy('criterion_id');
            $rowScores = [];

            foreach (self::EXPECTED_CRITERIA_CODES as $code) {
                $criterion = $criteria->get($code);
                $evaluation = $evalsByCriterionId->get($criterion->id);

                if (! $evaluation || $evaluation->score === null || ! is_numeric($evaluation->score)) {
                    throw new InvalidArgumentException(
                        "Nilai kriteria {$code} untuk produk {$product->code} ({$product->name}) kosong atau tidak valid."
                    );
                }

                $score = (float) $evaluation->score;
                if (! is_finite($score) || $score <= 0.0) {
                    throw new InvalidArgumentException(
                        "Nilai kriteria {$code} untuk produk {$product->code} ({$product->name}) harus positif (> 0) agar tidak terjadi pembagian dengan nol."
                    );
                }

                $rowScores[$code] = $score;
            }

            $rawMatrix[$product->id] = $rowScores;
        }

        return [
            'dataset_version' => $datasetVersion,
            'criteria' => $criteria,
            'products' => $products,
            'raw_matrix' => $rawMatrix,
        ];
    }

    /**
     * Stages 1–5: Execute full SAW normalization, weighted preference calculation (Vi = Sum(Wj * Rij)),
     * and deterministic competition ranking (1, 2, 2, 4) across all 30 alternatives.
     *
     * @param  array<string, float|int>  $weightsByCode
     * @return array<string, mixed>
     */
    public function calculateSaw(
        array $weightsByCode,
        ?DatasetVersion $datasetVersion = null,
        bool $enforceStrictAlternativeCount = true
    ): array {
        $weights = $this->validateWeightsByCode($weightsByCode);
        $loaded = $this->loadDecisionMatrixFromDatabase($datasetVersion, $enforceStrictAlternativeCount);

        /** @var DatasetVersion $version */
        $version = $loaded['dataset_version'];
        /** @var Collection<string, Criterion> $criteria */
        $criteria = $loaded['criteria'];
        /** @var Collection<int, Product> $products */
        $products = $loaded['products'];
        $rawMatrix = $loaded['raw_matrix'];

        $dividers = [];
        foreach (self::EXPECTED_CRITERIA_CODES as $code) {
            /** @var Criterion $criterion */
            $criterion = $criteria->get($code);
            $colValues = array_map(fn (Product $p) => $rawMatrix[$p->id][$code], $products->all());

            if ($criterion->isBenefit()) {
                $divider = max($colValues);
                $rule = 'max';
            } else {
                $divider = min($colValues);
                $rule = 'min';
            }

            if ($divider <= 0.0 || ! is_finite($divider)) {
                throw new InvalidArgumentException("Pembagi normalisasi SAW untuk kriteria {$code} tidak valid ({$divider}).");
            }

            $dividers[$code] = [
                'code' => $code,
                'attribute' => $criterion->attribute,
                'rule' => $rule,
                'value' => (float) $divider,
            ];
        }

        $ahpWeightsMeta = [];
        foreach (self::EXPECTED_CRITERIA_CODES as $code) {
            /** @var Criterion $criterion */
            $criterion = $criteria->get($code);
            $displayName = AhpService::INDIVIDUAL_CRITERIA[$code]['name'] ?? $criterion->name;
            $ahpWeightsMeta[] = [
                'criterion_id' => $criterion->id,
                'code' => $code,
                'name' => $displayName,
                'dataset_name' => $criterion->name,
                'attribute' => $criterion->attribute,
                'weight' => $weights[$code],
                'percentage' => $weights[$code] * 100.0,
            ];
        }

        $decisionMatrixRows = [];
        $normalizedMatrixRows = [];
        $evaluatedItems = [];

        foreach ($products as $product) {
            $rawRow = $rawMatrix[$product->id];
            $normalizedRow = [];
            $contributionsRow = [];
            $preferenceScore = 0.0;

            $dominantCode = null;
            $dominantCriterionId = null;
            $maxContribution = -1.0;

            foreach (self::EXPECTED_CRITERIA_CODES as $code) {
                /** @var Criterion $criterion */
                $criterion = $criteria->get($code);
                $xij = $rawRow[$code];
                $dividerVal = $dividers[$code]['value'];

                if ($xij <= 0.0) {
                    throw new InvalidArgumentException("Nilai {$code} produk {$product->code} harus > 0.");
                }

                $rij = $criterion->isBenefit()
                    ? ($xij / $dividerVal)
                    : ($dividerVal / $xij);

                $contribution = $weights[$code] * $rij;

                $normalizedRow[$code] = $rij;
                $contributionsRow[$code] = $contribution;
                $preferenceScore += $contribution;

                if ($contribution > $maxContribution) {
                    $maxContribution = $contribution;
                    $dominantCode = $code;
                    $dominantCriterionId = $criterion->id;
                }
            }

            $decisionMatrixRows[] = [
                'product_id' => $product->id,
                'code' => $product->code,
                'numeric_order' => $product->numeric_order,
                'name' => $product->name,
                'brand_name' => $product->brand?->name,
                'scores' => $rawRow,
            ];

            $normalizedMatrixRows[] = [
                'product_id' => $product->id,
                'code' => $product->code,
                'numeric_order' => $product->numeric_order,
                'name' => $product->name,
                'brand_name' => $product->brand?->name,
                'normalized' => $normalizedRow,
                'contributions' => $contributionsRow,
            ];

            $evaluatedItems[] = [
                'product_id' => $product->id,
                'code' => $product->code,
                'numeric_order' => $product->numeric_order,
                'name' => $product->name,
                'slug' => $product->slug,
                'brand_name' => $product->brand?->name,
                'skin_type_claim' => $product->skin_type_claim,
                'texture_label' => $product->texture_label,
                'raw_scores' => $rawRow,
                'normalized_scores' => $normalizedRow,
                'contributions' => $contributionsRow,
                'preference_score' => $preferenceScore,
                'dominant_criterion_id' => $dominantCriterionId,
                'dominant_criterion_code' => $dominantCode,
                'dominant_criterion_name' => AhpService::INDIVIDUAL_CRITERIA[$dominantCode]['name'] ?? $dominantCode,
            ];
        }

        usort($evaluatedItems, function (array $a, array $b): int {
            $diff = $b['preference_score'] - $a['preference_score'];
            if (abs($diff) > self::SCORE_TIE_TOLERANCE) {
                return $diff > 0.0 ? 1 : -1;
            }

            return $a['numeric_order'] <=> $b['numeric_order'];
        });

        $count = count($evaluatedItems);
        $tieGroups = 0;
        for ($idx = 0; $idx < $count; $idx++) {
            if ($idx === 0) {
                $evaluatedItems[$idx]['rank'] = 1;
                $evaluatedItems[$idx]['is_tied'] = false;
                continue;
            }

            $prevScore = $evaluatedItems[$idx - 1]['preference_score'];
            $currScore = $evaluatedItems[$idx]['preference_score'];

            if (abs($prevScore - $currScore) <= self::SCORE_TIE_TOLERANCE) {
                $evaluatedItems[$idx]['rank'] = $evaluatedItems[$idx - 1]['rank'];
                $evaluatedItems[$idx]['is_tied'] = true;
                if (! $evaluatedItems[$idx - 1]['is_tied']) {
                    $tieGroups++;
                }
                $evaluatedItems[$idx - 1]['is_tied'] = true;
            } else {
                $evaluatedItems[$idx]['rank'] = $idx + 1;
                $evaluatedItems[$idx]['is_tied'] = false;
            }
        }

        foreach ($evaluatedItems as &$item) {
            $item['explanation_summary'] = sprintf(
                'Peringkat #%d (Vi = %.6f). Kontribusi terbesar berasal dari %s (%s).',
                $item['rank'],
                $item['preference_score'],
                $item['dominant_criterion_code'],
                $item['dominant_criterion_name']
            );
        }
        unset($item);

        return [
            'dataset_version' => [
                'id' => $version->id,
                'version_code' => $version->version_code,
                'name' => $version->name,
            ],
            'ahp_weights' => $ahpWeightsMeta,
            'dividers' => $dividers,
            'decision_matrix' => $decisionMatrixRows,
            'normalized_matrix' => $normalizedMatrixRows,
            'rankings' => $evaluatedItems,
            'top_product' => $evaluatedItems[0] ?? null,
            'summary' => [
                'evaluated_product_count' => $count,
                'criteria_count' => count(self::EXPECTED_CRITERIA_CODES),
                'tie_groups_count' => $tieGroups,
                'tie_rule' => 'Competition ranking (1, 2, 2, 4); tie-breaker sekunder berdasarkan nomor kode produk (A1–A30) menaik.',
                'calculated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * Execute SAW strictly using the active individual user's consistent AHP result,
     * and persist SawSession, SawDetail (150 rows), and RankingResult (30 rows) when DB session exists.
     *
     * @param  array<string, mixed>  $ahpResult
     * @return array<string, mixed>
     */
    public function calculateForIndividualAhpSession(
        array $ahpResult,
        ?string $sessionToken = null,
        ?AhpSession $ahpSession = null
    ): array {
        $weightsByCode = $this->assertValidAhpResultForSaw($ahpResult);

        if ($ahpSession !== null) {
            $this->ahpService->assertConsistentForSaw($ahpSession);
        } elseif ($sessionToken !== null) {
            $consumerSession = ConsumerSession::where('session_token', $sessionToken)->first();
            if ($consumerSession) {
                $ahpSession = AhpSession::where('consumer_session_id', $consumerSession->id)->first();
                if ($ahpSession) {
                    $this->ahpService->assertConsistentForSaw($ahpSession);
                }
            }
        }

        $sawResult = $this->calculateSaw($weightsByCode);

        $sawResult['ahp_meta'] = [
            'lambda_max' => (float) ($ahpResult['lambda_max'] ?? 0.0),
            'ci' => (float) ($ahpResult['ci'] ?? 0.0),
            'ri' => (float) ($ahpResult['ri'] ?? 1.12),
            'cr' => (float) ($ahpResult['cr'] ?? 0.0),
            'is_consistent' => (bool) ($ahpResult['is_consistent'] ?? false),
            'ahp_calculated_at' => $ahpResult['calculated_at'] ?? null,
        ];

        if ($ahpSession !== null) {
            $persistedSaw = $this->persistIndividualSawSession($ahpSession, $sawResult);
            $sawResult['saw_session_id'] = $persistedSaw->id;
            $sawResult['saw_session_code'] = $persistedSaw->session_code;
        }

        return $sawResult;
    }

    /**
     * Persist SawSession, 150 SawDetail rows (with immutable snapshots), and 30 RankingResult rows
     * strictly for one AhpSession.
     *
     * @param  array<string, mixed>  $sawResult
     */
    public function persistIndividualSawSession(AhpSession $ahpSession, array $sawResult): SawSession
    {
        $this->ahpService->assertConsistentForSaw($ahpSession);

        $criteriaByCode = Criterion::whereIn('code', self::EXPECTED_CRITERIA_CODES)
            ->orderBy('display_order')
            ->get()
            ->keyBy('code');

        $weightsByCode = [];
        foreach ($sawResult['ahp_weights'] as $wRow) {
            $weightsByCode[$wRow['code']] = (float) $wRow['weight'];
        }

        $dividersByCode = [];
        foreach ($sawResult['dividers'] as $code => $divRow) {
            $dividersByCode[$code] = (float) $divRow['value'];
        }

        // Build snapshot compatible with admin history inspector as well
        $criteriaSnapshot = [];
        foreach ($criteriaByCode as $c) {
            $criteriaSnapshot[] = [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'attribute' => $c->attribute,
                'scale_min' => $c->scale_min,
                'scale_max' => $c->scale_max,
            ];
        }

        $decisionMatrixByCode = [];
        $normalizedMatrixByCode = [];
        $contributionMatrixByCode = [];
        $snapshotRankings = [];

        foreach ($sawResult['rankings'] as $rankItem) {
            $pCode = (string) $rankItem['code'];
            $decisionMatrixByCode[$pCode] = $rankItem['raw_scores'];
            $normalizedMatrixByCode[$pCode] = $rankItem['normalized_scores'];
            $contributionMatrixByCode[$pCode] = $rankItem['contributions'];
            $snapshotRankings[] = array_merge($rankItem, [
                'rank_position' => (int) $rankItem['rank'],
                'normalized' => $rankItem['normalized_scores'],
                'passes_display_filter' => true,
            ]);
        }

        $snapshot = [
            'generated_at' => now()->toIso8601String(),
            'dataset_version' => $sawResult['dataset_version'],
            'ahp_session' => [
                'id' => $ahpSession->id,
                'session_code' => $ahpSession->session_code,
                'name' => $ahpSession->name,
                'cr' => $ahpSession->cr,
                'is_consistent' => $ahpSession->is_consistent,
                'is_simulation' => $ahpSession->is_simulation,
            ],
            'ranking_mode' => 'all_products',
            'active_filters' => [
                'preferred_brand_ids' => [],
                'no_brand_preference' => true,
                'budget_max_per_100ml' => null,
                'price_filter_applied' => false,
                'price_filter_notice' => null,
            ],
            'evaluated_product_count' => $sawResult['summary']['evaluated_product_count'],
            'criteria' => $criteriaSnapshot,
            'weights' => $weightsByCode,
            'dividers' => $dividersByCode,
            'decision_matrix' => $decisionMatrixByCode,
            'normalized_matrix' => $normalizedMatrixByCode,
            'contribution_matrix' => $contributionMatrixByCode,
            'rankings' => $snapshotRankings,
        ];

        return DB::transaction(function () use ($ahpSession, $sawResult, $criteriaByCode, $weightsByCode, $dividersByCode, $snapshot): SawSession {
            $tokenIdentifier = $ahpSession->consumerSession?->session_token ?? $ahpSession->session_code;
            $shortToken = strtoupper(substr(hash('sha256', (string) $tokenIdentifier), 0, 12));

            $sawSession = SawSession::updateOrCreate(
                ['session_code' => "SAW-USER-{$shortToken}"],
                [
                    'name' => 'SAW Individual Pengguna',
                    'session_type' => 'consumer_personal',
                    'dataset_version_id' => $sawResult['dataset_version']['id'],
                    'ahp_session_id' => $ahpSession->id,
                    'consumer_session_id' => $ahpSession->consumer_session_id,
                    'ranking_mode' => 'all_products',
                    'evaluated_product_count' => $sawResult['summary']['evaluated_product_count'],
                    'active_filters' => null,
                    'dividers' => $dividersByCode,
                    'calculation_snapshot' => $snapshot,
                    'is_simulation' => false,
                    'is_published' => false,
                    'approval_status' => 'approved',
                    'needs_recalculation' => false,
                    'notes' => 'Perhitungan SAW individual berbasis bobot AHP sesi pengguna aktif.',
                ]
            );

            SawDetail::where('saw_session_id', $sawSession->id)->delete();
            RankingResult::where('saw_session_id', $sawSession->id)->delete();

            $now = now();
            $detailRows = [];
            $rankingRows = [];

            foreach ($sawResult['rankings'] as $rankItem) {
                $productId = $rankItem['product_id'];
                $productCode = (string) $rankItem['code'];
                $productName = (string) $rankItem['name'];
                $brandName = $rankItem['brand_name'] ?? null;

                foreach (self::EXPECTED_CRITERIA_CODES as $code) {
                    $criterion = $criteriaByCode->get($code);
                    $detailRows[] = [
                        'saw_session_id' => $sawSession->id,
                        'product_id' => $productId,
                        'product_code_snapshot' => $productCode,
                        'product_name_snapshot' => $productName,
                        'criterion_id' => $criterion->id,
                        'raw_score' => (float) $rankItem['raw_scores'][$code],
                        'divider_value' => $dividersByCode[$code],
                        'normalized_value' => (float) $rankItem['normalized_scores'][$code],
                        'weight_used' => $weightsByCode[$code],
                        'contribution_value' => (float) $rankItem['contributions'][$code],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $rankingRows[] = [
                    'saw_session_id' => $sawSession->id,
                    'product_id' => $productId,
                    'product_code_snapshot' => $productCode,
                    'product_name_snapshot' => $productName,
                    'brand_name_snapshot' => $brandName,
                    'preference_score' => (float) $rankItem['preference_score'],
                    'rank_position' => (int) $rankItem['rank'],
                    'is_tied' => (bool) $rankItem['is_tied'],
                    'passes_display_filter' => true,
                    'dominant_criterion_id' => $rankItem['dominant_criterion_id'],
                    'explanation_summary' => $rankItem['explanation_summary'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            SawDetail::insert($detailRows);
            RankingResult::insert($rankingRows);

            if ($ahpSession->consumerSession) {
                $ahpSession->consumerSession->update([
                    'status' => 'saw_completed',
                    'current_step' => 2,
                    'completed_at' => $now,
                ]);
            }

            return $sawSession->fresh(['rankingResults', 'details']);
        });
    }
}
