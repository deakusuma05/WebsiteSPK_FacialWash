<?php

namespace Tests\Feature;

use App\Models\AhpSession;
use App\Models\AppSetting;
use App\Models\Brand;
use App\Models\ConsumerPreference;
use App\Models\ConsumerSession;
use App\Models\Criterion;
use App\Models\CriterionScale;
use App\Models\DatasetVersion;
use App\Models\DataSource;
use App\Models\PairwiseComparison;
use App\Models\Product;
use App\Models\ProductEvaluation;
use App\Models\Respondent;
use App\Models\User;
use Tests\PublishedScenarioSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseAndMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_baseline_seeder_imports_exact_30_products_29_brands_5_criteria_and_150_evaluations(): void
    {
        $this->seed(PublishedScenarioSeeder::class);

        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame(1, DatasetVersion::count());
        $this->assertSame(5, Criterion::count());
        $this->assertSame(21, CriterionScale::count());
        $this->assertSame(29, Brand::count());
        $this->assertSame(30, Product::count());
        $this->assertSame(150, ProductEvaluation::count());
        $this->assertSame(33, DataSource::count());
        $this->assertSame(2, Respondent::count());
        $this->assertSame(4, AhpSession::count());
        $this->assertSame(100, PairwiseComparison::count());
        $this->assertSame(20, \App\Models\CriterionWeight::count());
        $this->assertSame(2, \App\Models\AhpSessionMember::count());
        $this->assertSame(3, \App\Models\SawSession::count());
        $this->assertSame(450, \App\Models\SawDetail::count());
        $this->assertSame(90, \App\Models\RankingResult::count());
        $this->assertTrue(AppSetting::getValue('general_recommendation_published', false));
    }

    public function test_product_codes_and_names_match_excel_baseline_exactly_without_fabricated_prices(): void
    {
        $this->seed(DatabaseSeeder::class);

        $json = json_decode((string) file_get_contents(base_path('data/verified_baseline_dataset.json')), true);
        $products = Product::with('brand')->orderBy('numeric_order')->get();

        $this->assertCount(30, $products);

        foreach ($json['products'] as $idx => $expected) {
            $actual = $products[$idx];
            $this->assertSame($expected['code'], $actual->code);
            $this->assertSame($expected['name'], $actual->name);
            $this->assertSame($expected['brand'], $actual->brand->name);
            $this->assertNull($actual->actual_price_idr);
            $this->assertNull($actual->price_per_100ml_idr);
            $this->assertNull($actual->active_ingredients_verified);
            $this->assertSame('partial_needs_verification', $actual->verification_status);
        }

        // All rubric scales must remain draft until approved
        $this->assertSame(5, Criterion::where('rubric_status', 'draft')->count());
        $this->assertSame(21, CriterionScale::where('status', 'draft')->count());
    }

    public function test_respondents_are_anonymized_and_n2_raw_vs_revised_sessions_are_separated(): void
    {
        $this->seed(PublishedScenarioSeeder::class);

        $n1 = Respondent::where('code', 'N1')->firstOrFail();
        $n2 = Respondent::where('code', 'N2')->firstOrFail();

        $this->assertSame('confirmed', $n1->confirmation_status);
        $this->assertSame('confirmed', $n2->confirmation_status);

        // Ensure respondent records strictly follow anonymized label convention (no personal names)
        foreach (Respondent::all() as $respondent) {
            $this->assertMatchesRegularExpression('/^N\d+$/', $respondent->code);
            $this->assertMatchesRegularExpression('/^Narasumber \d+ \(/', $respondent->label);
            $this->assertStringContainsString('dianonimisasi', (string) $respondent->profile_summary);
        }

        $n2Raw = AhpSession::where('session_code', 'AHP-N2-RAW-ORIGINAL')->firstOrFail();
        $n2Rev = AhpSession::where('session_code', 'AHP-N2-REVISED')->firstOrFail();

        $this->assertNotSame($n2Raw->id, $n2Rev->id);
        $this->assertSame('respondent_original_inconsistent', $n2Raw->session_type);
        $this->assertSame('respondent_revised', $n2Rev->session_type);
        $this->assertFalse($n2Rev->is_simulation);
    }

    public function test_baseline_seeder_is_idempotent_when_run_multiple_times(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(30, Product::count());
        $this->assertSame(29, Brand::count());
        $this->assertSame(5, Criterion::count());
        $this->assertSame(150, ProductEvaluation::count());
        $this->assertSame(100, PairwiseComparison::count());
        $this->assertSame(33, DataSource::count());
    }

    public function test_unique_constraints_prevent_duplicate_product_codes_and_evaluations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $brand = Brand::firstOrFail();
        $version = DatasetVersion::current();
        $product = Product::firstOrFail();
        $criterion = Criterion::firstOrFail();

        $duplicateProductRejected = false;
        try {
            Product::create([
                'code' => 'A1',
                'numeric_order' => 99,
                'brand_id' => $brand->id,
                'name' => 'Duplicate Code Product',
                'slug' => 'duplicate-code-product',
            ]);
        } catch (QueryException) {
            $duplicateProductRejected = true;
        }
        $this->assertTrue($duplicateProductRejected, 'Duplicate product code A1 should be rejected by unique constraint.');

        $duplicateEvaluationRejected = false;
        try {
            ProductEvaluation::create([
                'dataset_version_id' => $version->id,
                'product_id' => $product->id,
                'criterion_id' => $criterion->id,
                'score' => 3,
            ]);
        } catch (QueryException) {
            $duplicateEvaluationRejected = true;
        }
        $this->assertTrue($duplicateEvaluationRejected, 'Duplicate product-criterion evaluation should be rejected by unique constraint.');
    }

    public function test_consumer_sessions_are_isolated_and_share_the_same_30_products(): void
    {
        $this->seed(DatabaseSeeder::class);

        $version = DatasetVersion::current();

        $sessionA = ConsumerSession::create([
            'session_token' => ConsumerSession::generateToken(),
            'dataset_version_id' => $version->id,
            'status' => 'in_progress',
        ]);
        ConsumerPreference::create([
            'consumer_session_id' => $sessionA->id,
            'skin_type' => 'oily',
            'budget_max_per_100ml' => 50000,
            'no_brand_preference' => true,
            'ranking_mode' => 'all_products',
        ]);

        $sessionB = ConsumerSession::create([
            'session_token' => ConsumerSession::generateToken(),
            'dataset_version_id' => $version->id,
            'status' => 'in_progress',
        ]);
        ConsumerPreference::create([
            'consumer_session_id' => $sessionB->id,
            'skin_type' => 'combination_oily',
            'budget_max_per_100ml' => null,
            'preferred_brand_ids' => [Brand::firstOrFail()->id],
            'no_brand_preference' => false,
            'ranking_mode' => 'filtered_only',
        ]);

        $this->assertSame(64, strlen($sessionA->session_token));
        $this->assertSame(64, strlen($sessionB->session_token));
        $this->assertNotSame($sessionA->session_token, $sessionB->session_token);
        $this->assertSame(30, Product::count(), 'Consumer sessions must never duplicate the 30 master products.');
        $this->assertSame('all_products', $sessionA->preference->ranking_mode);
        $this->assertSame('filtered_only', $sessionB->preference->ranking_mode);
    }

    public function test_dataset_versioning_preserves_previous_evaluations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $v1 = DatasetVersion::current();
        $product = Product::where('code', 'A1')->firstOrFail();
        $c1 = Criterion::where('code', 'C1')->firstOrFail();

        $v2 = DatasetVersion::create([
            'version_code' => 'DS-2026-V2-TEST',
            'name' => 'Simulated Dataset Revision v2',
            'status' => 'draft',
            'is_current' => false,
            'parent_version_id' => $v1->id,
        ]);

        ProductEvaluation::create([
            'dataset_version_id' => $v2->id,
            'product_id' => $product->id,
            'criterion_id' => $c1->id,
            'score' => 4,
        ]);

        $v1Score = ProductEvaluation::where('dataset_version_id', $v1->id)
            ->where('product_id', $product->id)
            ->where('criterion_id', $c1->id)
            ->value('score');

        $v2Score = ProductEvaluation::where('dataset_version_id', $v2->id)
            ->where('product_id', $product->id)
            ->where('criterion_id', $c1->id)
            ->value('score');

        $this->assertSame(1, (int) $v1Score);
        $this->assertSame(4, (int) $v2Score);
    }
}
