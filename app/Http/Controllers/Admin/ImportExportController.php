<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DatasetVersion;
use App\Models\SawSession;
use App\Services\ImportExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImportExportController extends Controller
{
    public function index(): View
    {
        $sawSessions = SawSession::orderByDesc('updated_at')->get();
        $datasetVersions = DatasetVersion::orderByDesc('id')->get();
        $currentVersion = DatasetVersion::current();

        return view('admin.import-export.index', compact('sawSessions', 'datasetVersions', 'currentVersion'));
    }

    public function exportSaw(Request $request, SawSession $sawSession, ImportExportService $service): BinaryFileResponse|RedirectResponse
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));

        try {
            $path = $service->exportSawSession($sawSession, $format);
            $downloadName = "{$sawSession->session_code}_" . date('Ymd_His') . ".{$format}";

            return response()->download($path, $downloadName)->deleteFileAfterSend(true);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['export' => $e->getMessage()]);
        }
    }

    public function exportMatrix(Request $request, ImportExportService $service): BinaryFileResponse|RedirectResponse
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $versionId = $request->query('version_id');
        $datasetVersion = $versionId
            ? DatasetVersion::findOrFail((int) $versionId)
            : DatasetVersion::current();

        if (! $datasetVersion) {
            return back()->withErrors(['export' => 'Versi dataset tidak ditemukan.']);
        }

        try {
            $path = $service->exportDecisionMatrix($datasetVersion, $format);
            $downloadName = "Matriks_Keputusan_{$datasetVersion->version_code}.{$format}";

            return response()->download($path, $downloadName)->deleteFileAfterSend(true);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['export' => $e->getMessage()]);
        }
    }

    public function importMatrix(Request $request, ImportExportService $service): RedirectResponse
    {
        $request->validate([
            'dataset_version_id' => ['required', 'exists:dataset_versions,id'],
            'import_file' => ['required', 'file', 'max:5120'],
        ], [
            'import_file.required' => 'Pilih file .xlsx atau .csv untuk diimpor.',
        ]);

        $file = $request->file('import_file');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $datasetVersion = DatasetVersion::findOrFail((int) $request->input('dataset_version_id'));

        try {
            $result = $service->importDecisionMatrix($file->getRealPath(), $ext, $datasetVersion, Auth::id());

            return back()->with(
                'status',
                "Impor berhasil: {$result['updated_products']} produk ({$result['updated_cells']} nilai matriks) diperbarui pada {$datasetVersion->version_code}. Sesi SAW ditandai perlu hitung ulang."
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['import' => $e->getMessage()]);
        }
    }
}
