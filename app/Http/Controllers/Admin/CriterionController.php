<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Criterion;
use App\Models\CriterionScale;
use App\Models\SawSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CriterionController extends Controller
{
    public function index(): View
    {
        $criteria = Criterion::with('scales')->orderBy('display_order')->get();

        return view('admin.criteria.index', compact('criteria'));
    }

    public function updateCriterion(Request $request, Criterion $criterion): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'attribute' => ['required', Rule::in(['benefit', 'cost'])],
            'scale_min' => ['required', 'integer', 'min:1', 'max:10'],
            'scale_max' => ['required', 'integer', 'gte:scale_min', 'max:10'],
            'rubric_status' => ['required', Rule::in(['draft', 'approved'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $attributeChanged = $criterion->attribute !== $validated['attribute'];

        $criterion->update($validated);

        if ($attributeChanged) {
            SawSession::query()->update(['needs_recalculation' => true, 'is_published' => false]);
        }

        return back()->with('status', "Kriteria {$criterion->code} ({$criterion->name}) berhasil diperbarui.");
    }

    public function storeScale(Request $request, Criterion $criterion): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16'],
            'score' => ['required', 'integer', "min:{$criterion->scale_min}", "max:{$criterion->scale_max}"],
            'label' => ['required', 'string', 'max:255'],
            'priority_note' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(['draft', 'approved'])],
        ]);

        CriterionScale::updateOrCreate(
            [
                'criterion_id' => $criterion->id,
                'score' => $validated['score'],
            ],
            [
                'code' => strtoupper(trim($validated['code'])),
                'label' => trim($validated['label']),
                'priority_note' => $validated['priority_note'] ?? null,
                'status' => $validated['status'],
            ]
        );

        return back()->with('status', "Skala rubrik {$criterion->code} skor {$validated['score']} berhasil disimpan.");
    }

    public function updateScale(Request $request, CriterionScale $scale): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16'],
            'label' => ['required', 'string', 'max:255'],
            'priority_note' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(['draft', 'approved'])],
        ]);

        $scale->update([
            'code' => strtoupper(trim($validated['code'])),
            'label' => trim($validated['label']),
            'priority_note' => $validated['priority_note'] ?? null,
            'status' => $validated['status'],
        ]);

        return back()->with('status', "Rubrik {$scale->code} berhasil diperbarui.");
    }

    public function approveAllRubrics(): RedirectResponse
    {
        Criterion::query()->update(['rubric_status' => 'approved']);
        CriterionScale::query()->update(['status' => 'approved']);

        return back()->with('status', 'Seluruh rubrik penilaian C1–C5 telah disahkan menjadi status Approved.');
    }
}
