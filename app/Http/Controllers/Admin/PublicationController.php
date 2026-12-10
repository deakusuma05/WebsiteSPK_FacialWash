<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PublicationWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class PublicationController extends Controller
{
    public function index(PublicationWorkflowService $workflowService): View
    {
        $readiness = $workflowService->getReadinessReport();

        return view('admin.publication.index', compact('readiness'));
    }

    public function approveReview(PublicationWorkflowService $workflowService): RedirectResponse
    {
        try {
            $saw = $workflowService->approveCombinedSessionForPublication((int) Auth::id());

            return back()->with('status', "Sesi {$saw->session_code} telah melewati tahap Review & Disetujui (Approved). Kini siap dipublikasikan.");
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['publication' => $e->getMessage()]);
        }
    }

    public function publish(PublicationWorkflowService $workflowService): RedirectResponse
    {
        try {
            $saw = $workflowService->publishCombinedSession((int) Auth::id());

            return back()->with('status', "Rekomendasi Umum ({$saw->session_code}) resmi DIPUBLIKASIKAN ke halaman konsumen.");
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['publication' => $e->getMessage()]);
        }
    }

    public function unpublish(PublicationWorkflowService $workflowService): RedirectResponse
    {
        $workflowService->unpublishCombinedSession((int) Auth::id());

        return back()->with('status', 'Publikasi Rekomendasi Umum telah ditarik kembali menjadi status Belum Dipublikasikan.');
    }
}
