<?php

namespace Database\Seeders;

use App\Models\AhpSession;
use App\Models\AppSetting;
use App\Models\Brand;
use App\Models\Criterion;
use App\Models\CriterionScale;
use App\Models\DatasetVersion;
use App\Models\DataSource;
use App\Models\PairwiseComparison;
use App\Models\Product;
use App\Models\ProductEvaluation;
use App\Models\Respondent;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class BaselineDatasetSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('data/verified_baseline_dataset.json');
        if (! file_exists($path)) {
            throw new RuntimeException("Baseline dataset JSON not found at: {$path}");
        }

        $payload = json_decode((string) file_get_contents($path), true);
        if (! is_array($payload)) {
            throw new RuntimeException('Invalid baseline dataset JSON format.');
        }

        DB::transaction(function () use ($payload): void {
            $adminId = User::where('role', 'admin')->value('id');

            // 1. Dataset Version
            $meta = $payload['meta'];
            $datasetVersion = DatasetVersion::updateOrCreate(
                ['version_code' => $meta['dataset_code']],
                [
                    'name' => $meta['dataset_name'],
                    'description' => 'Dataset baseline resmi hasil ekstraksi workbook Kelompok 9 (30 produk A1-A30 x 5 kriteria = 150 nilai).',
                    'source_reference' => $meta['source_workbook'],
                    'status' => 'active',
                    'is_current' => true,
                    'created_by' => $adminId,
                ]
            );

            // Ensure only this version is current if no newer version exists
            DatasetVersion::where('id', '!=', $datasetVersion->id)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            // 2. Criteria & Draft Rubric Scales
            $criteriaByCode = [];
            foreach ($payload['criteria'] as $idx => $cData) {
                $criterion = Criterion::updateOrCreate(
                    ['code' => $cData['code']],
                    [
                        'name' => $cData['name'],
                        'attribute' => $cData['attribute'],
                        'scale_min' => $cData['scale_min'],
                        'scale_max' => $cData['scale_max'],
                        'rubric_status' => $cData['rubric_status'] ?? 'draft',
                        'description' => $cData['description'] ?? null,
                        'display_order' => $idx + 1,
                        'is_active' => true,
                    ]
                );
                $criteriaByCode[$criterion->code] = $criterion;

                foreach ($cData['scales'] as $scaleData) {
                    CriterionScale::updateOrCreate(
                        [
                            'criterion_id' => $criterion->id,
                            'score' => $scaleData['score'],
                        ],
                        [
                            'code' => $scaleData['code'],
                            'label' => $scaleData['label'],
                            'status' => $scaleData['status'] ?? 'draft',
                        ]
                    );
                }
            }

            // 3. Brands (29 unique real brands from Excel products)
            $brandsByName = [];
            foreach ($payload['brands'] as $brandName) {
                $brand = Brand::updateOrCreate(
                    ['name' => $brandName],
                    [
                        'slug' => Str::slug($brandName),
                        'is_active' => true,
                    ]
                );
                $brandsByName[$brandName] = $brand;
            }

            // 4. Products (30 alternatives A1..A30) + 150 Evaluations + Data Sources
            foreach ($payload['products'] as $pData) {
                $brand = $brandsByName[$pData['brand']] ?? throw new RuntimeException("Brand missing: {$pData['brand']}");
                $numericOrder = (int) ltrim((string) $pData['code'], 'A');

                $product = Product::updateOrCreate(
                    ['code' => $pData['code']],
                    [
                        'numeric_order' => $numericOrder,
                        'brand_id' => $brand->id,
                        'name' => $pData['name'],
                        'slug' => Str::slug($pData['code'] . '-' . $pData['name']),
                        'image_url' => Product::findLocalProductImagePath((string) $pData['code']),
                        'image_license_note' => null,
                        'actual_price_idr' => $pData['actual_price_idr'],
                        'package_volume_value' => $pData['package_volume_value'],
                        'package_volume_unit' => $pData['package_volume_unit'],
                        'price_per_100ml_idr' => $pData['price_per_100ml_idr'],
                        'skin_type_claim' => $pData['skin_type_claim_label'] ?? null,
                        'active_ingredients_verified' => $pData['active_ingredients_verified'],
                        'texture_label' => $pData['texture_category_label'] ?? null,
                        'verification_status' => $pData['verification_status'] ?? 'partial_needs_verification',
                        'audit_notes' => ! empty($pData['audit_notes']) ? implode("\n", $pData['audit_notes']) : null,
                        'is_active' => true,
                    ]
                );

                foreach ($pData['scores'] as $cCode => $score) {
                    $criterion = $criteriaByCode[$cCode];
                    $auditNote = null;
                    if ($cCode === 'C1' && ! empty($pData['excel_audit_columns']['c1_audit_note'])) {
                        $auditNote = 'Excel audit C1: ' . $pData['excel_audit_columns']['c1_audit_note'];
                    } elseif ($cCode === 'C3' && ! empty($pData['excel_audit_columns']['c3_audit_note'])) {
                        $auditNote = 'Excel audit C3: ' . $pData['excel_audit_columns']['c3_audit_note'];
                    }

                    ProductEvaluation::updateOrCreate(
                        [
                            'dataset_version_id' => $datasetVersion->id,
                            'product_id' => $product->id,
                            'criterion_id' => $criterion->id,
                        ],
                        [
                            'score' => (int) $score,
                            'verification_status' => $pData['verification_status'] ?? 'partial_needs_verification',
                            'audit_note' => $auditNote,
                            'updated_by' => $adminId,
                        ]
                    );
                }

                if (! empty($pData['source_reference'])) {
                    $ref = (string) $pData['source_reference'];
                    $isUrl = str_starts_with($ref, 'http://') || str_starts_with($ref, 'https://');

                    DataSource::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'source_type' => 'product_reference',
                            'title' => "Sumber data produk {$pData['code']} ({$pData['name']})",
                        ],
                        [
                            'url' => $isUrl ? $ref : null,
                            'verification_status' => 'partial_needs_verification',
                            'notes' => $isUrl
                                ? "Tipe data Excel: {$pData['data_type']}"
                                : "Referensi teks Excel: {$ref} (Tipe: {$pData['data_type']})",
                        ]
                    );
                }
            }

            // 5. Academic Journal References
            foreach ($payload['journal_references'] as $idx => $journalUrl) {
                DataSource::updateOrCreate(
                    [
                        'product_id' => null,
                        'source_type' => 'journal',
                        'title' => 'Referensi Jurnal Kriteria #' . ($idx + 1),
                    ],
                    [
                        'url' => $journalUrl,
                        'verification_status' => 'verified',
                        'notes' => 'Referensi jurnal penentuan kriteria dari sheet Data Informasi.',
                    ]
                );
            }

            // 6. Anonymized Respondents (N1 & N2 — zero PII)
            $respondentsByCode = [];
            foreach ($payload['respondents'] as $rData) {
                if ($rData['code'] === 'N2') {
                    // The baseline is an explicitly labelled academic simulation.
                    // Mark the dataset as academically confirmed without claiming a
                    // follow-up interview or WhatsApp evidence.
                    $rData['confirmation_status'] = 'confirmed';
                    $rData['notes'] = 'Dataset N2 dikonfirmasi untuk kebutuhan simulasi akademik SPK.';
                }
                $respondent = Respondent::updateOrCreate(
                    ['code' => $rData['code']],
                    [
                        'label' => $rData['label'],
                        'profile_summary' => $rData['profile_summary'] ?? null,
                        'confirmation_status' => $rData['confirmation_status'],
                        'confirmed_at' => $rData['confirmation_status'] === 'confirmed' ? now() : null,
                        'confirmation_evidence_note' => $rData['confirmation_status'] === 'confirmed'
                            ? 'Konfirmasi dataset akademik untuk kebutuhan simulasi SPK.'
                            : null,
                        'notes' => $rData['notes'] ?? null,
                        'is_active' => true,
                    ]
                );
                $respondentsByCode[$respondent->code] = $respondent;
            }

            // 7. Baseline AHP Input Sessions (pairwise matrices only; weights & CR computed dynamically by AhpService)
            $orderedCriteria = ['C1', 'C2', 'C3', 'C4', 'C5'];
            $ahpSeedConfigs = [
                'N1_original' => [
                    'name' => 'AHP Narasumber 1',
                    'approval_status' => 'approved',
                    'notes' => 'Matriks perbandingan berpasangan Narasumber 1.',
                ],
                'N2_original_raw' => [
                    'name' => 'Arsip Wawancara Awal Narasumber 2',
                    'approval_status' => 'rejected',
                    'notes' => 'Catatan jawaban awal Narasumber 2 sebelum penyesuaian konsistensi.',
                ],
                'N2_revised' => [
                    'name' => 'AHP Narasumber 2',
                    'approval_status' => 'draft',
                    'notes' => 'Matriks perbandingan berpasangan Narasumber 2 untuk simulasi sampai dikonfirmasi.',
                ],
            ];

            foreach ($ahpSeedConfigs as $key => $cfg) {
                $sData = $payload['ahp_sessions'][$key];
                if ($key === 'N2_revised') {
                    $sData['is_simulation'] = true;
                    $sData['confirmation_status'] = 'pending_reconfirmation';
                }
                $respondent = $respondentsByCode[$sData['respondent_code']] ?? null;

                $ahpSession = AhpSession::updateOrCreate(
                    ['session_code' => $sData['code']],
                    [
                        'name' => $cfg['name'],
                        'session_type' => $sData['session_type'],
                        'respondent_id' => $respondent?->id,
                        'created_by' => $adminId,
                        'criteria_count' => 5,
                        'is_simulation' => (bool) $sData['is_simulation'],
                        'confirmation_status' => $sData['confirmation_status'],
                        'approval_status' => $cfg['approval_status'],
                        'is_published' => false,
                        'needs_recalculation' => true,
                        'notes' => $cfg['notes'],
                    ]
                );

                // Build upper-pair lookup for selected_side & saaty_scale
                $upperLookup = [];
                foreach ($sData['upper_pairs'] as [$cLeft, $cRight, $val, $winner, $scale]) {
                    $selectedSide = $scale === 1 ? 'equal' : ($winner === $cLeft ? 'left' : 'right');
                    $upperLookup["{$cLeft}:{$cRight}"] = [
                        'selected_side' => $selectedSide,
                        'saaty_scale' => (int) $scale,
                    ];
                }

                $matrix = $sData['matrix'];
                for ($i = 0; $i < 5; $i++) {
                    for ($j = 0; $j < 5; $j++) {
                        $rowCode = $orderedCriteria[$i];
                        $colCode = $orderedCriteria[$j];
                        $isInput = $i < $j;
                        $pairMeta = $upperLookup["{$rowCode}:{$colCode}"] ?? null;

                        PairwiseComparison::updateOrCreate(
                            [
                                'ahp_session_id' => $ahpSession->id,
                                'criterion_row_id' => $criteriaByCode[$rowCode]->id,
                                'criterion_col_id' => $criteriaByCode[$colCode]->id,
                            ],
                            [
                                'value' => (float) $matrix[$i][$j],
                                'selected_side' => $isInput ? ($pairMeta['selected_side'] ?? null) : null,
                                'saaty_scale' => $isInput ? ($pairMeta['saaty_scale'] ?? null) : null,
                                'is_input_pair' => $isInput,
                            ]
                        );
                    }
                }
            }

            // 8. Governance & Publication Default Settings
            AppSetting::setValue(
                'general_recommendation_published',
                false,
                'boolean',
                'Status publikasi rekomendasi umum gabungan AIJ (false sampai N2 dikonfirmasi ulang dan disetujui admin).',
                $adminId
            );
            AppSetting::setValue(
                'active_dataset_version_code',
                $datasetVersion->version_code,
                'string',
                'Versi dataset aktif yang digunakan oleh mesin rekomendasi.',
                $adminId
            );
            AppSetting::setValue(
                'n2_reconfirmation_required',
                true,
                'boolean',
                'Menandakan apakah publikasi AIJ mewajibkan bukti konfirmasi ulang narasumber N2.',
                $adminId
            );
            AppSetting::setValue(
                'published_general_saw_session_id',
                null,
                'string',
                'ID sesi SAW rekomendasi umum yang telah disetujui dan dipublikasikan admin.',
                $adminId
            );
        });
    }
}
