<?php

namespace App\Services;

use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\Product;
use App\Models\ProductEvaluation;
use InvalidArgumentException;

class SawService
{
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

        if (array_diff_key($weightsByCode, $criteriaMeta)) {
            throw new InvalidArgumentException('Bobot untuk kriteria tidak dikenal.');
        }
        $weightSum = 0.0;
        foreach ($criteriaMeta as $cCode => $meta) {
            if (! in_array($meta['attribute'] ?? null, ['benefit', 'cost'], true)) {
                throw new InvalidArgumentException("Atribut kriteria {$cCode} harus benefit atau cost.");
            }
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
                    if (floor($xij) !== $xij) {
                        throw new InvalidArgumentException("Skor {$code} {$cCode} wajib bilangan bulat sesuai rubrik.");
                    }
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

        if (! $datasetVersion->exists || ($ahpSession->consumer_session_id !== null
            && (int) $ahpSession->consumerSession?->dataset_version_id !== (int) $datasetVersion->id)) {
            throw new InvalidArgumentException('Versi dataset tidak sesuai dengan sesi konsumen.');
        }

        $criteriaModels = Criterion::where('is_active', true)->orderBy('display_order')->get();
        if ($criteriaModels->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada master kriteria aktif di database.');
        }

        $ahpSession->load('criterionWeights');
        $weightMapById = $ahpSession->criterionWeights->pluck('weight', 'criterion_id');

        $criteriaMeta = [];
        $weightsByCode = [];
        $overrideWeights = $options['override_weights_by_code'] ?? null;

        if ($overrideWeights !== null && (! is_array($overrideWeights)
            || array_diff(array_keys($overrideWeights), $criteriaModels->pluck('code')->all()))) {
            throw new InvalidArgumentException('Bobot skenario tidak valid.');
        }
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
                $weightsByCode[$criterion->code] = $overrideWeights[$criterion->code];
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
            if (! is_numeric($ev->score) || ! is_finite((float) $ev->score)) {
                throw new InvalidArgumentException("Skor kosong atau tidak sah untuk {$cCode}.");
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

        $skinFilter = $options['skin_filter'] ?? null;
        $claims = match ($skinFilter) {
            'oily' => ['khusus kulit berminyak', 'kulit kombinasi dan berminyak', 'semua jenis kulit'],
            'combination_oily' => ['kulit kombinasi dan berminyak', 'semua jenis kulit'],
            'other' => ['semua jenis kulit'],
            default => [],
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
            $passesSkin = ! $claims || in_array(strtolower(trim((string) $product->skin_type_claim)), $claims, true);
            $passesFilterMap[$product->code] = $passesBrand && $passesBudget && $passesSkin;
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
                'skin_filter' => $skinFilter,
                'preferred_brand_ids' => $noBrandPreference ? [] : $preferredBrandIds,
                'no_brand_preference' => $noBrandPreference,
                'budget_max_per_100ml' => $budgetMax,
                'max_c2_rubric_score' => $maxC2RubricScore,
                'price_filter_applied' => ($budgetMax !== null),
                'price_filter_notice' => $budgetMax === null ? null : 'Jika harga aktual per 100 ml belum tersedia, filter menggunakan perkiraan kategori C2, bukan harga aktual.',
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
}
