<?php

namespace App\Services;

use App\Models\AhpSession;
use App\Models\ConsumerSession;
use App\Models\Criterion;
use App\Models\CriterionWeight;
use App\Models\DatasetVersion;
use App\Models\PairwiseComparison;
use App\Models\SawSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AhpService
{
    /**
     * Saaty Random Consistency Index (RI) table for n = 1..15.
     * Matches reference documentation and Excel workbook (RI = 1.12 for n = 5).
     */
    public const RANDOM_INDEX = [
        1 => 0.00,
        2 => 0.00,
        3 => 0.58,
        4 => 0.90,
        5 => 1.12,
        6 => 1.24,
        7 => 1.32,
        8 => 1.41,
        9 => 1.45,
        10 => 1.49,
        11 => 1.51,
        12 => 1.48,
        13 => 1.56,
        14 => 1.57,
        15 => 1.59,
    ];

    public const CONSISTENCY_THRESHOLD = 0.10;
    public const DIAGONAL_TOLERANCE = 1e-11;
    public const RECIPROCAL_TOLERANCE = 1e-8;
    public const NEGATIVE_CI_NOISE_TOLERANCE = 1e-11;
    public const WEIGHT_SUM_TOLERANCE = 1e-10;

    /**
     * Five fixed AHP criteria agreed for individual user evaluation.
     */
    public const INDIVIDUAL_CRITERIA = [
        'C1' => [
            'code' => 'C1',
            'name' => 'Kesesuaian Jenis Kulit',
            'description' => 'Kecocokan produk facial wash terhadap kebutuhan kulit berminyak.',
            'attribute' => 'benefit',
        ],
        'C2' => [
            'code' => 'C2',
            'name' => 'Harga',
            'description' => 'Keterjangkauan harga produk per 100 ml.',
            'attribute' => 'cost',
        ],
        'C3' => [
            'code' => 'C3',
            'name' => 'Kandungan Bahan Aktif',
            'description' => 'Kandungan bahan aktif yang bermanfaat untuk mengontrol minyak dan jerawat.',
            'attribute' => 'benefit',
        ],
        'C4' => [
            'code' => 'C4',
            'name' => 'Popularitas Merek',
            'description' => 'Tingkat pengenalan dan kepercayaan konsumen terhadap merek produk.',
            'attribute' => 'benefit',
        ],
        'C5' => [
            'code' => 'C5',
            'name' => 'Tekstur',
            'description' => 'Kenyamanan tekstur facial wash saat diaplikasikan pada wajah.',
            'attribute' => 'benefit',
        ],
    ];

    /**
     * Saaty fundamental pairwise comparison scale (1-9).
     */
    public const SAATY_SCALES = [
        1 => 'Sama penting',
        2 => 'Di antara sama dan sedikit lebih penting',
        3 => 'Sedikit lebih penting',
        4 => 'Di antara sedikit dan lebih penting',
        5 => 'Lebih penting',
        6 => 'Di antara lebih dan sangat penting',
        7 => 'Sangat lebih penting',
        8 => 'Di antara sangat dan mutlak lebih penting',
        9 => 'Mutlak lebih penting',
    ];

    /**
     * Return ordered list of the five fixed AHP criteria.
     *
     * @return list<array{code:string, name:string, description:string, attribute:string}>
     */
    public function getIndividualCriteria(): array
    {
        return array_values(self::INDIVIDUAL_CRITERIA);
    }

    /**
     * Return Saaty scale labels keyed by integer 1..9.
     *
     * @return array<int, string>
     */
    public function getSaatyScales(): array
    {
        return self::SAATY_SCALES;
    }

    /**
     * Return the 10 unique upper-triangle pairwise comparison definitions for C1..C5.
     *
     * @return list<array{key:string, index:int, left_code:string, left_name:string, right_code:string, right_name:string}>
     */
    public function getIndividualPairDefinitions(): array
    {
        $criteria = $this->getIndividualCriteria();
        $n = count($criteria);
        $definitions = [];
        $index = 1;

        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $left = $criteria[$i];
                $right = $criteria[$j];
                $definitions[] = [
                    'key' => "{$left['code']}_{$right['code']}",
                    'index' => $index++,
                    'left_code' => $left['code'],
                    'left_name' => $left['name'],
                    'right_code' => $right['code'],
                    'right_name' => $right['name'],
                ];
            }
        }

        return $definitions;
    }

    /**
     * Expected number of upper-triangle pairwise comparisons: n(n - 1) / 2.
     */
    public function expectedPairCount(int $n): int
    {
        if ($n < 2) {
            throw new InvalidArgumentException('Jumlah kriteria minimal 2 untuk perbandingan berpasangan AHP.');
        }

        return intdiv($n * ($n - 1), 2);
    }

    /**
     * Build a full n x n reciprocal pairwise matrix from upper-triangle questionnaire answers.
     *
     * @param  list<string>  $orderedCodes  e.g. ['C1', 'C2', 'C3', 'C4', 'C5']
     * @param  array<int, array{left:string, right:string, selected_side:string, scale:int|float}>  $pairs
     * @return array<int, array<int, float>>
     */
    public function buildMatrixFromQuestionnairePairs(
        array $orderedCodes,
        array $pairs,
        bool $enforceIntegerSaatyScale = true
    ): array {
        $n = count($orderedCodes);
        $expectedCount = $this->expectedPairCount($n);

        if (count($pairs) !== $expectedCount) {
            throw new InvalidArgumentException(
                "Jumlah pasangan perbandingan harus tepat {$expectedCount} untuk {$n} kriteria, diterima " . count($pairs) . '.'
            );
        }

        $codeIndex = array_flip(array_values($orderedCodes));
        $matrix = [];
        for ($i = 0; $i < $n; $i++) {
            $matrix[$i] = array_fill(0, $n, 0.0);
            $matrix[$i][$i] = 1.0;
        }

        $seenPairs = [];
        foreach ($pairs as $pair) {
            $left = $pair['left'] ?? null;
            $right = $pair['right'] ?? null;
            $side = $pair['selected_side'] ?? null;
            $scaleRaw = $pair['scale'] ?? null;

            if (! is_string($left) || ! is_string($right) || ! isset($codeIndex[$left], $codeIndex[$right])) {
                throw new InvalidArgumentException('Kode kriteria pada pasangan perbandingan tidak valid atau kosong.');
            }

            $i = $codeIndex[$left];
            $j = $codeIndex[$right];
            if ($i === $j) {
                throw new InvalidArgumentException("Pasangan diagonal ({$left} vs {$right}) tidak boleh diinput manual.");
            }
            if ($i > $j) {
                throw new InvalidArgumentException("Urutan pasangan harus segitiga atas ({$left} vs {$right} terbalik).");
            }

            $pairKey = "{$i}:{$j}";
            if (isset($seenPairs[$pairKey])) {
                throw new InvalidArgumentException("Duplikasi pasangan perbandingan {$left} vs {$right}.");
            }
            $seenPairs[$pairKey] = true;

            if (! in_array($side, ['left', 'equal', 'right'], true)) {
                throw new InvalidArgumentException("Pilihan sisi kepentingan tidak valid untuk {$left} vs {$right}.");
            }

            if ($scaleRaw === null || $scaleRaw === '' || ! is_numeric($scaleRaw)) {
                throw new InvalidArgumentException("Nilai skala Saaty kosong atau tidak valid pada {$left} vs {$right}.");
            }

            $scale = (float) $scaleRaw;
            if ($enforceIntegerSaatyScale) {
                $intScale = (int) round($scale);
                if (abs($scale - $intScale) > 1e-9 || $intScale < 1 || $intScale > 9) {
                    throw new InvalidArgumentException(
                        "Skala Saaty harus berupa bilangan bulat 1 sampai 9 pada {$left} vs {$right} (diterima: {$scaleRaw})."
                    );
                }
                if ($side === 'equal' && $intScale !== 1) {
                    throw new InvalidArgumentException(
                        "Jika memilih sama penting pada {$left} vs {$right}, skala harus bernilai 1."
                    );
                }
                $scale = (float) $intScale;
            } elseif ($scale <= 0.0 || ! is_finite($scale)) {
                throw new InvalidArgumentException("Nilai perbandingan harus positif pada {$left} vs {$right}.");
            }

            $aij = match ($side) {
                'equal' => 1.0,
                'left' => $scale,
                'right' => 1.0 / $scale,
            };

            $matrix[$i][$j] = $aij;
            $matrix[$j][$i] = 1.0 / $aij;
        }

        if (count($seenPairs) !== $expectedCount) {
            throw new InvalidArgumentException('Seluruh pasangan kriteria wajib terisi lengkap.');
        }

        return $matrix;
    }

    /**
     * Validate a square reciprocal AHP matrix strictly.
     *
     * @param  array<int, array<int, float|int>>  $matrix
     */
    public function validateMatrix(array $matrix): void
    {
        $n = count($matrix);
        if ($n < 2 || $n > 15) {
            throw new InvalidArgumentException("Ukuran matriks AHP harus antara 2 hingga 15 kriteria (diterima: {$n}).");
        }

        for ($i = 0; $i < $n; $i++) {
            if (! isset($matrix[$i]) || ! is_array($matrix[$i]) || count($matrix[$i]) !== $n) {
                throw new InvalidArgumentException('Matriks AHP harus berbentuk persegi n x n.');
            }

            for ($j = 0; $j < $n; $j++) {
                $val = $matrix[$i][$j];
                if ($val === null || $val === '' || ! is_numeric($val)) {
                    throw new InvalidArgumentException("Elemen matriks pada baris {$i} kolom {$j} kosong atau bukan angka.");
                }

                $fVal = (float) $val;
                if (! is_finite($fVal) || $fVal <= 0.0) {
                    throw new InvalidArgumentException("Elemen matriks pada [{$i}][{$j}] harus bernilai positif.");
                }

                if ($i === $j && abs($fVal - 1.0) > self::DIAGONAL_TOLERANCE) {
                    throw new InvalidArgumentException("Elemen diagonal [{$i}][{$i}] wajib bernilai 1.");
                }
            }
        }

        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $product = ((float) $matrix[$i][$j]) * ((float) $matrix[$j][$i]);
                if (abs($product - 1.0) > self::RECIPROCAL_TOLERANCE) {
                    throw new InvalidArgumentException(
                        sprintf('Matriks melanggar sifat reciprocal pada [%d][%d] * [%d][%d] = %.10f.', $i, $j, $j, $i, $product)
                    );
                }
            }
        }
    }

    /**
     * Run full AHP calculation on a validated n x n matrix with full IEEE 754 precision.
     *
     * @param  array<int, array<int, float|int>>  $rawMatrix
     * @param  list<string>|null  $criteriaCodes
     * @return array<string, mixed>
     */
    public function calculateMatrix(array $rawMatrix, ?array $criteriaCodes = null): array
    {
        $this->validateMatrix($rawMatrix);

        $n = count($rawMatrix);
        $codes = $criteriaCodes ?? array_map(fn ($idx) => 'C' . ($idx + 1), range(0, $n - 1));

        $matrix = [];
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $matrix[$i][$j] = (float) $rawMatrix[$i][$j];
            }
        }

        // Step 2: Column sums
        $columnSums = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            $colSum = 0.0;
            for ($i = 0; $i < $n; $i++) {
                $colSum += $matrix[$i][$j];
            }
            if ($colSum <= 0.0) {
                throw new InvalidArgumentException("Jumlah kolom ke-{$j} tidak valid.");
            }
            $columnSums[$j] = $colSum;
        }

        // Step 3 & 4: Normalized matrix & priority weights (row averages)
        $normalizedMatrix = [];
        $rowSums = [];
        $weights = [];
        for ($i = 0; $i < $n; $i++) {
            $rowSum = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $nij = $matrix[$i][$j] / $columnSums[$j];
                $normalizedMatrix[$i][$j] = $nij;
                $rowSum += $nij;
            }
            $rowSums[$i] = $rowSum;
            $weights[$i] = $rowSum / $n;
        }

        $weightSum = array_sum($weights);
        if (abs($weightSum - 1.0) > self::WEIGHT_SUM_TOLERANCE) {
            throw new InvalidArgumentException(sprintf('Total bobot prioritas tidak sama dengan 1 (%.12f).', $weightSum));
        }

        // Step 5 & 6: Weighted sum matrix/vector (A * W) and Consistency Vector ((A * W)_i / W_i)
        $weightedProductMatrix = [];
        $weightedSumVector = [];
        $consistencyVector = [];
        for ($i = 0; $i < $n; $i++) {
            $sum = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $mij = $matrix[$i][$j] * $weights[$j];
                $weightedProductMatrix[$i][$j] = $mij;
                $sum += $mij;
            }
            if ($weights[$i] <= 0.0) {
                throw new InvalidArgumentException("Bobot kriteria ke-{$i} bernilai nol atau negatif.");
            }
            $weightedSumVector[$i] = $sum;
            $consistencyVector[$i] = $sum / $weights[$i];
        }

        // Step 7: Lambda max
        $lambdaMax = array_sum($consistencyVector) / $n;

        // Step 8: CI = (lambda_max - n) / (n - 1), WITHOUT abs() masking!
        $rawCi = ($lambdaMax - $n) / ($n - 1);
        if ($rawCi < -self::NEGATIVE_CI_NOISE_TOLERANCE) {
            throw new InvalidArgumentException(
                sprintf('Consistency Index (CI) bernilai negatif signifikan (%.10f); matriks tidak valid.', $rawCi)
            );
        }
        $ci = $rawCi < 0.0 ? 0.0 : $rawCi;

        // Step 9 & 10: RI and CR
        $ri = self::RANDOM_INDEX[$n] ?? throw new InvalidArgumentException("Nilai RI tidak terdefinisi untuk n={$n}.");
        $cr = $ri > 0.0 ? ($ci / $ri) : 0.0;

        if ($cr < -self::NEGATIVE_CI_NOISE_TOLERANCE) {
            throw new InvalidArgumentException(
                sprintf('Consistency Ratio (CR) bernilai negatif signifikan (%.10f); perhitungan ditolak.', $cr)
            );
        }

        // Step 11: Consistency check (0 <= CR <= 0.10)
        $isConsistent = ($cr >= 0.0 && $cr <= self::CONSISTENCY_THRESHOLD);

        $inconsistentSuggestions = ! $isConsistent
            ? $this->detectInconsistentTriads($matrix, $codes)
            : [];

        return [
            'n' => $n,
            'criteria_codes' => $codes,
            'matrix' => $matrix,
            'column_sums' => $columnSums,
            'normalized_matrix' => $normalizedMatrix,
            'normalized_row_sums' => $rowSums,
            'weights' => $weights,
            'weight_sum' => $weightSum,
            'weighted_product_matrix' => $weightedProductMatrix,
            'weighted_sum_vector' => $weightedSumVector,
            'consistency_vector' => $consistencyVector,
            'lambda_max' => $lambdaMax,
            'ci' => $ci,
            'ri' => $ri,
            'cr' => $cr,
            'is_consistent' => $isConsistent,
            'inconsistency_suggestions' => $inconsistentSuggestions,
        ];
    }

    /**
     * Identify inconsistent triads (i, j, k) and rank pairwise comparisons most responsible for high CR,
     * WITHOUT modifying any user judgment automatically.
     *
     * @param  array<int, array<int, float>>  $matrix
     * @param  list<string>  $codes
     * @return array<string, mixed>
     */
    public function detectInconsistentTriads(array $matrix, array $codes): array
    {
        $n = count($matrix);
        $triads = [];
        $pairScores = [];

        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                for ($k = $j + 1; $k < $n; $k++) {
                    $impliedIk = $matrix[$i][$j] * $matrix[$j][$k];
                    $actualIk = $matrix[$i][$k];
                    $ratio = max($impliedIk / $actualIk, $actualIk / $impliedIk);
                    $logError = abs(log($impliedIk / $actualIk));

                    if ($ratio > 1.5) {
                        $triads[] = [
                            'criteria' => [$codes[$i], $codes[$j], $codes[$k]],
                            'a_ij' => $matrix[$i][$j],
                            'a_jk' => $matrix[$j][$k],
                            'implied_a_ik' => $impliedIk,
                            'actual_a_ik' => $actualIk,
                            'discrepancy_ratio' => $ratio,
                            'log_error' => $logError,
                        ];

                        foreach ([[$i, $j], [$j, $k], [$i, $k]] as [$p, $q]) {
                            $key = "{$codes[$p]}:{$codes[$q]}";
                            if (! isset($pairScores[$key])) {
                                $pairScores[$key] = [
                                    'left' => $codes[$p],
                                    'right' => $codes[$q],
                                    'current_value' => $matrix[$p][$q],
                                    'total_log_error' => 0.0,
                                    'max_discrepancy_ratio' => 1.0,
                                    'triad_count' => 0,
                                ];
                            }
                            $pairScores[$key]['total_log_error'] += $logError;
                            $pairScores[$key]['max_discrepancy_ratio'] = max($pairScores[$key]['max_discrepancy_ratio'], $ratio);
                            $pairScores[$key]['triad_count']++;
                        }
                    }
                }
            }
        }

        usort($triads, fn ($a, $b) => $b['discrepancy_ratio'] <=> $a['discrepancy_ratio']);
        $recommendedPairs = array_values($pairScores);
        usort($recommendedPairs, fn ($a, $b) => $b['total_log_error'] <=> $a['total_log_error']);

        return [
            'top_triads' => array_slice($triads, 0, 3),
            'recommended_pairs_to_review' => array_slice($recommendedPairs, 0, 3),
        ];
    }

    /**
     * Load an AhpSession's pairwise comparisons from MySQL, compute all AHP steps,
     * persist CriterionWeight rows + calculation_snapshot, and flag dependent SAW sessions if needed.
     */
    public function evaluateAndPersistSession(AhpSession $session, ?Collection $criteria = null): AhpSession
    {
        $criteria = $criteria ?? Criterion::where('is_active', true)->orderBy('display_order')->get();
        $n = $criteria->count();
        $codes = $criteria->pluck('code')->values()->all();

        $comparisons = PairwiseComparison::where('ahp_session_id', $session->id)->get();
        $cellMap = [];
        foreach ($comparisons as $cell) {
            $cellMap["{$cell->criterion_row_id}:{$cell->criterion_col_id}"] = (float) $cell->value;
        }

        $matrix = [];
        foreach ($criteria->values() as $i => $rowCrit) {
            $matrix[$i] = [];
            foreach ($criteria->values() as $j => $colCrit) {
                $key = "{$rowCrit->id}:{$colCrit->id}";
                if (! array_key_exists($key, $cellMap)) {
                    throw new InvalidArgumentException(
                        "Matriks perbandingan sesi {$session->session_code} belum lengkap pada ({$rowCrit->code}, {$colCrit->code})."
                    );
                }
                $matrix[$i][$j] = $cellMap[$key];
            }
        }

        $result = $this->calculateMatrix($matrix, $codes);

        // Compute weight rank order (1 = highest weight)
        $indexedWeights = [];
        foreach ($result['weights'] as $idx => $w) {
            $indexedWeights[] = ['idx' => $idx, 'weight' => $w];
        }
        usort($indexedWeights, fn ($a, $b) => $b['weight'] <=> $a['weight']);
        $rankByIdx = [];
        foreach ($indexedWeights as $pos => $item) {
            $rankByIdx[$item['idx']] = $pos + 1;
        }

        return DB::transaction(function () use ($session, $criteria, $result, $rankByIdx): AhpSession {
            foreach ($criteria->values() as $idx => $criterion) {
                CriterionWeight::updateOrCreate(
                    [
                        'ahp_session_id' => $session->id,
                        'criterion_id' => $criterion->id,
                    ],
                    [
                        'weight' => $result['weights'][$idx],
                        'weighted_sum' => $result['weighted_sum_vector'][$idx],
                        'consistency_vector' => $result['consistency_vector'][$idx],
                        'rank_order' => $rankByIdx[$idx],
                    ]
                );
            }

            $session->update([
                'criteria_count' => $result['n'],
                'lambda_max' => $result['lambda_max'],
                'ci' => $result['ci'],
                'ri' => $result['ri'],
                'cr' => $result['cr'],
                'is_consistent' => $result['is_consistent'],
                'needs_recalculation' => false,
                'calculation_snapshot' => $result,
            ]);

            // Flag any existing SAW sessions using this AHP session or parent AIJ sessions as needing recalculation
            SawSession::where('ahp_session_id', $session->id)->update([
                'needs_recalculation' => true,
                'is_published' => false,
            ]);

            $parentIds = $session->parentLinks()->pluck('parent_ahp_session_id');
            if ($parentIds->isNotEmpty()) {
                AhpSession::whereIn('id', $parentIds)->update([
                    'needs_recalculation' => true,
                    'is_published' => false,
                ]);
                SawSession::whereIn('ahp_session_id', $parentIds)->update([
                    'needs_recalculation' => true,
                    'is_published' => false,
                ]);
            }

            return $session->fresh(['criterionWeights.criterion', 'pairwiseComparisons']);
        });
    }

    /**
     * Assert that an AHP session is valid and consistent (CR <= 0.10) before allowing SAW execution.
     */
    public function assertConsistentForSaw(AhpSession $session): void
    {
        if ($session->needs_recalculation || $session->cr === null) {
            throw new InvalidArgumentException("Sesi AHP {$session->session_code} belum dihitung atau memerlukan perhitungan ulang.");
        }

        if (! $session->is_consistent || $session->cr < 0.0 || $session->cr > self::CONSISTENCY_THRESHOLD) {
            throw new InvalidArgumentException(
                sprintf('Sesi AHP %s tidak konsisten (CR = %.6f > 0,10) dan diblokir dari perhitungan SAW.', $session->session_code, (float) $session->cr)
            );
        }
    }

    /**
     * Calculate individual user AHP from 10 submitted pairwise comparisons (C1..C5)
     * and return a structured result array without running SAW.
     *
     * @param  array<string|int, array<string, mixed>>  $submittedPairs
     * @return array<string, mixed>
     */
    public function calculateIndividualAhp(array $submittedPairs): array
    {
        $definitions = $this->getIndividualPairDefinitions();
        $orderedCodes = array_keys(self::INDIVIDUAL_CRITERIA);

        $normalizedPairs = [];
        $indexedPairMeta = [];

        foreach ($definitions as $def) {
            $key = $def['key'];
            $raw = $submittedPairs[$key] ?? null;

            if ($raw === null) {
                // Also allow indexed list input matching left/right codes
                foreach ($submittedPairs as $candidate) {
                    if (
                        is_array($candidate)
                        && ($candidate['left'] ?? null) === $def['left_code']
                        && ($candidate['right'] ?? null) === $def['right_code']
                    ) {
                        $raw = $candidate;
                        break;
                    }
                }
            }

            if (! is_array($raw)) {
                throw new InvalidArgumentException("Pasangan {$def['left_code']} dibandingkan {$def['right_code']} wajib diisi.");
            }

            $side = $raw['selected_side'] ?? null;
            $scaleRaw = $raw['scale'] ?? null;

            if ($scaleRaw === null || $scaleRaw === '' || ! is_numeric($scaleRaw)) {
                throw new InvalidArgumentException("Skala Saaty pada {$def['left_code']} dibandingkan {$def['right_code']} wajib diisi (1–9).");
            }

            $scale = (int) round((float) $scaleRaw);
            if (abs((float) $scaleRaw - $scale) > 1e-9 || $scale < 1 || $scale > 9) {
                throw new InvalidArgumentException("Skala Saaty harus bilangan bulat 1–9 pada {$def['left_code']} vs {$def['right_code']}.");
            }

            if ($side === 'equal' && $scale !== 1) {
                throw new InvalidArgumentException("Jika memilih Sama penting pada {$def['left_code']} vs {$def['right_code']}, nilai skala harus 1.");
            }

            // If user selects scale 1 on left/right, treat mathematically & semantically as equal (1)
            $effectiveSide = $scale === 1 ? 'equal' : $side;

            $normalizedPairs[] = [
                'left' => $def['left_code'],
                'right' => $def['right_code'],
                'selected_side' => $effectiveSide,
                'scale' => $scale,
            ];

            $directValue = match ($effectiveSide) {
                'equal' => 1.0,
                'left' => (float) $scale,
                'right' => 1.0 / (float) $scale,
                default => throw new InvalidArgumentException("Pilihan sisi kepentingan tidak valid pada {$def['left_code']} vs {$def['right_code']}."),
            };

            $indexedPairMeta[$key] = [
                'key' => $key,
                'left' => $def['left_code'],
                'left_name' => $def['left_name'],
                'right' => $def['right_code'],
                'right_name' => $def['right_name'],
                'selected_side' => $effectiveSide,
                'scale' => $scale,
                'scale_label' => self::SAATY_SCALES[$scale],
                'direct_value' => $directValue,
                'reciprocal_value' => 1.0 / $directValue,
            ];
        }

        $matrix = $this->buildMatrixFromQuestionnairePairs($orderedCodes, $normalizedPairs, true);
        $calc = $this->calculateMatrix($matrix, $orderedCodes);

        // Compute rank order (1 = highest weight)
        $indexedWeights = [];
        foreach ($calc['weights'] as $idx => $weight) {
            $indexedWeights[] = ['idx' => $idx, 'weight' => $weight];
        }
        usort($indexedWeights, fn ($a, $b) => $b['weight'] <=> $a['weight']);
        $rankByIdx = [];
        foreach ($indexedWeights as $pos => $item) {
            $rankByIdx[$item['idx']] = $pos + 1;
        }

        $criteriaResults = [];
        foreach ($orderedCodes as $idx => $code) {
            $meta = self::INDIVIDUAL_CRITERIA[$code];
            $weight = $calc['weights'][$idx];
            $criteriaResults[] = [
                'code' => $code,
                'name' => $meta['name'],
                'description' => $meta['description'],
                'attribute' => $meta['attribute'],
                'weight' => $weight,
                'percentage' => $weight * 100.0,
                'rank_order' => $rankByIdx[$idx],
                'weighted_sum' => $calc['weighted_sum_vector'][$idx],
                'consistency_vector' => $calc['consistency_vector'][$idx],
            ];
        }

        return [
            'criteria' => $criteriaResults,
            'pairs' => $indexedPairMeta,
            'matrix' => $calc['matrix'],
            'column_sums' => $calc['column_sums'],
            'normalized_matrix' => $calc['normalized_matrix'],
            'normalized_row_sums' => $calc['normalized_row_sums'],
            'weights' => $calc['weights'],
            'weight_sum' => $calc['weight_sum'],
            'weighted_sum_vector' => $calc['weighted_sum_vector'],
            'consistency_vector' => $calc['consistency_vector'],
            'lambda_max' => $calc['lambda_max'],
            'ci' => $calc['ci'],
            'ri' => $calc['ri'],
            'cr' => $calc['cr'],
            'is_consistent' => $calc['is_consistent'],
            'can_proceed_to_saw' => $calc['is_consistent'],
            'inconsistency_suggestions' => $calc['inconsistency_suggestions'],
            'calculated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Persist an individual user's AHP session, pairwise comparisons, and weights
     * strictly isolated by consumer session token (no cross-user aggregation).
     *
     * Returns null gracefully if master dataset_versions / criteria are not yet seeded.
     */
    public function persistIndividualSession(string $sessionToken, array $calculationResult): ?AhpSession
    {
        $datasetVersion = DatasetVersion::current();
        if (! $datasetVersion) {
            return null;
        }

        $criteria = Criterion::whereIn('code', array_keys(self::INDIVIDUAL_CRITERIA))
            ->orderBy('display_order')
            ->get()
            ->keyBy('code');

        if ($criteria->count() !== count(self::INDIVIDUAL_CRITERIA)) {
            return null;
        }

        return DB::transaction(function () use ($sessionToken, $datasetVersion, $criteria, $calculationResult): AhpSession {
            $isConsistent = (bool) $calculationResult['is_consistent'];

            $consumerSession = ConsumerSession::updateOrCreate(
                ['session_token' => $sessionToken],
                [
                    'dataset_version_id' => $datasetVersion->id,
                    'status' => $isConsistent ? 'ahp_completed' : 'ahp_inconsistent',
                    'current_step' => 1,
                    'questionnaire_answers' => [
                        'pairs' => $calculationResult['pairs'],
                    ],
                    'completed_at' => $isConsistent ? now() : null,
                    'expires_at' => now()->addDays(7),
                ]
            );

            $shortToken = strtoupper(substr(hash('sha256', $sessionToken), 0, 12));
            $ahpSession = AhpSession::updateOrCreate(
                ['consumer_session_id' => $consumerSession->id],
                [
                    'session_code' => "AHP-USER-{$shortToken}",
                    'name' => 'AHP Individual Pengguna',
                    'session_type' => 'consumer_personal',
                    'criteria_count' => count(self::INDIVIDUAL_CRITERIA),
                    'is_simulation' => false,
                    'confirmation_status' => 'confirmed',
                    'approval_status' => 'approved',
                    'is_published' => false,
                    'needs_recalculation' => true,
                    'notes' => 'Perhitungan AHP individual berbasis sesi user (tanpa agregasi lintas pengguna).',
                ]
            );

            $orderedCodes = array_keys(self::INDIVIDUAL_CRITERIA);
            $matrix = $calculationResult['matrix'];
            $pairs = $calculationResult['pairs'];

            foreach ($orderedCodes as $i => $rowCode) {
                $rowCriterion = $criteria->get($rowCode);
                foreach ($orderedCodes as $j => $colCode) {
                    $colCriterion = $criteria->get($colCode);
                    $isInputPair = $i < $j;
                    $pairMeta = $isInputPair ? ($pairs["{$rowCode}_{$colCode}"] ?? null) : null;

                    PairwiseComparison::updateOrCreate(
                        [
                            'ahp_session_id' => $ahpSession->id,
                            'criterion_row_id' => $rowCriterion->id,
                            'criterion_col_id' => $colCriterion->id,
                        ],
                        [
                            'value' => (float) $matrix[$i][$j],
                            'selected_side' => $pairMeta['selected_side'] ?? null,
                            'saaty_scale' => $pairMeta['scale'] ?? null,
                            'is_input_pair' => $isInputPair,
                        ]
                    );
                }
            }

            return $this->evaluateAndPersistSession($ahpSession, $criteria->values());
        });
    }
}
