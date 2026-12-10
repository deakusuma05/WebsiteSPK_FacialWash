<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\PairwiseComparison;
use App\Services\AhpAggregationService;
use App\Services\AhpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class AhpManagementController extends Controller
{
    public function show(string $sessionCode): View
    {
        $session = AhpSession::with([
            'respondent',
            'pairwiseComparisons',
            'criterionWeights.criterion',
            'memberLinks.memberSession.respondent',
        ])->where('session_code', $sessionCode)->firstOrFail();

        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get()->values();
        $allSessions = AhpSession::orderBy('id')->get();

        // Build 10 upper-triangle pairs for form editing
        $cellLookup = [];
        foreach ($session->pairwiseComparisons as $pc) {
            $cellLookup["{$pc->criterion_row_id}:{$pc->criterion_col_id}"] = $pc;
        }

        $upperPairs = [];
        $pairNumber = 1;
        for ($i = 0; $i < $criteria->count(); $i++) {
            for ($j = $i + 1; $j < $criteria->count(); $j++) {
                $left = $criteria[$i];
                $right = $criteria[$j];
                $cell = $cellLookup["{$left->id}:{$right->id}"] ?? null;
                $val = (float) ($cell?->value ?? 1.0);

                $side = $cell?->selected_side;
                $scale = $cell?->saaty_scale;
                if ($side === null || $scale === null) {
                    if (abs($val - 1.0) <= 1e-6) {
                        $side = 'equal';
                        $scale = 1;
                    } elseif ($val > 1.0) {
                        $side = 'left';
                        $scale = min(9, max(1, (int) round($val)));
                    } else {
                        $side = 'right';
                        $scale = min(9, max(1, (int) round(1.0 / max($val, 1e-9))));
                    }
                }

                $upperPairs[] = [
                    'number' => $pairNumber++,
                    'left' => $left,
                    'right' => $right,
                    'value' => $val,
                    'selected_side' => $side,
                    'saaty_scale' => $scale,
                ];
            }
        }

        return view('admin.ahp.show', compact('session', 'criteria', 'allSessions', 'upperPairs'));
    }

    public function updateComparisons(Request $request, string $sessionCode, AhpService $ahpService): RedirectResponse
    {
        $session = AhpSession::where('session_code', $sessionCode)->firstOrFail();
        if ($session->session_type === 'aij_combined') {
            return back()->withErrors(['ahp' => 'Matriks gabungan AIJ dihitung melalui Geometric Mean dari N1 & N2, bukan diinput manual.']);
        }

        $validated = $request->validate([
            'pairs' => ['required', 'array'],
            'pairs.*.left' => ['required', 'string'],
            'pairs.*.right' => ['required', 'string'],
            'pairs.*.selected_side' => ['required', 'in:left,equal,right'],
            'pairs.*.scale' => ['required', 'integer', 'min:1', 'max:9'],
        ]);

        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get()->values();
        $criteriaByCode = $criteria->keyBy('code');
        $orderedCodes = $criteria->pluck('code')->all();

        $normalizedPairs = [];
        foreach ($validated['pairs'] as $p) {
            $side = $p['selected_side'];
            $scale = $side === 'equal' ? 1 : (int) $p['scale'];
            $normalizedPairs[] = [
                'left' => $p['left'],
                'right' => $p['right'],
                'selected_side' => $side,
                'scale' => $scale,
            ];
        }

        try {
            $matrix = $ahpService->buildMatrixFromQuestionnairePairs($orderedCodes, $normalizedPairs, true);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['ahp' => $e->getMessage()])->withInput();
        }

        $pairMetaMap = [];
        foreach ($normalizedPairs as $np) {
            $pairMetaMap["{$np['left']}:{$np['right']}"] = $np;
        }

        DB::transaction(function () use ($session, $criteria, $matrix, $pairMetaMap): void {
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
        });

        $updatedSession = $ahpService->evaluateAndPersistSession($session, $criteria);

        if (! $updatedSession->is_consistent) {
            return back()->withErrors([
                'ahp' => sprintf(
                    'Perbandingan disimpan, namun penilaian TIDAK KONSISTEN (CR = %.6f > 0,10). Tinjau pasangan triad yang disarankan di bawah.',
                    (float) $updatedSession->cr
                ),
            ]);
        }

        return back()->with('status', sprintf(
            'Matriks AHP %s berhasil diperbarui dan KONSISTEN (CR = %.6f ≤ 0,10). Sesi AIJ/SAW terkait ditandai perlu hitung ulang.',
            $updatedSession->session_code,
            (float) $updatedSession->cr
        ));
    }

    public function recalculateAij(AhpService $ahpService, AhpAggregationService $aggregationService): RedirectResponse
    {
        try {
            $n1 = AhpSession::with('respondent')->where('session_code', 'AHP-N1-ORIGINAL')->firstOrFail();
            $n2 = AhpSession::with('respondent')->where('session_code', 'AHP-N2-REVISED')->firstOrFail();

            if ($n1->respondent) {
                $n1->update([
                    'confirmation_status' => $n1->respondent->confirmation_status,
                    'is_simulation' => ! $n1->respondent->isConfirmed(),
                ]);
            }
            if ($n2->respondent) {
                $n2->update([
                    'confirmation_status' => $n2->respondent->confirmation_status,
                    'is_simulation' => ! $n2->respondent->isConfirmed(),
                ]);
            }

            $n1 = $ahpService->evaluateAndPersistSession($n1);
            $n2 = $ahpService->evaluateAndPersistSession($n2);

            $aij = $aggregationService->aggregateSessions(
                [$n1, $n2],
                'AHP-AIJ-COMBINED-SIM',
                'AHP Gabungan Narasumber N1 & N2 (Geometric Mean)',
                Auth::id()
            );

            return redirect()->route('admin.ahp.show', 'AHP-AIJ-COMBINED-SIM')
                ->with('status', sprintf(
                    'Agregasi Geometric Mean (AIJ) berhasil dihitung ulang (CR = %.8f, Status: %s).',
                    (float) $aij->cr,
                    $aij->is_simulation ? 'Simulasi' : 'Tervalidasi'
                ));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['ahp' => $e->getMessage()]);
        }
    }
}
