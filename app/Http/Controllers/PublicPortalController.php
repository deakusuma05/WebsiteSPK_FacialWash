<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Brand;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\Product;
use App\Models\ProductEvaluation;
use App\Models\Respondent;
use App\Models\SawSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function home(): View
    {
        $datasetVersion = DatasetVersion::current();
        $criteria = Criterion::with('scales')
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();

        $publishedSawId = AppSetting::getValue('published_general_saw_session_id');
        $isGeneralPublished = (bool) AppSetting::getValue('general_recommendation_published', false);

        $publishedSawSession = null;
        if ($isGeneralPublished && $publishedSawId) {
            $publishedSawSession = SawSession::with([
                'ahpSession.criterionWeights.criterion',
                'rankingResults.product.brand',
            ])
                ->where('id', $publishedSawId)
                ->where('is_published', true)
                ->first();
        }

        // Featured products: use official published ranking if available; otherwise show real active products ordered by code
        $rankingByProductId = [];
        if ($publishedSawSession) {
            foreach ($publishedSawSession->rankingResults as $rankRow) {
                $rankingByProductId[$rankRow->product_id] = $rankRow;
            }
            $featuredProducts = $publishedSawSession->rankingResults
                ->take(8)
                ->map(fn ($r) => $r->product)
                ->filter();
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
            'verified_price_count' => Product::whereNotNull('price_per_100ml_idr')->count(),
        ];

        $faqs = [
            [
                'q' => 'Apa itu Cloudie Glow dan untuk siapa aplikasi ini dirancang?',
                'a' => 'Cloudie Glow adalah Sistem Pendukung Keputusan (SPK) akademik yang membantu konsumen dengan jenis kulit berminyak (usia 15 tahun ke atas) memilih produk facial wash menggunakan kombinasi metode Analytical Hierarchy Process (AHP) dan Simple Additive Weighting (SAW).',
            ],
            [
                'q' => 'Mengapa menggunakan kombinasi metode AHP dan SAW?',
                'a' => 'Metode AHP digunakan untuk menentukan bobot prioritas 5 kriteria secara objektif melalui perbandingan berpasangan sekaligus menguji konsistensi penilaian (Consistency Ratio <= 0,10). Bobot yang valid kemudian diteruskan ke metode SAW untuk menormalisasi skor Benefit/Cost dan mengurutkan alternatif produk.',
            ],
            [
                'q' => 'Apakah skor SAW 0,98 berarti produk 98% cocok secara medis di kulit saya?',
                'a' => 'Tidak. Skor preferensi SAW adalah nilai preferensi matematis relatif berdasarkan model keputusan dan bobot kriteria yang dipilih, bukan persentase kecocokan klinis maupun diagnosis dermatologis.',
            ],
            [
                'q' => 'Apa perbedaan Rekomendasi Umum dan Find My Match (Rekomendasi Personal)?',
                'a' => 'Rekomendasi Umum menggunakan agregasi bobot narasumber (Geometric Mean / AIJ) yang telah diverifikasi dan disetujui admin. Sementara itu, Find My Match memungkinkan Anda mengisi kuesioner perbandingan berpasangan sendiri tanpa login sehingga bobot kriteria dihitung khusus sesuai prioritas pribadi Anda.',
            ],
            [
                'q' => 'Apakah saya bisa membeli produk langsung di website ini?',
                'a' => 'Tidak. Cloudie Glow adalah platform Sistem Pendukung Keputusan (SPK) objektif, bukan toko online (e-commerce), sehingga tidak menyediakan fitur keranjang belanja, pembayaran, maupun ulasan bintang fiktif.',
            ],
        ];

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

        $products = $query->orderBy('numeric_order')->paginate(12)->withQueryString();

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
            'skinTypeOptions',
            'textureOptions',
            'hasAnyVerifiedPrice'
        ));
    }

    public function brands(): View
    {
        $brands = Brand::withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('public.brands', compact('brands'));
    }

    public function productDetail(string $slug): View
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

        return view('public.product-detail', compact('product', 'datasetVersion'));
    }

    public function findMyMatchPreview(): View
    {
        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get();
        $brandsCount = Brand::where('is_active', true)->count();

        return view('public.find-my-match-preview', compact('criteria', 'brandsCount'));
    }

    public function about(Request $request): View
    {
        $criteria = Criterion::with('scales')->where('is_active', true)->orderBy('display_order')->get();
        $datasetVersion = DatasetVersion::current();

        $ahpSessions = \App\Models\AhpSession::with(['respondent', 'criterionWeights.criterion', 'memberLinks.memberSession'])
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
}
