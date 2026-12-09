<?php

namespace App\Services;

use App\Models\AhpSession;
use App\Models\ConsumerSession;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\Product;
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

    public function __construct(
        protected AhpService $ahpService
    ) {}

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

        // Stage 2 & 3: Compute dynamic dividers (Max for Benefit, Min for Cost) from active dataset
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

        // Build structured AHP weights metadata using the approved display labels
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

        // Stage 3 & 4: Normalize Rij and compute Vi = Sum(Wj * Rij) in full IEEE 754 precision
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

        // Stage 5: Sort descending by preference_score, deterministic tie-breaker by numeric_order ascending (A1..A30)
        usort($evaluatedItems, function (array $a, array $b): int {
            $diff = $b['preference_score'] - $a['preference_score'];
            if (abs($diff) > self::SCORE_TIE_TOLERANCE) {
                return $diff > 0.0 ? 1 : -1;
            }

            return $a['numeric_order'] <=> $b['numeric_order'];
        });

        // Assign competition ranking (1, 2, 2, 4) and mark all tied items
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
     * Persist SawSession, 150 SawDetail rows, and 30 RankingResult rows strictly for one AhpSession.
     *
     * @param  array<string, mixed>  $sawResult
     */
    public function persistIndividualSawSession(AhpSession $ahpSession, array $sawResult): SawSession
    {
        $this->ahpService->assertConsistentForSaw($ahpSession);

        $criteriaByCode = Criterion::whereIn('code', self::EXPECTED_CRITERIA_CODES)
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

        return DB::transaction(function () use ($ahpSession, $sawResult, $criteriaByCode, $weightsByCode, $dividersByCode): SawSession {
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

                foreach (self::EXPECTED_CRITERIA_CODES as $code) {
                    $criterion = $criteriaByCode->get($code);
                    $detailRows[] = [
                        'saw_session_id' => $sawSession->id,
                        'product_id' => $productId,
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
