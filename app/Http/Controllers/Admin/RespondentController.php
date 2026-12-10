<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\DataSource;
use App\Models\Product;
use App\Models\Respondent;
use App\Models\SawSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RespondentController extends Controller
{
    public function respondentsIndex(): View
    {
        $respondents = Respondent::with('ahpSessions')->orderBy('code')->get();

        return view('admin.respondents.index', compact('respondents'));
    }

    public function updateRespondent(Request $request, Respondent $respondent): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:150'],
            'profile_summary' => ['nullable', 'string', 'max:255'],
            'confirmation_status' => ['required', Rule::in(['confirmed', 'pending_reconfirmation'])],
            'confirmation_evidence_note' => [
                Rule::requiredIf(fn () => $request->input('confirmation_status') === 'confirmed'),
                'nullable',
                'string',
                'max:1000',
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'confirmation_evidence_note.required' => 'Catatan bukti konfirmasi ulang wajib diisi sebelum mengesahkan status narasumber menjadi Confirmed.',
        ]);

        $isConfirmed = $validated['confirmation_status'] === 'confirmed';

        $respondent->update([
            'label' => trim($validated['label']),
            'profile_summary' => $validated['profile_summary'] ?? null,
            'confirmation_status' => $validated['confirmation_status'],
            'confirmed_at' => $isConfirmed ? ($respondent->confirmed_at ?? now()) : null,
            'confirmation_evidence_note' => $validated['confirmation_evidence_note'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        // Flag active respondent AHP session & combined AIJ session to recalculate governance status
        AhpSession::where('respondent_id', $respondent->id)
            ->where('session_type', '!=', 'respondent_original_inconsistent')
            ->update([
                'confirmation_status' => $validated['confirmation_status'],
                'is_simulation' => ! $isConfirmed,
            ]);

        AhpSession::where('session_type', 'aij_combined')->update([
            'needs_recalculation' => true,
            'is_published' => false,
        ]);
        SawSession::where('session_type', 'general_aij')->update([
            'needs_recalculation' => true,
            'is_published' => false,
        ]);

        return back()->with(
            'status',
            "Status narasumber {$respondent->code} berhasil diperbarui. Silakan jalankan Hitung Ulang untuk menyinkronkan status simulasi/publikasi sesi gabungan AIJ."
        );
    }

    public function dataSourcesIndex(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $sourceType = trim((string) $request->query('source_type', ''));

        $query = DataSource::with(['product', 'criterion']);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }
        if ($sourceType !== '') {
            $query->where('source_type', $sourceType);
        }

        $sources = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $products = Product::orderBy('numeric_order')->get();
        $criteria = Criterion::orderBy('display_order')->get();

        return view('admin.data-sources.index', compact('sources', 'products', 'criteria', 'search', 'sourceType'));
    }

    public function storeDataSource(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'exists:products,id'],
            'criterion_id' => ['nullable', 'exists:criteria,id'],
            'source_type' => ['required', Rule::in(['product_reference', 'journal', 'official_brand', 'marketplace', 'interview_summary'])],
            'title' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:1000'],
            'captured_at' => ['nullable', 'date'],
            'verification_status' => ['required', Rule::in(['verified', 'partial_needs_verification', 'unverified'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DataSource::create($validated);

        return back()->with('status', 'Bukti sumber data baru berhasil disimpan.');
    }

    public function updateDataSource(Request $request, DataSource $dataSource): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:1000'],
            'captured_at' => ['nullable', 'date'],
            'verification_status' => ['required', Rule::in(['verified', 'partial_needs_verification', 'unverified'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $dataSource->update($validated);

        return back()->with('status', 'Bukti sumber data berhasil diperbarui.');
    }

    public function destroyDataSource(DataSource $dataSource): RedirectResponse
    {
        $dataSource->delete();

        return back()->with('status', 'Bukti sumber data berhasil dihapus.');
    }
}
