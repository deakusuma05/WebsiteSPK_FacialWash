<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalculateAhpRequest;
use App\Models\ConsumerSession;
use App\Services\AhpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class AhpController extends Controller
{
    private const SESSION_KEY = 'ahp_individual';

    public function __construct(
        protected AhpService $ahpService
    ) {}

    public function index(Request $request): View
    {
        $criteria = $this->ahpService->getIndividualCriteria();
        $pairDefinitions = $this->ahpService->getIndividualPairDefinitions();
        $saatyScales = $this->ahpService->getSaatyScales();

        $sessionState = $request->session()->get(self::SESSION_KEY);
        $savedPairs = is_array($sessionState['pairs'] ?? null) ? $sessionState['pairs'] : [];
        $hasExistingResult = is_array($sessionState['result'] ?? null);
        $existingIsConsistent = $hasExistingResult ? (bool) ($sessionState['result']['is_consistent'] ?? false) : null;

        return view('ahp.index', compact(
            'criteria',
            'pairDefinitions',
            'saatyScales',
            'savedPairs',
            'hasExistingResult',
            'existingIsConsistent'
        ));
    }

    public function calculate(CalculateAhpRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $result = $this->ahpService->calculateIndividualAhp($validated['pairs']);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('ahp.index')
                ->withInput()
                ->withErrors(['ahp_calculation' => $e->getMessage()]);
        }

        $token = $this->ensureSessionToken($request);
        $persistedSession = $this->ahpService->persistIndividualSession($token, $result);

        $request->session()->put(self::SESSION_KEY, [
            'token' => $token,
            'ahp_session_id' => $persistedSession?->id,
            'ahp_session_code' => $persistedSession?->session_code,
            'pairs' => $result['pairs'],
            'result' => $result,
        ]);
        $request->session()->forget('saw_individual');

        return redirect()->route('ahp.summary');
    }

    public function summary(Request $request): View|RedirectResponse
    {
        $sessionState = $request->session()->get(self::SESSION_KEY);
        $result = $sessionState['result'] ?? null;

        if (! is_array($result)) {
            return redirect()
                ->route('ahp.index')
                ->with('ahp_notice', 'Silakan isi 10 perbandingan berpasangan kriteria terlebih dahulu untuk melihat ringkasan hasil AHP.');
        }

        $criteria = $result['criteria'];
        $saatyScales = $this->ahpService->getSaatyScales();
        $ahpSessionCode = $sessionState['ahp_session_code'] ?? null;

        return view('ahp.summary', compact(
            'result',
            'criteria',
            'saatyScales',
            'ahpSessionCode'
        ));
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->session()->forget([self::SESSION_KEY, 'saw_individual']);
        // Generate a fresh token so the next calculation creates a brand-new isolated session
        $request->session()->put(self::SESSION_KEY . '_token', ConsumerSession::generateToken());

        return redirect()
            ->route('ahp.index')
            ->with('ahp_notice', 'Sesi perhitungan AHP baru telah dimulai. Hasil perhitungan sebelumnya tidak digunakan.');
    }

    protected function ensureSessionToken(Request $request): string
    {
        $tokenKey = self::SESSION_KEY . '_token';
        $token = $request->session()->get($tokenKey);

        if (! is_string($token) || strlen($token) !== 64) {
            $token = ConsumerSession::generateToken();
            $request->session()->put($tokenKey, $token);
        }

        return $token;
    }
}
