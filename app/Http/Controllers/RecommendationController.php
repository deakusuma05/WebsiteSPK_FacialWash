<?php

namespace App\Http\Controllers;

use App\Models\AhpSession;
use App\Services\SawService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class RecommendationController extends Controller
{
    private const AHP_SESSION_KEY = 'ahp_individual';
    private const SAW_SESSION_KEY = 'saw_individual';

    public function __construct(
        protected SawService $sawService
    ) {}

    public function calculate(Request $request): RedirectResponse
    {
        $ahpState = $request->session()->get(self::AHP_SESSION_KEY);
        $ahpResult = is_array($ahpState['result'] ?? null) ? $ahpState['result'] : null;

        if ($ahpResult === null) {
            return redirect()
                ->route('ahp.index')
                ->with('ahp_notice', 'Silakan lengkapi perhitungan AHP terlebih dahulu sebelum menjalankan perangkingan SAW.');
        }

        if (! ($ahpResult['is_consistent'] ?? false) || (float) ($ahpResult['cr'] ?? 1.0) > 0.10) {
            return redirect()
                ->route('ahp.summary')
                ->withErrors([
                    'saw_gate' => 'Perhitungan SAW ditolak karena matriks AHP belum konsisten (CR > 0,10). Perbaiki perbandingan AHP terlebih dahulu.',
                ]);
        }

        $token = is_string($ahpState['token'] ?? null) ? $ahpState['token'] : null;
        $ahpSessionId = $ahpState['ahp_session_id'] ?? null;
        $ahpSession = $ahpSessionId ? AhpSession::find($ahpSessionId) : null;

        try {
            $sawResult = $this->sawService->calculateForIndividualAhpSession($ahpResult, $token, $ahpSession);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('ahp.summary')
                ->withErrors(['saw_gate' => $e->getMessage()]);
        }

        $request->session()->put(self::SAW_SESSION_KEY, [
            'token' => $token,
            'ahp_calculated_at' => $ahpResult['calculated_at'] ?? null,
            'saw_session_id' => $sawResult['saw_session_id'] ?? null,
            'saw_session_code' => $sawResult['saw_session_code'] ?? null,
            'result' => $sawResult,
        ]);

        return redirect()->route('saw.results');
    }

    public function results(Request $request): View|RedirectResponse
    {
        $ahpState = $request->session()->get(self::AHP_SESSION_KEY);
        $ahpResult = is_array($ahpState['result'] ?? null) ? $ahpState['result'] : null;

        if ($ahpResult === null) {
            return redirect()
                ->route('ahp.index')
                ->with('ahp_notice', 'Silakan isi perbandingan berpasangan AHP terlebih dahulu.');
        }

        if (! ($ahpResult['is_consistent'] ?? false) || (float) ($ahpResult['cr'] ?? 1.0) > 0.10) {
            return redirect()
                ->route('ahp.summary')
                ->withErrors([
                    'saw_gate' => 'Hasil SAW tidak dapat diakses karena penilaian AHP saat ini belum konsisten (CR > 0,10).',
                ]);
        }

        $sawState = $request->session()->get(self::SAW_SESSION_KEY);
        $sawResult = is_array($sawState['result'] ?? null) ? $sawState['result'] : null;

        if (
            $sawResult === null
            || ($sawState['ahp_calculated_at'] ?? null) !== ($ahpResult['calculated_at'] ?? null)
        ) {
            return redirect()
                ->route('ahp.summary')
                ->with('ahp_notice', 'Silakan jalankan perhitungan SAW dari halaman ringkasan AHP Anda.');
        }

        return view('saw.results', [
            'sawResult' => $sawResult,
            'ahpResult' => $ahpResult,
        ]);
    }
}
