<?php

namespace App\Http\Controllers;

use App\Models\AhpSession;
use App\Models\AppSetting;
use App\Models\Brand;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\Product;
use App\Models\ProductEvaluation;
use App\Models\Respondent;
use App\Models\SawSession;
use App\Services\RankingService;
use App\Services\SensitivityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    private function getPublishedGeneralSaw(): ?SawSession
    {
        $publishedSawId = AppSetting::getValue('published_general_saw_session_id');
        $isGeneralPublished = (bool) AppSetting::getValue('general_recommendation_published', false);

        if (! $isGeneralPublished || ! $publishedSawId || ! \App\Models\Respondent::hasConfirmedRevision()) {
            return null;
        }

        return SawSession::with([
            'datasetVersion',
            'ahpSession.criterionWeights.criterion',
            'rankingResults.product.brand',
            'rankingResults.product.evaluations.criterion',
        ])
            ->where('id', $publishedSawId)
            ->where('is_published', true)
            ->where('is_simulation', false)->where('approval_status', 'approved')
            ->first();
    }

    private function faqList(): array
    {
        return [
            [
                'q' => 'Untuk jenis kulit apa rekomendasi di Cloudie Glow ini dibuat?',
                'a' => ' Seluruh daftar produk dan bobot penilaian di aplikasi ini difokuskan khusus untuk perawatan kulit berminyak bagi pengguna berusia 15 tahun ke atas.',
            ],
            [
                'q' => 'Bagaimana cara kerja metode AHP dan SAW di website ini?',
                'a' => 'Metode AHP dipakai terlebih dahulu untuk menghitung bobot kepentingan dari kriteria aktif serta memastikan perbandingan yang dipilih konsisten (CR maksimal 0,10). Setelah bobotnya valid, metode SAW menormalisasi nilai tiap produk dan menjumlahkannya menjadi skor peringkat.',
            ],
            [
                'q' => 'Apakah skor 0,98 berarti produknya 98% pasti cocok di kulit saya?',
                'a' => 'Bukan. Angka skor SAW menunjukkan urutan kecocokan produk terhadap prioritas kriteria yang dipilih pada model perhitungan, bukan persentase kecocokan klinis atau jaminan hasil medis.',
            ],
            [
                'q' => 'Apa bedanya Rekomendasi Umum dengan Find My Match?',
                'a' => 'Rekomendasi Umum memakai hasil penggabungan penilaian dua narasumber kulit berminyak. Kalau kamu ingin bobot kriteria yang mengikuti seleramu sendiri—misalnya lebih mementingkan harga terjangkau daripada popularitas merek—kamu bisa mengisi kuesioner singkat di menu Find My Match tanpa perlu membuat akun.',
            ],
            [
                'q' => 'Kenapa ada dua produk yang memiliki nomor peringkat sama?',
                'a' => 'Jika dua produk punya nilai skor kriteria yang persis sama pada semua aspek, nilai preferensi akhirnya juga identik. Sistem menerapkan aturan peringkat seri (misalnya sama-sama peringkat #5, lalu produk berikutnya di urutan #7).',
            ],
            [
                'q' => 'Apakah produk di sini bisa langsung dibeli lewat website?',
                'a' => 'Tidak. Cloudie Glow merupakan aplikasi Sistem Pendukung Keputusan untuk membantu memilih facial wash secara objektif, bukan situs belanja online.',
            ],
        ];
    }

    public function home(): View
    {
        $datasetVersion = DatasetVersion::current();
        $criteria = Criterion::with('scales')
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();

        $publishedSawSession = $this->getPublishedGeneralSaw();
        $isGeneralPublished = $publishedSawSession !== null;

        $rankingByProductId = [];
        if ($publishedSawSession) {
            foreach ($publishedSawSession->rankingResults as $rankRow) {
                if ($rankRow->product_id) {
                    $rankingByProductId[$rankRow->product_id] = $rankRow;
                }
            }
            $featuredProducts = $publishedSawSession->rankingResults
                ->filter(fn ($r) => $r->product !== null)
                ->take(8)
                ->map(fn ($r) => $r->product)
                ->values();
        } else {
            $featuredProducts = Product::with(['brand', 'evaluations' => function ($q) use ($datasetVersion) {
                if ($datasetVersion) {
                    $q->where('dataset_version_id', $datasetVersion->id)->with('criterion');
                }
            }])
                ->where('is_active', true)
                ->orderBy('numeric_order')
                ->take(8)
                ->get();
        }

        $stats = [
            'products_count' => Product::where('is_active', true)->count(),
            'brands_count' => Brand::where('is_active', true)->count(),
            'criteria_count' => $criteria->count(),
            'evaluations_count' => $datasetVersion
                ? ProductEvaluation::where('dataset_version_id', $datasetVersion->id)->count()
                : ProductEvaluation::count(),
            'respondents_count' => Respondent::where('is_active', true)->count(),
        ];

        $faqs = array_slice($this->faqList(), 0, 5);

        return view('public.home', compact(
            'datasetVersion',
            'criteria',
            'stats',
            'featuredProducts',
            'publishedSawSession',
            'rankingByProductId',
            'isGeneralPublished',
            'faqs'
        ));
    }

    public function discover(Request $request): View
    {
        $datasetVersion = DatasetVersion::current();
        $brands = Brand::where('is_active', true)->orderBy('name')->get();
        $publishedSaw = $this->getPublishedGeneralSaw();

        $rankingByProductId = [];
        if ($publishedSaw) {
            foreach ($publishedSaw->rankingResults as $r) {
                if ($r->product_id) {
                    $rankingByProductId[$r->product_id] = $r;
                }
            }
        }

        $query = Product::with([
            'brand',
            'evaluations' => function ($q) use ($datasetVersion) {
                if ($datasetVersion) {
                    $q->where('dataset_version_id', $datasetVersion->id)->with('criterion');
                }
            },
        ])->where('is_active', true);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', "%{$search}%"));
            });
        }

        $brandSlug = trim((string) $request->query('brand', ''));
        if ($brandSlug !== '') {
            $query->whereHas('brand', fn ($bq) => $bq->where('slug', $brandSlug));
        }

        $skinType = trim((string) $request->query('skin_type', ''));
        if ($skinType !== '') {
            $query->where('skin_type_claim', $skinType);
        }

        $texture = trim((string) $request->query('texture', ''));
        if ($texture !== '') {
            $query->where('texture_label', $texture);
        }

        $sort = (string) $request->query('sort', 'code');
        if ($sort === 'name') {
            $query->orderBy('name');
        } else {
            $query->orderBy('numeric_order');
        }

        $products = $query->paginate(12)->withQueryString();

        $skinTypeOptions = Product::where('is_active', true)
            ->whereNotNull('skin_type_claim')
            ->distinct()
            ->pluck('skin_type_claim');

        $textureOptions = Product::where('is_active', true)
            ->whereNotNull('texture_label')
            ->distinct()
            ->pluck('texture_label');

        $hasAnyVerifiedPrice = Product::whereNotNull('price_per_100ml_idr')->exists();

        return view('public.discover', compact(
            'datasetVersion',
            'brands',
            'products',
            'search',
            'brandSlug',
            'skinType',
            'texture',
            'sort',
            'skinTypeOptions',
            'textureOptions',
            'hasAnyVerifiedPrice',
            'rankingByProductId'
        ));
    }

    public function productDetail(Request $request, string $slug): View
    {
        $datasetVersion = DatasetVersion::current();
        $product = Product::with([
            'brand',
            'dataSources',
            'evaluations' => function ($q) use ($datasetVersion) {
                if ($datasetVersion) {
                    $q->where('dataset_version_id', $datasetVersion->id)
                        ->with(['criterion.scales']);
                }
            },
        ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $publishedSaw = $this->getPublishedGeneralSaw();
        $availableSessions = collect();
        if ($publishedSaw) {
            $availableSessions->put('SAW-AIJ-COMBINED-SIM', $publishedSaw);
        }
        foreach (SawSession::whereIn('session_code', ['SAW-N1-BASELINE', 'SAW-N2-BASELINE'])->get() as $s) {
            $availableSessions->put($s->session_code, $s);
        }

        $selectedSessionCode = (string) $request->query('session', $publishedSaw ? 'SAW-AIJ-COMBINED-SIM' : 'SAW-N1-BASELINE');
        if (! $availableSessions->has($selectedSessionCode)) {
            $selectedSessionCode = (string) $availableSessions->keys()->first();
        }
        $selectedSawSession = $availableSessions->get($selectedSessionCode);

        $productRankRow = null;
        $productSawDetails = collect();
        if ($selectedSawSession) {
            $productRankRow = $selectedSawSession->rankingResults()
                ->where('product_code_snapshot', $product->code)
                ->first();
            $productSawDetails = $selectedSawSession->details()
                ->with('criterion')
                ->where('product_code_snapshot', $product->code)
                ->get()
                ->sortBy(fn ($d) => $d->criterion?->display_order);
        }

        return view('public.product-detail', compact(
            'product',
            'datasetVersion',
            'availableSessions',
            'selectedSessionCode',
            'selectedSawSession',
            'productRankRow',
            'productSawDetails'
        ));
    }

    public function generalRecommendation(Request $request): View
    {
        $publishedSaw = $this->getPublishedGeneralSaw();
        $academicSessions = SawSession::with(['ahpSession.criterionWeights.criterion', 'datasetVersion', 'rankingResults.product.brand'])
            ->whereIn('session_code', ['SAW-N1-BASELINE', 'SAW-N2-BASELINE'])
            ->get()
            ->keyBy('session_code');

        $selectedTab = (string) $request->query('view', 'general');
        $activeSaw = match ($selectedTab) {
            'n1' => $academicSessions->get('SAW-N1-BASELINE'),
            'n2' => $academicSessions->get('SAW-N2-BASELINE'),
            default => $publishedSaw,
        };

        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get();

        return view('public.recommendations-general', compact(
            'publishedSaw',
            'academicSessions',
            'selectedTab',
            'activeSaw',
            'criteria'
        ));
    }

    public function compare(Request $request): View
    {
        $datasetVersion = DatasetVersion::current();
        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get();
        $allProducts = Product::with('brand')->where('is_active', true)->orderBy('numeric_order')->get();

        $requestedCodes = array_values(array_filter((array) $request->query('codes', [])));
        if (empty($requestedCodes)) {
            $requestedCodes = ['A27', 'A6', 'A20'];
        }
        $requestedCodes = array_slice(array_unique(array_map('strtoupper', $requestedCodes)), 0, 4);

        $comparedProducts = Product::with([
            'brand',
            'evaluations' => function ($q) use ($datasetVersion) {
                if ($datasetVersion) {
                    $q->where('dataset_version_id', $datasetVersion->id)->with('criterion');
                }
            },
        ])
            ->whereIn('code', $requestedCodes)
            ->where('is_active', true)
            ->get()
            ->sortBy(fn ($p) => array_search($p->code, $requestedCodes, true))
            ->values();

        $publishedSaw = $this->getPublishedGeneralSaw();
        $rankMap = [];
        $contribMap = [];
        if ($publishedSaw && is_array($publishedSaw->calculation_snapshot)) {
            foreach ($publishedSaw->calculation_snapshot['rankings'] ?? [] as $r) {
                $rankMap[$r['code']] = $r;
            }
            $contribMap = $publishedSaw->calculation_snapshot['contribution_matrix'] ?? [];
        }

        return view('public.compare', compact(
            'datasetVersion',
            'criteria',
            'allProducts',
            'requestedCodes',
            'comparedProducts',
            'publishedSaw',
            'rankMap',
            'contribMap'
        ));
    }

    public function about(Request $request): View
    {
        $criteria = Criterion::with('scales')->where('is_active', true)->orderBy('display_order')->get();
        $datasetVersion = DatasetVersion::current();

        $ahpSessions = AhpSession::with(['respondent', 'criterionWeights.criterion', 'memberLinks.memberSession'])
            ->whereIn('session_code', ['AHP-N1-ORIGINAL', 'AHP-N2-REVISED', 'AHP-AIJ-COMBINED-SIM'])
            ->get()
            ->keyBy('session_code');

        $selectedCode = (string) $request->query('session', 'AHP-AIJ-COMBINED-SIM');
        if (! $ahpSessions->has($selectedCode)) {
            $selectedCode = 'AHP-AIJ-COMBINED-SIM';
        }
        $activeAhpSession = $ahpSessions->get($selectedCode) ?? $ahpSessions->first();

        return view('public.about', compact('criteria', 'datasetVersion', 'ahpSessions', 'activeAhpSession', 'selectedCode'));
    }

    public function sawCalculations(Request $request, RankingService $rankingService, SensitivityService $sensitivity): View
    {
        $scenarioCodes = ['SAW-AIJ-COMBINED-SIM', 'SAW-N1-BASELINE', 'SAW-N2-BASELINE'];
        $sawSessions = SawSession::with(['ahpSession', 'datasetVersion'])
            ->whereIn('session_code', $scenarioCodes)
            ->get()
            ->keyBy('session_code');

        $selectedScenario = (string) $request->query('scenario', 'SAW-AIJ-COMBINED-SIM');
        if (! $sawSessions->has($selectedScenario)) {
            $selectedScenario = 'SAW-AIJ-COMBINED-SIM';
        }
        $activeSawSession = $sawSessions->get($selectedScenario) ?? $sawSessions->first();
        $selectedScenario = $activeSawSession?->session_code;
        $analysis = $sensitivity->analyze(
            $activeSawSession?->calculation_snapshot ?? [],
            (string) $request->query('criterion'),
            $request->integer('change', 0),
            $request->query('mode') === 'all',
            $request->has('weights') ? $request->array('weights') : null
        );
        $comparison = $rankingService->compareScenarios(['SAW-N1-BASELINE', 'SAW-N2-BASELINE', 'SAW-AIJ-COMBINED-SIM']);

        return view('public.saw-calculations', compact(
            'sawSessions',
            'activeSawSession',
            'selectedScenario',
            'analysis',
            'comparison'
        ));
    }

    public function faq(): View
    {
        $faqs = $this->faqList();

        return view('public.faq', compact('faqs'));
    }
}
