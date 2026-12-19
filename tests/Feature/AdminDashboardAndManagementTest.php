<?php

namespace Tests\Feature;

use App\Models\AhpSession;
use App\Models\AppSetting;
use App\Models\Brand;
use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\DataSource;
use App\Models\Product;
use App\Models\ProductEvaluation;
use App\Models\Respondent;
use App\Models\SawSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminDashboardAndManagementTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }

    public function test_guests_and_non_admin_users_cannot_access_admin_routes(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Guest redirected to admin login
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/products')->assertRedirect('/admin/login');
        $this->post('/admin/publication/publish')->assertRedirect('/admin/login');

        // Non-admin user receives 403 Forbidden
        $consumerUser = User::create([
            'name' => 'Non Admin User',
            'email' => 'consumer@example.com',
            'role' => 'consumer',
            'is_active' => true,
            'password' => 'password123',
        ]);

        $this->actingAs($consumerUser)->get('/admin/dashboard')->assertStatus(403);

        // Valid admin login & logout flow
        $loginResp = $this->post('/admin/login', [
            'email' => 'admin@cloudieglow.local',
            'password' => 'CloudieAdmin2026!',
        ]);
        $loginResp->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_all_admin_menu_pages_render_with_real_database_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->adminUser();
        $sawAij = SawSession::where('session_code', 'SAW-AIJ-COMBINED-SIM')->firstOrFail();

        $routes = [
            '/admin/dashboard',
            '/admin/products',
            '/admin/products?q=NonExistentXYZ',
            '/admin/brands',
            '/admin/criteria',
            '/admin/respondents',
            '/admin/data-sources',
            '/admin/decision-matrix',
            '/admin/ahp/AHP-N1-ORIGINAL',
            '/admin/ahp/AHP-N2-REVISED',
            '/admin/ahp/AHP-AIJ-COMBINED-SIM',
            '/admin/saw',
            '/admin/rankings/SAW-N1-BASELINE',
            '/admin/rankings/SAW-N2-BASELINE',
            '/admin/rankings/SAW-AIJ-COMBINED-SIM',
            '/admin/rankings-comparison',
            '/admin/analysis',
            '/admin/analysis?target_criterion=C2&new_weight=0.45',
            '/admin/history',
            "/admin/history/saw/{$sawAij->id}",
            '/admin/import-export',
            '/admin/publication',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($admin)->get($uri)->assertStatus(200);
        }

        // Verify sensitivity analysis did NOT overwrite official AHP weights
        $officialC2Weight = AhpSession::where('session_code', 'AHP-AIJ-COMBINED-SIM')
            ->firstOrFail()
            ->criterionWeights()
            ->whereHas('criterion', fn ($q) => $q->where('code', 'C2'))
            ->value('weight');

        $this->assertEqualsWithDelta(0.25414199, (float) $officialC2Weight, 1e-6);
    }

    public function test_uploaded_product_uses_image_content_instead_of_client_extension(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->adminUser();
        $image = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'photo.jpg', file_get_contents(public_path('images/products/A2.png'))
        );
        $original = public_path();
        $temp = storage_path('framework/testing/images-'.bin2hex(random_bytes(8)));
        $this->app->usePublicPath($temp);
        try {
            $this->actingAs($admin)->post('/admin/products', [
                'code' => 'A31',
                'brand_id' => Brand::firstOrFail()->id,
                'name' => 'Test upload',
                'verification_status' => 'verified',
                'image_file' => $image,
                'scores' => ['C1' => 4, 'C2' => 2, 'C3' => 4, 'C4' => 3, 'C5' => 4],
            ])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('products', ['code' => 'A31', 'image_url' => 'images/products/A31.png']);
            $this->assertFileExists(public_path('images/products/A31.png'));
        } finally {
            $this->app->usePublicPath($original);
            \Illuminate\Support\Facades\File::deleteDirectory($temp);
        }
    }

    public function test_admin_crud_for_brands_products_criteria_sources_and_matrix_versioning_persists_to_mysql(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->adminUser();

        // 1. Brand CRUD & delete protection when brand has products
        $this->actingAs($admin)->post('/admin/brands', [
            'name' => 'Somethinc Test Brand',
            'country' => 'Indonesia',
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        $newBrand = Brand::where('name', 'Somethinc Test Brand')->firstOrFail();

        $existingBrandWithProducts = Brand::has('products')->firstOrFail();
        $this->actingAs($admin)
            ->delete("/admin/brands/{$existingBrandWithProducts->id}")
            ->assertSessionHasErrors('brand');

        // 2. Product CRUD + automatic price_per_100ml_idr for 'ml' vs null for 'gr'
        $this->actingAs($admin)->post('/admin/products', [
            'code' => 'A31',
            'brand_id' => $newBrand->id,
            'name' => 'Somethinc Low pH Gentle Jelly Cleanser Test',
            'actual_price_idr' => 36000,
            'package_volume_value' => 120,
            'package_volume_unit' => 'ml',
            'skin_type_claim' => 'Khusus kulit berminyak',
            'verification_status' => 'verified',
            'is_active' => 1,
            'scores' => ['C1' => 4, 'C2' => 2, 'C3' => 4, 'C4' => 3, 'C5' => 4],
        ])->assertSessionHasNoErrors();

        $a31 = Product::where('code', 'A31')->firstOrFail();
        $this->assertEqualsWithDelta(30000.00, (float) $a31->price_per_100ml_idr, 0.01);

        // Update unit to 'gr' -> price_per_100ml_idr must become null (grams != ml)
        $this->actingAs($admin)->put("/admin/products/{$a31->id}", [
            'code' => 'A31',
            'brand_id' => $newBrand->id,
            'name' => 'Somethinc Low pH Gentle Jelly Cleanser Test',
            'actual_price_idr' => 36000,
            'package_volume_value' => 100,
            'package_volume_unit' => 'gr',
            'verification_status' => 'verified',
            'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertNull($a31->fresh()->price_per_100ml_idr);

        // Delete A31 & then delete empty test brand
        $this->actingAs($admin)->delete("/admin/products/{$a31->id}")->assertSessionHasNoErrors();
        $this->assertNull(Product::where('code', 'A31')->first());
        $this->actingAs($admin)->delete("/admin/brands/{$newBrand->id}")->assertSessionHasNoErrors();

        // 3. Approve all rubrics
        $this->actingAs($admin)->post('/admin/criteria/approve-all-rubrics')->assertSessionHasNoErrors();
        $this->assertSame(5, Criterion::where('rubric_status', 'approved')->count());

        // 4. Data Source CRUD
        $this->actingAs($admin)->post('/admin/data-sources', [
            'source_type' => 'official_brand',
            'title' => 'Official Brand Spec Sheet',
            'url' => 'https://example.com/spec',
            'verification_status' => 'verified',
        ])->assertSessionHasNoErrors();
        $src = DataSource::where('title', 'Official Brand Spec Sheet')->firstOrFail();
        $this->actingAs($admin)->delete("/admin/data-sources/{$src->id}")->assertSessionHasNoErrors();

        // 5. Decision Matrix validation & new DatasetVersion snapshot
        $v1 = DatasetVersion::current();
        $a1 = Product::where('code', 'A1')->firstOrFail();
        $c1 = Criterion::where('code', 'C1')->firstOrFail();

        // Out-of-scale score (9 on 1..4) must fail validation
        $this->actingAs($admin)->put('/admin/decision-matrix', [
            'dataset_version_id' => $v1->id,
            'matrix' => [$a1->id => [$c1->id => 9]],
        ])->assertSessionHasErrors('matrix');

        // Create new dataset version cloning 150 evaluations
        $this->actingAs($admin)->post('/admin/decision-matrix/versions', [
            'version_code' => 'DS-2026-V2-ADMIN',
            'name' => 'Dataset Versi 2 Admin',
        ])->assertSessionHasNoErrors();

        $v2 = DatasetVersion::where('version_code', 'DS-2026-V2-ADMIN')->firstOrFail();
        $this->assertTrue($v2->is_current);
        $this->assertSame(150, ProductEvaluation::where('dataset_version_id', $v2->id)->count());
    }

    public function test_simulation_cannot_be_published_until_validated_recalculated_and_reviewed(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->adminUser();
        $n2 = Respondent::where('code', 'N2')->firstOrFail();

        // Put N2 into pending_reconfirmation & recalculate so session enters simulation mode
        $this->actingAs($admin)->put("/admin/respondents/{$n2->id}", [
            'label' => $n2->label,
            'profile_summary' => $n2->profile_summary,
            'confirmation_status' => 'pending_reconfirmation',
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/recalculate-all')->assertSessionHasNoErrors();

        // 1. Attempting to approve or publish while N2 is unconfirmed (simulation) MUST fail!
        $this->actingAs($admin)
            ->post('/admin/publication/approve')
            ->assertSessionHasErrors('publication');

        $this->actingAs($admin)
            ->post('/admin/publication/publish')
            ->assertSessionHasErrors('publication');

        $this->assertFalse(AppSetting::getValue('general_recommendation_published', false));

        // 2. Confirming N2 academically works even when optional evidence note is blank
        $this->actingAs($admin)->put("/admin/respondents/{$n2->id}", [
            'label' => $n2->label,
            'profile_summary' => $n2->profile_summary,
            'confirmation_status' => 'confirmed',
            'confirmation_evidence_note' => '',
        ])->assertSessionHasNoErrors();

        // 3. Updating N2 with an explicit academic confirmation note also succeeds
        $this->actingAs($admin)->put("/admin/respondents/{$n2->id}", [
            'label' => $n2->label,
            'profile_summary' => $n2->profile_summary,
            'confirmation_status' => 'confirmed',
            'confirmation_evidence_note' => 'Konfirmasi dataset akademik untuk kebutuhan simulasi SPK.',
        ])->assertSessionHasNoErrors();

        // 4. Recalculate all pipelines (promotes AIJ from simulation -> non-simulation)
        $this->actingAs($admin)->post('/admin/recalculate-all')->assertSessionHasNoErrors();

        $sawAij = SawSession::where('session_code', 'SAW-AIJ-COMBINED-SIM')->firstOrFail();
        $this->assertFalse($sawAij->is_simulation);

        // 5. Publishing BEFORE Review/Approve is still blocked!
        $this->actingAs($admin)
            ->post('/admin/publication/publish')
            ->assertSessionHasErrors('publication');

        // 6. Review & Approve -> then Publish succeeds!
        $this->actingAs($admin)->post('/admin/publication/approve')->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/publication/publish')->assertSessionHasNoErrors();

        $this->assertTrue(AppSetting::getValue('general_recommendation_published', false));
        $this->assertTrue($sawAij->fresh()->is_published);

        // Public homepage now shows official published recommendation & #1 ranking!
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Rekomendasi Umum Tersedia')
            ->assertSee('Garnier Pure Active Anti-Acne White Foam');

        // 7. Unpublish withdraws official publication cleanly
        $this->actingAs($admin)->post('/admin/publication/unpublish')->assertSessionHasNoErrors();
        $this->assertFalse(AppSetting::getValue('general_recommendation_published', true));
    }

    public function test_export_and_import_xlsx_and_csv_work_accurately(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->adminUser();
        $sawN1 = SawSession::where('session_code', 'SAW-N1-BASELINE')->firstOrFail();
        $version = DatasetVersion::current();

        // Export SAW session as XLSX and CSV
        $xlsxResp = $this->actingAs($admin)->get("/admin/export/saw/{$sawN1->id}?format=xlsx");
        $xlsxResp->assertStatus(200);
        // Clean up temp file in test response
        @unlink($xlsxResp->getFile()->getPathname());

        $csvResp = $this->actingAs($admin)->get("/admin/export/saw/{$sawN1->id}?format=csv");
        $csvResp->assertStatus(200);
        $csvContent = (string) file_get_contents($csvResp->getFile()->getPathname());
        $this->assertStringContainsString('SAW-N1-BASELINE', $csvContent);
        $this->assertStringContainsString('Garnier Pure Active Anti-Acne White Foam', $csvContent);
        @unlink($csvResp->getFile()->getPathname());

        // Valid CSV import updates ProductEvaluation and flags SAW stale
        $validCsv = "code,name,brand,C1,C2,C3,C4,C5\nA1,Facerinna Low pH B5 Gel Cleanser,Facerinna,3,2,1,2,4\n";
        $upload = UploadedFile::fake()->createWithContent('matrix_update.csv', $validCsv);

        $this->actingAs($admin)->post('/admin/import/decision-matrix', [
            'dataset_version_id' => $version->id,
            'import_file' => $upload,
        ])->assertSessionHasNoErrors();

        $a1 = Product::where('code', 'A1')->firstOrFail();
        $c1 = Criterion::where('code', 'C1')->firstOrFail();
        $newScore = ProductEvaluation::where('dataset_version_id', $version->id)
            ->where('product_id', $a1->id)
            ->where('criterion_id', $c1->id)
            ->value('score');
        $this->assertSame(3, (int) $newScore);
        $this->assertTrue($sawN1->fresh()->needs_recalculation);

        // Invalid CSV import (out-of-scale C1 = 99) is rejected cleanly
        $invalidCsv = "code,name,brand,C1,C2,C3,C4,C5\nA1,Facerinna Low pH B5 Gel Cleanser,Facerinna,99,2,1,2,4\n";
        $badUpload = UploadedFile::fake()->createWithContent('bad_matrix.csv', $invalidCsv);

        $this->actingAs($admin)->post('/admin/import/decision-matrix', [
            'dataset_version_id' => $version->id,
            'import_file' => $badUpload,
        ])->assertSessionHasErrors('import');
    }
}
