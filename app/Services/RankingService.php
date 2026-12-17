<?php

namespace App\Services;

use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\RankingResult;
use App\Models\SawDetail;
use App\Models\SawSession;
use Illuminate\Support\Facades\DB;

class RankingService
{
    public const TIE_TOLERANCE = 1e-11;

    /**
     * Rank evaluated alternatives using competition ranking (1, 2, 2, 4),
     * numeric code secondary ordering, dominant criterion identification, and plain-language explanation.
     *
     * @param  array<string, mixed>  $sawComputation  Output of SawService::calculateArray()
     * @param  array<string, array<string, mixed>>  $criteriaMeta  Keyed by criterion code
     * @param  array<string, bool>  $passesDisplayFilterByCode  Optional map for 'all_products' display filtering
     * @return list<array<string, mixed>>
     */
    public function rankAlternatives(
        array $sawComputation,
        array $criteriaMeta,
        array $passesDisplayFilterByCode = []
    ): array {
        $rows = [];
        foreach ($sawComputation['items'] as $code => $item) {
            $contributions = $item['contributions'];
            $dominantCode = null;
            $dominantVal = -1.0;
            foreach ($contributions as $cCode => $cVal) {
                if ($cVal > $dominantVal + 1e-15) {
                    $dominantVal = $cVal;
                    $dominantCode = $cCode;
                }
            }

            $rows[] = [
                'product_id' => $item['product_id'] ?? null,
                'code' => $code,
                'numeric_order' => (int) ($item['numeric_order'] ?? (int) preg_replace('/\D+/', '', (string) $code)),
                'name' => $item['name'],
                'brand_name' => $item['brand_name'] ?? null,
                'raw_scores' => $item['raw_scores'],
                'normalized' => $item['normalized'],
                'contributions' => $contributions,
                'preference_score' => (float) $item['preference_score'],
                'dominant_criterion_code' => $dominantCode,
                'dominant_criterion_id' => $dominantCode !== null ? ($criteriaMeta[$dominantCode]['id'] ?? null) : null,
                'passes_display_filter' => $passesDisplayFilterByCode[$code] ?? true,
            ];
        }

        // Sort descending by preference_score; secondary ascending by numeric_order (A1..A30)
        usort($rows, function (array $a, array $b): int {
            if ($a['preference_score'] === $b['preference_score']) {
                if ($a['numeric_order'] !== $b['numeric_order']) {
                    return $a['numeric_order'] <=> $b['numeric_order'];
                }

                return strcmp((string) $a['code'], (string) $b['code']);
            }

            return $b['preference_score'] <=> $a['preference_score'];
        });

        // Assign competition ranking: 1, 2, 2, 4
        $currentRank = 0;
        $prevScore = null;
        $rankCounts = [];

        foreach ($rows as $idx => &$row) {
            if ($prevScore === null || abs($row['preference_score'] - $prevScore) > self::TIE_TOLERANCE) {
                $currentRank = $idx + 1;
                $prevScore = $row['preference_score'];
            }
            $row['rank_position'] = $currentRank;
            $rankCounts[$currentRank] = ($rankCounts[$currentRank] ?? 0) + 1;
        }
        unset($row);

        // Approximate equality is not transitive. Group against the best score first,
        // then order each competition rank deterministically.
        usort($rows, static fn ($a, $b) => ($a['rank_position'] <=> $b['rank_position'])
            ?: ($a['numeric_order'] <=> $b['numeric_order'])
            ?: strcmp($a['code'], $b['code']));

        // Mark ties & generate consumer-friendly non-medical explanation
        foreach ($rows as &$row) {
            $rank = $row['rank_position'];
            $row['is_tied'] = ($rankCounts[$rank] ?? 0) > 1;
            $row['explanation_summary'] = $this->buildExplanationSummary($row, $criteriaMeta);
        }
        unset($row);

        return $rows;
    }

