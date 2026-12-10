<?php

namespace App\Services;

use App\Models\AhpSession;
use App\Models\AppSetting;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\Product;
use App\Models\ProductEvaluation;
use App\Models\Respondent;
use App\Models\SawSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PublicationWorkflowService
{
    public function __construct(
        protected AhpService $ahpService,
        protected AhpAggregationService $aggregationService,
        protected SawService $sawService,
        protected RankingService $rankingService
    ) {}

    /**
     * Build a complete governance & readiness report from live database state.
     *
     * @return array<string, mixed>
     */
    public function getReadinessReport(): array
    {
        $datasetVersion = DatasetVersion::current();
        $activeProductsCount = Product::where('is_active', true)->count();
        $activeCriteriaCount = Criterion::where('is_active', true)->count();
        $expectedCells = $activeProductsCount * $activeCriteriaCount;

        $filledCells = ($datasetVersion && $expectedCells > 0)
            ? ProductEvaluation::where('dataset_version_id', $datasetVersion->id)
                ->whereHas('product', fn ($q) => $q->where('is_active', true))
                ->whereHas('criterion', fn ($q) => $q->where('is_active', true))
                ->count()
            : 0;

        $matrixComplete = ($expectedCells > 0 && $filledCells === $expectedCells);

        $n1Resp = Respondent::where('code', 'N1')->first();
        $n2Resp = Respondent::where('code', 'N2')->first();
        $respondentsConfirmed = ($n1Resp?->isConfirmed() ?? false) && ($n2Resp?->isConfirmed() ?? false);

        $ahpN1 = AhpSession::where('session_code', 'AHP-N1-ORIGINAL')->first();
        $ahpN2 = AhpSession::where('session_code', 'AHP-N2-REVISED')->first();
        $ahpAij = AhpSession::where('session_code', 'AHP-AIJ-COMBINED-SIM')->first();
        $sawAij = SawSession::where('session_code', 'SAW-AIJ-COMBINED-SIM')->first();

        $ahpConsistent = ($ahpN1?->is_consistent ?? false)
            && ($ahpN2?->is_consistent ?? false)
            && ($ahpAij?->is_consistent ?? false);

        $anyNeedsRecalc = ($ahpN1?->needs_recalculation ?? true)
            || ($ahpN2?->needs_recalculation ?? true)
            || ($ahpAij?->needs_recalculation ?? true)
            || ($sawAij?->needs_recalculation ?? true);

        $notSimulation = $ahpAij && $sawAij && ! $ahpAij->is_simulation && ! $sawAij->is_simulation;
        $isReviewed = $sawAij && $sawAij->approval_status === 'approved';
        $isPublished = (bool) AppSetting::getValue('general_recommendation_published', false)
            && $sawAij && $sawAij->is_published;

        $blockers = [];
        if (! $matrixComplete) {
            $blockers[] = "Matriks keputusan belum lengkap ({$filledCells}/{$expectedCells} sel terisi).";
        }
        if (! $respondentsConfirmed) {
            $blockers[] = 'Masih ada narasumber yang belum berstatus terkonfirmasi.';
        }
        if (! $ahpConsistent) {
            $blockers[] = 'Terdapat matriks perbandingan AHP dengan CR di atas 0,10.';
        }
        if ($anyNeedsRecalc) {
            $blockers[] = 'Data sempat berubah, jalankan hitung ulang terlebih dahulu.';
        }
        if (! $notSimulation) {
            $blockers[] = 'Sesi perhitungan masih berstatus simulasi dan belum dapat diterbitkan.';
        }

        $currentStage = 'draft';
        if ($isPublished) {
            $currentStage = 'published';
        } elseif ($isReviewed && empty($blockers)) {
            $currentStage = 'reviewed';
        } elseif (empty($blockers)) {
            $currentStage = 'validated_ready_for_review';
        } elseif ($anyNeedsRecalc) {
            $currentStage = 'needs_recalculation';
        }

        return [
            'dataset_version' => $datasetVersion,
            'active_products_count' => $activeProductsCount,
            'active_criteria_count' => $activeCriteriaCount,
            'expected_cells' => $expectedCells,
            'filled_cells' => $filledCells,
            'completeness_percentage' => $expectedCells > 0 ? round(($filledCells / $expectedCells) * 100, 2) : 0.0,
            'matrix_complete' => $matrixComplete,
            'respondents_confirmed' => $respondentsConfirmed,
            'ahp_consistent' => $ahpConsistent,
            'needs_recalculation' => $anyNeedsRecalc,
            'not_simulation' => $notSimulation,
            'is_reviewed' => $isReviewed,
            'is_published' => $isPublished,
            'current_stage' => $currentStage,
            'blockers' => $blockers,
            'can_approve_review' => empty($blockers),
            'can_publish' => empty($blockers) && $isReviewed,
            'sessions' => [
                'ahp_n1' => $ahpN1,
                'ahp_n2' => $ahpN2,
                'ahp_aij' => $ahpAij,
                'saw_aij' => $sawAij,
            ],
        ];
    }

    /**
     * Recalculate the full official pipeline: AHP N1 -> AHP N2 -> AHP AIJ -> SAW N1, SAW N2, SAW AIJ.
     *
     * @return array<string, mixed>
     */
    public function recalculateAllPipelines(?int $userId = null): array
    {
        $datasetVersion = DatasetVersion::current() ?? throw new InvalidArgumentException('Dataset aktif tidak ditemukan.');
        $n1 = AhpSession::where('session_code', 'AHP-N1-ORIGINAL')->firstOrFail();
        $n2 = AhpSession::where('session_code', 'AHP-N2-REVISED')->firstOrFail();

        // Sync respondent confirmation status onto individual sessions before aggregation
        $n1->load('respondent');
        $n2->load('respondent');

        if ($n1->respondent && $n1->respondent->isConfirmed()) {
            $n1->update(['confirmation_status' => 'confirmed', 'is_simulation' => false]);
        }
        if ($n2->respondent && $n2->respondent->isConfirmed()) {
            $n2->update(['confirmation_status' => 'confirmed', 'is_simulation' => false]);
        } else {
            $n2->update(['confirmation_status' => 'pending_reconfirmation', 'is_simulation' => true]);
        }

        $n1 = $this->ahpService->evaluateAndPersistSession($n1);
        $n2 = $this->ahpService->evaluateAndPersistSession($n2);

        $aij = $this->aggregationService->aggregateSessions(
            [$n1, $n2],
            'AHP-AIJ-COMBINED-SIM',
            'AHP Gabungan Narasumber N1 & N2 (Geometric Mean)',
            $userId
        );

        $sawN1 = $this->rankingService->executeAndPersist(
            $this->sawService,
            $datasetVersion,
            $n1,
            'SAW-N1-BASELINE',
            'Perangkingan SAW Narasumber 1',
            'respondent_n1',
            [
                'is_simulation' => $n1->is_simulation,
                'approval_status' => $n1->is_simulation ? 'draft' : 'approved',
                'created_by' => $userId,
            ]
        );

        $sawN2 = $this->rankingService->executeAndPersist(
            $this->sawService,
            $datasetVersion,
            $n2,
            'SAW-N2-BASELINE',
            'Perangkingan SAW Narasumber 2',
            'respondent_n2',
            [
                'is_simulation' => $n2->is_simulation,
                'approval_status' => $n2->is_simulation ? 'draft' : 'approved',
                'created_by' => $userId,
            ]
        );

        $sawAij = $this->rankingService->executeAndPersist(
            $this->sawService,
            $datasetVersion,
            $aij,
            'SAW-AIJ-COMBINED-SIM',
            'Rekomendasi Umum (Gabungan Narasumber N1 & N2)',
            'general_aij',
            [
                'is_simulation' => $aij->is_simulation,
                'is_published' => false,
                'approval_status' => $aij->is_simulation ? 'draft' : 'pending_approval',
                'created_by' => $userId,
            ]
        );

        // Reset public publication flag whenever pipelines are recalculated; admin must review & publish explicitly
        AppSetting::setValue('general_recommendation_published', false, 'boolean', null, $userId);

        return [
            'ahp_n1' => $n1,
            'ahp_n2' => $n2,
            'ahp_aij' => $aij,
            'saw_n1' => $sawN1,
            'saw_n2' => $sawN2,
            'saw_aij' => $sawAij,
        ];
    }

    /**
     * Review & approve the combined AIJ SAW session once all validation rules pass (blocking simulations!).
     */
    public function approveCombinedSessionForPublication(int $adminId): SawSession
    {
        $report = $this->getReadinessReport();
        if (! empty($report['blockers'])) {
            throw new InvalidArgumentException(
                'Sesi belum memenuhi syarat validasi untuk disetujui: ' . implode(' ', $report['blockers'])
            );
        }

        /** @var SawSession $sawAij */
        $sawAij = $report['sessions']['saw_aij'];
        /** @var AhpSession $ahpAij */
        $ahpAij = $report['sessions']['ahp_aij'];

        if ($sawAij->is_simulation || $ahpAij->is_simulation) {
            throw new InvalidArgumentException('Hasil simulasi tidak dapat disetujui atau dipublikasikan sebagai hasil resmi.');
        }

        DB::transaction(function () use ($sawAij, $ahpAij, $adminId): void {
            $now = now();
            $ahpAij->update([
                'approval_status' => 'approved',
                'approved_by' => $adminId,
                'approved_at' => $now,
            ]);
            $sawAij->update([
                'approval_status' => 'approved',
                'approved_by' => $adminId,
                'approved_at' => $now,
            ]);
        });

        return $sawAij->fresh();
    }

    /**
     * Publish an approved, non-simulation combined SAW session to the public portal.
     */
    public function publishCombinedSession(int $adminId): SawSession
    {
        $report = $this->getReadinessReport();
        if (! empty($report['blockers'])) {
            throw new InvalidArgumentException(
                'Publikasi ditolak: ' . implode(' ', $report['blockers'])
            );
        }

        /** @var SawSession $sawAij */
        $sawAij = $report['sessions']['saw_aij'];
        /** @var AhpSession $ahpAij */
        $ahpAij = $report['sessions']['ahp_aij'];

        if ($sawAij->is_simulation || $ahpAij->is_simulation) {
            throw new InvalidArgumentException('Hasil simulasi tidak dapat dipublikasikan sebagai hasil resmi.');
        }

        if ($sawAij->approval_status !== 'approved') {
            throw new InvalidArgumentException('Sesi SAW gabungan wajib melewati tahap Review & Setujui (Approved) sebelum dipublikasikan.');
        }

        DB::transaction(function () use ($sawAij, $ahpAij, $adminId): void {
            SawSession::where('session_type', 'general_aij')->update(['is_published' => false]);

            $ahpAij->update(['is_published' => true]);
            $sawAij->update(['is_published' => true]);

            AppSetting::setValue('general_recommendation_published', true, 'boolean', null, $adminId);
            AppSetting::setValue('published_general_saw_session_id', (string) $sawAij->id, 'string', null, $adminId);
        });

        return $sawAij->fresh();
    }

    /**
     * Unpublish general recommendation back to unpublished/review state.
     */
    public function unpublishCombinedSession(int $adminId): void
    {
        DB::transaction(function () use ($adminId): void {
            SawSession::where('session_type', 'general_aij')->update(['is_published' => false]);
            AhpSession::where('session_type', 'aij_combined')->update(['is_published' => false]);
            AppSetting::setValue('general_recommendation_published', false, 'boolean', null, $adminId);
            AppSetting::setValue('published_general_saw_session_id', null, 'string', null, $adminId);
        });
    }
}
