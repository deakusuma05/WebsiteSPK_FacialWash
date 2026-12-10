<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\Product;
use App\Models\ProductEvaluation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DecisionMatrixController extends Controller
{
    public function index(Request $request): View
    {
        $versions = DatasetVersion::orderByDesc('id')->get();
        $versionId = $request->query('version_id');
        $activeVersion = $versionId
            ? DatasetVersion::findOrFail((int) $versionId)
            : (DatasetVersion::current() ?? $versions->first());

        $criteria = Criterion::with('scales')->where('is_active', true)->orderBy('display_order')->get();
        $search = trim((string) $request->query('q', ''));

        $productsQuery = Product::with([
            'brand',
            'evaluations' => function ($q) use ($activeVersion) {
                if ($activeVersion) {
                    $q->where('dataset_version_id', $activeVersion->id);
                }
            },
        ])->where('is_active', true);

        if ($search !== '') {
            $productsQuery->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', "%{$search}%"));
            });
        }

        $products = $productsQuery->orderBy('numeric_order')->paginate(15)->withQueryString();

        $totalActiveProducts = Product::where('is_active', true)->count();
        $expectedCells = $totalActiveProducts * $criteria->count();
        $filledCells = $activeVersion
            ? ProductEvaluation::where('dataset_version_id', $activeVersion->id)
                ->whereHas('product', fn ($q) => $q->where('is_active', true))
                ->whereIn('criterion_id', $criteria->pluck('id'))
                ->count()
            : 0;

        return view('admin.decision-matrix.index', compact(
            'versions',
            'activeVersion',
            'criteria',
            'products',
            'search',
            'expectedCells',
            'filledCells'
        ));
    }

    public function updateMatrix(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'dataset_version_id' => ['required', 'exists:dataset_versions,id'],
            'matrix' => ['required', 'array'],
        ]);

        $datasetVersion = DatasetVersion::findOrFail((int) $validated['dataset_version_id']);
        $criteria = Criterion::where('is_active', true)->get()->keyBy('id');

        foreach ($validated['matrix'] as $productId => $critScores) {
            if (! is_array($critScores)) {
                continue;
            }
            foreach ($critScores as $criterionId => $rawVal) {
                $criterion = $criteria->get((int) $criterionId);
                if (! $criterion) {
                    continue;
                }
                if ($rawVal === null || $rawVal === '' || ! is_numeric($rawVal)) {
                    return back()->withErrors([
                        'matrix' => "Nilai matriks pada kriteria {$criterion->code} tidak boleh kosong.",
                    ])->withInput();
                }
                $score = (int) $rawVal;
                if ($score < $criterion->scale_min || $score > $criterion->scale_max) {
                    return back()->withErrors([
                        'matrix' => "Nilai pada kriteria {$criterion->code} ({$score}) harus berada di antara {$criterion->scale_min} sampai {$criterion->scale_max}.",
                    ])->withInput();
                }
            }
        }

        $updatedCount = 0;
        DB::transaction(function () use ($validated, $datasetVersion, $criteria, &$updatedCount): void {
            foreach ($validated['matrix'] as $productId => $critScores) {
                foreach ($critScores as $criterionId => $rawVal) {
                    if (! $criteria->has((int) $criterionId)) {
                        continue;
                    }
                    ProductEvaluation::updateOrCreate(
                        [
                            'dataset_version_id' => $datasetVersion->id,
                            'product_id' => (int) $productId,
                            'criterion_id' => (int) $criterionId,
                        ],
                        [
                            'score' => (int) $rawVal,
                            'updated_by' => Auth::id(),
                        ]
                    );
                    $updatedCount++;
                }
            }
        });

        return back()->with('status', "{$updatedCount} sel matriks keputusan berhasil disimpan pada {$datasetVersion->version_code}. Sesi SAW ditandai perlu hitung ulang.");
    }

    public function createDatasetVersion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'version_code' => ['required', 'string', 'max:64', 'unique:dataset_versions,version_code'],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'version_code.unique' => 'Kode versi dataset tersebut sudah pernah digunakan.',
        ]);

        $current = DatasetVersion::current();

        $newVersion = DB::transaction(function () use ($validated, $current): DatasetVersion {
            DatasetVersion::query()->update(['is_current' => false]);

            $version = DatasetVersion::create([
                'version_code' => strtoupper(trim($validated['version_code'])),
                'name' => trim($validated['name']),
                'description' => $validated['description'] ?? null,
                'source_reference' => $current ? "Turunan dari {$current->version_code}" : 'Input Admin',
                'status' => 'active',
                'is_current' => true,
                'parent_version_id' => $current?->id,
                'created_by' => Auth::id(),
            ]);

            if ($current) {
                $existingEvals = ProductEvaluation::where('dataset_version_id', $current->id)->get();
                $now = now();
                $inserts = [];
                foreach ($existingEvals as $ev) {
                    $inserts[] = [
                        'dataset_version_id' => $version->id,
                        'product_id' => $ev->product_id,
                        'criterion_id' => $ev->criterion_id,
                        'score' => $ev->score,
                        'verification_status' => $ev->verification_status,
                        'audit_note' => $ev->audit_note,
                        'updated_by' => Auth::id(),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                foreach (array_chunk($inserts, 100) as $chunk) {
                    ProductEvaluation::insert($chunk);
                }
            }

            AppSetting::setValue('active_dataset_version_code', $version->version_code, 'string', null, Auth::id());

            return $version;
        });

        return redirect()->route('admin.decision-matrix.index', ['version_id' => $newVersion->id])
            ->with('status', "Versi dataset baru {$newVersion->version_code} berhasil dibuat dengan menyalin evaluasi sebelumnya tanpa merusak versi lama.");
    }
}
