<?php

namespace App\Services;

use App\Models\AhpSession;
use App\Models\AhpSessionMember;
use App\Models\Criterion;
use App\Models\PairwiseComparison;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AhpAggregationService
{
    public function __construct(
        protected AhpService $ahpService
    ) {}

    /**
     * Compute geometric mean aggregation (AIJ) across multiple n x n reciprocal matrices.
     * Does NOT round combined entries to integer Saaty values.
     *
     * @param  list<array<int, array<int, float>>>  $matrices
     * @param  list<float>|null  $memberWeights
     * @return array<int, array<int, float>>
     */
    public function aggregateMatricesGeometricMean(array $matrices, ?array $memberWeights = null): array
    {
        $memberCount = count($matrices);
        if ($memberCount < 2) {
            throw new InvalidArgumentException('Agregasi AIJ membutuhkan minimal 2 matriks perbandingan.');
        }

        $first = $matrices[0];
        $this->ahpService->validateMatrix($first);
        $n = count($first);

        foreach ($matrices as $idx => $mat) {
            $this->ahpService->validateMatrix($mat);
            if (count($mat) !== $n) {
                throw new InvalidArgumentException("Ukuran matriks anggota ke-{$idx} tidak sama dengan matriks pertama.");
            }
        }

        if ($memberWeights === null) {
            $exponents = array_fill(0, $memberCount, 1.0 / $memberCount);
        } else {
            if (count($memberWeights) !== $memberCount) {
                throw new InvalidArgumentException('Jumlah bobot anggota AIJ tidak sesuai jumlah matriks.');
            }
            $totalMemberWeight = array_sum($memberWeights);
            if ($totalMemberWeight <= 0.0) {
                throw new InvalidArgumentException('Total bobot anggota AIJ harus positif.');
            }
            $exponents = array_map(fn ($w) => ((float) $w) / $totalMemberWeight, $memberWeights);
        }

        $combined = [];
        for ($i = 0; $i < $n; $i++) {
            $combined[$i] = [];
            for ($j = 0; $j < $n; $j++) {
                if ($i === $j) {
                    $combined[$i][$j] = 1.0;
                    continue;
                }

                // Exact square-root fast path for 2 equal-weight respondents: sqrt(a_N1 * a_N2)
                if ($memberCount === 2 && abs($exponents[0] - 0.5) <= 1e-12 && abs($exponents[1] - 0.5) <= 1e-12) {
                    $combined[$i][$j] = sqrt(((float) $matrices[0][$i][$j]) * ((float) $matrices[1][$i][$j]));
                } else {
                    $product = 1.0;
                    foreach ($matrices as $k => $mat) {
                        $product *= ((float) $mat[$i][$j]) ** $exponents[$k];
                    }
                    $combined[$i][$j] = $product;
                }
            }
        }

        return $combined;
    }

    /**
     * Aggregate multiple validated individual AhpSessions into a group AIJ AhpSession,
     * link members in ahp_session_members, and run full AhpService calculation on the combined matrix.
     *
     * @param  Collection<int, AhpSession>|list<AhpSession>  $memberSessions
     */
    public function aggregateSessions(
        iterable $memberSessions,
        string $combinedSessionCode = 'AHP-AIJ-COMBINED-SIM',
        string $combinedName = 'AHP Gabungan Narasumber (Geometric Mean / AIJ)',
        ?int $createdBy = null
    ): AhpSession {
        $members = collect($memberSessions)->values();
        if ($members->count() < 2) {
            throw new InvalidArgumentException('Agregasi AIJ membutuhkan minimal 2 sesi AHP individual.');
        }

        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get();
        $matrices = [];
        $allConfirmedAndOfficial = true;

        foreach ($members as $member) {
            $member->loadMissing(['respondent', 'pairwiseComparisons']);

            if ($member->needs_recalculation || $member->cr === null) {
                $member = $this->ahpService->evaluateAndPersistSession($member, $criteria);
            }

            if (! $member->is_consistent || $member->cr > AhpService::CONSISTENCY_THRESHOLD) {
                throw new InvalidArgumentException(
                    sprintf('Sesi anggota %s tidak konsisten (CR = %.6f) sehingga tidak dapat digabungkan.', $member->session_code, (float) $member->cr)
                );
            }

            // Check respondent & session confirmation status (do not conflate consistent CR with confirmed interview!)
            $respondentConfirmed = $member->respondent === null || $member->respondent->isConfirmed();
            $sessionConfirmed = $member->confirmation_status === 'confirmed' && ! $member->is_simulation;
            if (! $respondentConfirmed || ! $sessionConfirmed) {
                $allConfirmedAndOfficial = false;
            }

            $cellMap = [];
            foreach ($member->pairwiseComparisons as $cell) {
                $cellMap["{$cell->criterion_row_id}:{$cell->criterion_col_id}"] = (float) $cell->value;
            }

            $mat = [];
            foreach ($criteria->values() as $i => $rowCrit) {
                $mat[$i] = [];
                foreach ($criteria->values() as $j => $colCrit) {
                    $mat[$i][$j] = $cellMap["{$rowCrit->id}:{$colCrit->id}"]
                        ?? throw new InvalidArgumentException("Sel matriks tidak lengkap pada {$member->session_code}.");
                }
            }
            $matrices[] = $mat;
        }

        $combinedMatrix = $this->aggregateMatricesGeometricMean($matrices);

        return DB::transaction(function () use (
            $members,
            $criteria,
            $combinedMatrix,
            $combinedSessionCode,
            $combinedName,
            $allConfirmedAndOfficial,
            $createdBy
        ): AhpSession {
            $combinedSession = AhpSession::updateOrCreate(
                ['session_code' => $combinedSessionCode],
                [
                    'name' => $combinedName,
                    'session_type' => 'aij_combined',
                    'respondent_id' => null,
                    'consumer_session_id' => null,
                    'created_by' => $createdBy,
                    'criteria_count' => $criteria->count(),
                    'is_simulation' => ! $allConfirmedAndOfficial,
                    'confirmation_status' => $allConfirmedAndOfficial ? 'confirmed' : 'pending_member_reconfirmation',
                    'approval_status' => $allConfirmedAndOfficial ? 'pending_approval' : 'draft',
                    'is_published' => false,
                    'needs_recalculation' => true,
                    'notes' => $allConfirmedAndOfficial
                        ? 'Agregasi AIJ geometric mean dari narasumber terkonfirmasi.'
                        : 'Agregasi AIJ geometric mean masih berstatus simulasi karena salah satu narasumber belum memiliki bukti konfirmasi ulang resmi.',
                ]
            );

            // Sync member links cleanly
            AhpSessionMember::where('parent_ahp_session_id', $combinedSession->id)->delete();
            foreach ($members as $member) {
                AhpSessionMember::create([
                    'parent_ahp_session_id' => $combinedSession->id,
                    'member_ahp_session_id' => $member->id,
                    'member_weight' => 1.0,
                ]);
            }

            // Persist unrounded geometric-mean pairwise matrix
            foreach ($criteria->values() as $i => $rowCrit) {
                foreach ($criteria->values() as $j => $colCrit) {
                    PairwiseComparison::updateOrCreate(
                        [
                            'ahp_session_id' => $combinedSession->id,
                            'criterion_row_id' => $rowCrit->id,
                            'criterion_col_id' => $colCrit->id,
                        ],
                        [
                            'value' => $combinedMatrix[$i][$j],
                            'selected_side' => null,
                            'saaty_scale' => null,
                            'is_input_pair' => $i < $j,
                        ]
                    );
                }
            }

            // Run full AhpService calculation on the combined matrix (never averaging individual CRs!)
            return $this->ahpService->evaluateAndPersistSession($combinedSession, $criteria);
        });
    }
}
