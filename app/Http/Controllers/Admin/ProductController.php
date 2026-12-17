<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\Product;
use App\Models\ProductEvaluation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $brands = Brand::orderBy('name')->get();
        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get();
        $datasetVersion = DatasetVersion::current();

        $query = Product::with([
            'brand',
            'evaluations' => function ($q) use ($datasetVersion) {
                if ($datasetVersion) {
                    $q->where('dataset_version_id', $datasetVersion->id);
                }
            },
        ]);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', "%{$search}%"));
            });
        }

        $brandId = $request->query('brand_id');
        if ($brandId !== null && $brandId !== '') {
            $query->where('brand_id', (int) $brandId);
        }

        $verification = trim((string) $request->query('verification_status', ''));
        if ($verification !== '') {
            $query->where('verification_status', $verification);
        }

        $products = $query->orderBy('numeric_order')->paginate(15)->withQueryString();

        return view('admin.products.index', compact(
            'products',
            'brands',
            'criteria',
            'datasetVersion',
            'search',
            'brandId',
            'verification'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16', 'regex:/^A\d+$/i', 'unique:products,code'],
            'brand_id' => ['required', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:255'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_license_note' => ['nullable', 'string', 'max:255'],
            'actual_price_idr' => ['nullable', 'integer', 'min:1'],
            'package_volume_value' => ['nullable', 'numeric', 'gt:0'],
            'package_volume_unit' => ['nullable', Rule::in(['ml', 'gr'])],
            'skin_type_claim' => ['nullable', 'string', 'max:120'],
            'active_ingredients_verified' => ['nullable', 'string', 'max:1000'],
            'texture_label' => ['nullable', 'string', 'max:120'],
            'verification_status' => ['required', Rule::in(['verified', 'partial_needs_verification', 'unverified'])],
            'audit_notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'scores' => ['nullable', 'array'],
        ], [
            'code.unique' => 'Kode alternatif tersebut sudah digunakan oleh produk lain.',
            'code.regex' => 'Format kode alternatif wajib diawali huruf A diikuti angka (contoh: A31).',
        ]);

        $code = strtoupper(trim($validated['code']));
        $numericOrder = (int) ltrim($code, 'A');
        $imagePath = $this->resolveAdminImageInput(
            $request->file('image_file'),
            $validated['image_url'] ?? null,
            $code
        );
        $pricePer100Ml = $this->computePricePer100Ml(
            $validated['actual_price_idr'] ?? null,
            $validated['package_volume_value'] ?? null,
            $validated['package_volume_unit'] ?? null
        );

        DB::transaction(function () use ($validated, $code, $numericOrder, $imagePath, $pricePer100Ml, $request): void {
            $product = Product::create([
                'code' => $code,
                'numeric_order' => $numericOrder,
                'brand_id' => $validated['brand_id'],
                'name' => trim($validated['name']),
                'slug' => Str::slug($code . '-' . $validated['name']) . '-' . Str::lower(Str::random(4)),
                'image_url' => $imagePath,
                'image_license_note' => $validated['image_license_note'] ?? null,
                'actual_price_idr' => $validated['actual_price_idr'] ?? null,
                'package_volume_value' => $validated['package_volume_value'] ?? null,
                'package_volume_unit' => $validated['package_volume_unit'] ?? null,
                'price_per_100ml_idr' => $pricePer100Ml,
                'skin_type_claim' => $validated['skin_type_claim'] ?? null,
                'active_ingredients_verified' => $validated['active_ingredients_verified'] ?? null,
                'texture_label' => $validated['texture_label'] ?? null,
                'verification_status' => $validated['verification_status'],
                'audit_notes' => $validated['audit_notes'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $datasetVersion = DatasetVersion::current();
            if ($datasetVersion && ! empty($validated['scores']) && is_array($validated['scores'])) {
                $criteria = Criterion::where('is_active', true)->get()->keyBy('code');
                foreach ($criteria as $cCode => $criterion) {
                    if (isset($validated['scores'][$cCode]) && is_numeric($validated['scores'][$cCode])) {
                        $score = (int) $validated['scores'][$cCode];
                        if ($score >= $criterion->scale_min && $score <= $criterion->scale_max) {
                            ProductEvaluation::updateOrCreate(
                                [
                                    'dataset_version_id' => $datasetVersion->id,
                                    'product_id' => $product->id,
                                    'criterion_id' => $criterion->id,
                                ],
                                [
                                    'score' => $score,
                                    'verification_status' => $product->verification_status,
                                    'updated_by' => Auth::id(),
                                ]
                            );
                        }
                    }
                }
            }
        });

        return redirect()->route('admin.products.index')
            ->with('status', "Produk {$code} berhasil ditambahkan. Sesi SAW ditandai perlu dihitung ulang.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16', 'regex:/^A\d+$/i', Rule::unique('products', 'code')->ignore($product->id)],
            'brand_id' => ['required', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:255'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_license_note' => ['nullable', 'string', 'max:255'],
            'actual_price_idr' => ['nullable', 'integer', 'min:1'],
            'package_volume_value' => ['nullable', 'numeric', 'gt:0'],
            'package_volume_unit' => ['nullable', Rule::in(['ml', 'gr'])],
            'skin_type_claim' => ['nullable', 'string', 'max:120'],
            'active_ingredients_verified' => ['nullable', 'string', 'max:1000'],
            'texture_label' => ['nullable', 'string', 'max:120'],
            'verification_status' => ['required', Rule::in(['verified', 'partial_needs_verification', 'unverified'])],
            'audit_notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $code = strtoupper(trim($validated['code']));
        $imagePath = $this->resolveAdminImageInput(
            $request->file('image_file'),
            $validated['image_url'] ?? null,
            $code
        );
        $pricePer100Ml = $this->computePricePer100Ml(
            $validated['actual_price_idr'] ?? null,
            $validated['package_volume_value'] ?? null,
            $validated['package_volume_unit'] ?? null
        );

        $product->update([
            'code' => $code,
            'numeric_order' => (int) ltrim($code, 'A'),
            'brand_id' => $validated['brand_id'],
            'name' => trim($validated['name']),
            'image_url' => $imagePath,
            'image_license_note' => $validated['image_license_note'] ?? null,
            'actual_price_idr' => $validated['actual_price_idr'] ?? null,
            'package_volume_value' => $validated['package_volume_value'] ?? null,
            'package_volume_unit' => $validated['package_volume_unit'] ?? null,
            'price_per_100ml_idr' => $pricePer100Ml,
            'skin_type_claim' => $validated['skin_type_claim'] ?? null,
            'active_ingredients_verified' => $validated['active_ingredients_verified'] ?? null,
            'texture_label' => $validated['texture_label'] ?? null,
            'verification_status' => $validated['verification_status'],
            'audit_notes' => $validated['audit_notes'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', "Data produk {$product->code} berhasil diperbarui. Sesi SAW lama tetap aman melalui snapshot dan ditandai perlu hitung ulang.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $code = $product->code;
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('status', "Produk {$code} berhasil dihapus dari master aktif. Snapshot perhitungan lama tetap utuh.");
    }

    /**
     * Compute verified price per 100 ml strictly when unit is 'ml' (grams are NOT treated as milliliters).
     */
    private function computePricePer100Ml(mixed $priceIdr, mixed $volumeValue, ?string $unit): ?float
    {
        if ($priceIdr === null || $volumeValue === null || $unit !== 'ml') {
            return null;
        }

        $price = (float) $priceIdr;
        $vol = (float) $volumeValue;
        if ($price <= 0.0 || $vol <= 0.0) {
            return null;
        }

        return round(($price / $vol) * 100.0, 2);
    }

    /**
     * Save uploaded product image to public/images/products/{code}.{ext} or normalize image_url path.
     */
    private function resolveAdminImageInput(?UploadedFile $uploadedFile, ?string $rawImageUrl, string $code): ?string
    {
        if ($uploadedFile !== null && $uploadedFile->isValid()) {
            $dir = public_path('images/products');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $ext = match (mime_content_type($uploadedFile->getPathname())) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => throw \Illuminate\Validation\ValidationException::withMessages([
                    'image_file' => 'Gunakan gambar JPEG, PNG, atau WebP.',
                ]),
            };
            $filename = "{$code}.{$ext}";
            $uploadedFile->move($dir, $filename);

            return "images/products/{$filename}";
        }

        $trimmed = trim((string) $rawImageUrl);
        if ($trimmed === '') {
            return Product::findLocalProductImagePath($code);
        }

        return preg_match('/^(https?:)?\/\//i', $trimmed) === 1
            ? $trimmed
            : ltrim($trimmed, '/');
    }
}