    /**
     * Build a clear, non-medical explanation of a product's SAW preference score based on top criteria contributions.
     *
     * @param  array<string, mixed>  $rankedRow
     * @param  array<string, array<string, mixed>>  $criteriaMeta
     */
    public function buildExplanationSummary(array $rankedRow, array $criteriaMeta): string
    {
        $contribs = $rankedRow['contributions'];
        arsort($contribs);
        $topCodes = array_slice(array_keys($contribs), 0, 2);
        $topNames = array_map(
            fn (string $c) => strtolower((string) ($criteriaMeta[$c]['name'] ?? $c)) . " ({$c})",
            $topCodes
        );

        $joined = implode(' serta ', $topNames);
        $tieSuffix = ! empty($rankedRow['is_tied'])
            ? ' Produk ini berada pada peringkat seri karena skornya sama persis.'
            : '';

        return sprintf(
            'Meraih skor preferensi %.4f (peringkat #%d), terutama didukung oleh nilai %s.%s',
            $rankedRow['preference_score'],
            $rankedRow['rank_position'],
            $joined,
            $tieSuffix
        );
    }

    /**
     * Execute SAW + Competition Ranking for a given DatasetVersion & AhpSession and persist an immutable snapshot
     * along with SawDetail and RankingResult rows in MySQL.
     *
     * @param  array<string, mixed>  $options
     */
    public function executeAndPersist(
        SawService $sawService,
        DatasetVersion $datasetVersion,
        AhpSession $ahpSession,
        string $sessionCode,
        string $sessionName,
        string $sessionType,
        array $options = []
    ): SawSession {
        $evaluation = $sawService->evaluateDataset($datasetVersion, $ahpSession, $options);
        $rankedRows = $evaluation['rankings'];
        $criteriaMeta = $evaluation['criteria'];
        $dividers = $evaluation['dividers'];
        $weights = $evaluation['weights'];

        $isSimulation = array_key_exists('is_simulation', $options)
            ? (bool) $options['is_simulation']
            : (bool) $ahpSession->is_simulation;

        $approvalStatus = (string) ($options['approval_status'] ?? ($isSimulation ? 'draft' : 'pending_approval'));
        $isPublished = (bool) ($options['is_published'] ?? false);
        if ($isPublished || ($ahpSession->is_simulation && ! $isSimulation)) {
            throw new \InvalidArgumentException('Gunakan alur persetujuan publikasi dan pertahankan status simulasi AHP.');
        }
        if ($isSimulation) {
            $isPublished = false;
        }

        // Self-contained historical snapshot so past rankings never break even if master products/scores change later
        $snapshot = [
            'generated_at' => now()->toIso8601String(),
            'dataset_version' => [
                'id' => $datasetVersion->id,
                'version_code' => $datasetVersion->version_code,
                'name' => $datasetVersion->name,
            ],
            'ahp_session' => [
                'id' => $ahpSession->id,
                'session_code' => $ahpSession->session_code,
                'name' => $ahpSession->name,
                'cr' => $ahpSession->cr,
                'is_consistent' => $ahpSession->is_consistent,
                'is_simulation' => $ahpSession->is_simulation,
            ],
            'ranking_mode' => $evaluation['ranking_mode'],
            'active_filters' => $evaluation['active_filters'],
            'evaluated_product_count' => count($rankedRows),
            'criteria' => array_values($criteriaMeta),
            'weights' => $weights,
            'dividers' => $dividers,
            'decision_matrix' => $evaluation['decision_matrix'],
            'normalized_matrix' => $evaluation['normalized_matrix'],
            'contribution_matrix' => $evaluation['contribution_matrix'],
            'rankings' => $rankedRows,
        ];

        return DB::transaction(function () use (
            $datasetVersion,
            $ahpSession,
            $sessionCode,
            $sessionName,
            $sessionType,
            $evaluation,
            $dividers,
            $weights,
            $criteriaMeta,
            $rankedRows,
            $snapshot,
            $isSimulation,
            $isPublished,
            $approvalStatus,
            $options
        ): SawSession {
            $previous = SawSession::where('session_code', $sessionCode)->lockForUpdate()->first();
            if ($previous && ($previous->is_published || $previous->approved_at !== null)) {
                // Keep the original id, detail rows, ranking and immutable calculation snapshot.
                $previous->update(['session_code' => 'ARCHIVE-'.$previous->id.'-'.substr($sessionCode, 0, 32)]);
            }
            $sawSession = SawSession::updateOrCreate(
                ['session_code' => $sessionCode],
                [
                    'name' => $sessionName,
                    'session_type' => $sessionType,
                    'dataset_version_id' => $datasetVersion->id,
                    'ahp_session_id' => $ahpSession->id,
                    'consumer_session_id' => $options['consumer_session_id'] ?? null,
                    'ranking_mode' => $evaluation['ranking_mode'],
                    'evaluated_product_count' => count($rankedRows),
                    'active_filters' => $evaluation['active_filters'],
                    'dividers' => $dividers,
                    'calculation_snapshot' => $snapshot,
                    'is_simulation' => $isSimulation,
                    'is_published' => $isPublished,
                    'approval_status' => $approvalStatus,
                    'needs_recalculation' => false,
                    'created_by' => $options['created_by'] ?? null,
                    'notes' => $options['notes'] ?? null,
                ]
            );

            SawDetail::where('saw_session_id', $sawSession->id)->delete();
            RankingResult::where('saw_session_id', $sawSession->id)->delete();

            $detailInserts = [];
            $now = now();

            foreach ($rankedRows as $row) {
                foreach ($criteriaMeta as $cCode => $cMeta) {
                    $detailInserts[] = [
                        'saw_session_id' => $sawSession->id,
                        'product_id' => $row['product_id'],
                        'product_code_snapshot' => $row['code'],
                        'product_name_snapshot' => $row['name'],
                        'criterion_id' => $cMeta['id'],
                        'raw_score' => $row['raw_scores'][$cCode],
                        'divider_value' => $dividers[$cCode],
                        'normalized_value' => $row['normalized'][$cCode],
                        'weight_used' => $weights[$cCode],
                        'contribution_value' => $row['contributions'][$cCode],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                RankingResult::create([
                    'saw_session_id' => $sawSession->id,
                    'product_id' => $row['product_id'],
                    'product_code_snapshot' => $row['code'],
                    'product_name_snapshot' => $row['name'],
                    'brand_name_snapshot' => $row['brand_name'],
                    'preference_score' => $row['preference_score'],
                    'rank_position' => $row['rank_position'],
                    'is_tied' => $row['is_tied'],
                    'passes_display_filter' => $row['passes_display_filter'],
                    'dominant_criterion_id' => $row['dominant_criterion_id'],
                    'explanation_summary' => $row['explanation_summary'],
                ]);
            }

            if (! empty($detailInserts)) {
                foreach (array_chunk($detailInserts, 100) as $chunk) {
                    SawDetail::insert($chunk);
                }
            }

            return $sawSession->fresh(['rankingResults', 'details', 'ahpSession', 'datasetVersion']);
        });
    }

    /**
     * Build a side-by-side ranking comparison across N1, N2, and Combined AIJ scenarios from their snapshots.
     *
     * @param  list<string>  $sessionCodes
     * @return array<string, mixed>
     */
    public function compareScenarios(
        array $sessionCodes = ['SAW-N1-BASELINE', 'SAW-N2-BASELINE', 'SAW-AIJ-COMBINED-SIM']
    ): array {
        $sessions = SawSession::whereIn('session_code', $sessionCodes)->get()->keyBy('session_code');
        $byProduct = [];

        foreach ($sessionCodes as $sCode) {
            $session = $sessions->get($sCode);
            if (! $session || ! is_array($session->calculation_snapshot)) {
                continue;
            }
            foreach ($session->calculation_snapshot['rankings'] ?? [] as $r) {
                $pCode = $r['code'];
                if (! isset($byProduct[$pCode])) {
                    $byProduct[$pCode] = [
                        'code' => $pCode,
                        'numeric_order' => $r['numeric_order'] ?? (int) ltrim((string) $pCode, 'A'),
                        'name' => $r['name'],
                        'brand_name' => $r['brand_name'] ?? null,
                        'scenarios' => [],
                    ];
                }
                $byProduct[$pCode]['scenarios'][$sCode] = [
                    'preference_score' => $r['preference_score'],
                    'rank_position' => $r['rank_position'],
                    'is_tied' => $r['is_tied'],
                ];
            }
        }

        $rows = array_values($byProduct);
        $primaryCode = in_array('SAW-AIJ-COMBINED-SIM', $sessionCodes, true) ? 'SAW-AIJ-COMBINED-SIM' : ($sessionCodes[0] ?? '');

        usort($rows, function (array $a, array $b) use ($primaryCode): int {
            $rA = $a['scenarios'][$primaryCode]['rank_position'] ?? 999;
            $rB = $b['scenarios'][$primaryCode]['rank_position'] ?? 999;
            if ($rA !== $rB) {
                return $rA <=> $rB;
            }

            return $a['numeric_order'] <=> $b['numeric_order'];
        });

        return [
            'sessions' => $sessions,
            'rows' => $rows,
        ];
    }
}
