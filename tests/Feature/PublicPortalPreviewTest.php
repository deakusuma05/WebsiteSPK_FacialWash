<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\PublishedScenarioSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPortalPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_saw_simulates_relative_changes_without_overwriting_saw(): void
    {
        $this->seed(PublishedScenarioSeeder::class);
        $session = \App\Models\SawSession::where('session_code', 'SAW-AIJ-COMBINED-SIM')->firstOrFail();
        $snapshot = $session->calculation_snapshot;
        $analysis = $this->get('/saw-calculations?criterion=C2&change=10')->assertOk()
            ->assertSee('Jalankan simulasi')->assertSee('Peringkat Simulasi')
            ->assertSeeInOrder(['Skor awal', 'Skor baru', 'Perubahan skor'])
            ->assertSee('&uarr; Naik', false)->assertSee('&darr; Turun', false)
            ->assertSee('Posisi awal')->assertDontSee('Pengujian otomatis semua kriteria')->viewData('analysis');
        $next = $analysis['result']['next'];
        $this->assertEqualsWithDelta(1, array_sum($next), 1e-10);
        $this->assertEqualsWithDelta($snapshot['weights']['C2'] * 1.1, $next['C2'], 1e-10);
        $this->assertEqualsWithDelta($next['C1'] / $next['C3'], $snapshot['weights']['C1'] / $snapshot['weights']['C3'], 1e-10);
        $n1 = $this->get('/saw-calculations?scenario=SAW-N1-BASELINE&criterion=C2&change=-10')
            ->assertOk()->viewData('analysis');
        $this->assertEqualsWithDelta($n1['weights']['C2'] * 0.9, $n1['result']['next']['C2'], 1e-10);
        $this->assertNotEquals($analysis['weights'], $n1['weights']);
        $reset = $this->get('/saw-calculations?change=0')->assertOk()->assertSee('Peringkat Awal')->assertDontSee('Perubahan skor')->viewData('analysis');
        $this->assertNull($reset['result']);
        $this->assertSame($snapshot, $session->fresh()->calculation_snapshot);
    }

    public function test_all_criteria_requires_exact_total_and_preserves_original_weights(): void
    {
        $this->seed(PublishedScenarioSeeder::class);
        $url = '/saw-calculations?mode=all';
        $initial = $this->get($url)->assertOk()->assertSee('Total bobot')->viewData('analysis');
        $this->assertEqualsWithDelta(100, array_sum($initial['percentages']), 1e-9);
        $this->assertNull($initial['result']);
        $weights = ['C1' => 0, 'C2' => 30.25, 'C3' => 25, 'C4' => 24.75, 'C5' => 20];
        $run = fn ($values) => $this->get($url.'&'.http_build_query(['weights' => $values]))->assertOk();
        $analysis = $run($weights)->assertSee('Peringkat Simulasi')->assertSee('Perubahan skor')->viewData('analysis');
        foreach ($weights as $code => $percent) {
            $this->assertEqualsWithDelta($percent / 100, $analysis['result']['next'][$code], 1e-10);
        }
        foreach ([19.99, 20.01, 20.001, -1, 101, null] as $invalid) {
            $weights['C5'] = $invalid;
            $bad = $run($weights)->assertSee('Simulasi belum dijalankan')->viewData('analysis');
            $this->assertNull($bad['result']);
        }
        $reset = $this->get($url)->assertOk()->assertSee('Peringkat Awal')->viewData('analysis');
        $this->assertSame($initial['weights'], $reset['weights']);
    }

    public function test_homepage_renders_cloudie_glow_theme_published_top_products_and_real_stats(): void
    {
        $this->seed(PublishedScenarioSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Cloudie');
        $response->assertSee('Find Your Perfect');
        $response->assertSee('Cleanser.');
        $response->assertSee('Find My Match');
        $response->assertSee('Explore Products');
        $response->assertSee('DS-2026-V1-BASELINE');
        $response->assertSee('Garnier Pure Active Anti-Acne White Foam');
        $response->assertSee('Rekomendasi Umum Tersedia');
    }

    public function test_all_consumer_pages_discover_brands_detail_general_recommendation_compare_and_faq_work(): void
    {
        $this->seed(PublishedScenarioSeeder::class);

        $this->get('/discover')
            ->assertStatus(200)
            ->assertSee('Katalog Facial Wash Kulit Berminyak')
            ->assertSee('Emina Bright Stuff for Acne Prone Skin Face Wash');

        $this->get('/discover?q=NonExistentProductXYZ')
            ->assertStatus(200)
            ->assertSee('Tidak Ada Produk yang Memenuhi Filter');

        // Public /brands page and navbar item have been removed per user request
        $this->get('/brands')->assertStatus(404);

        $a27 = Product::where('code', 'A27')->firstOrFail();
        $this->get('/products/' . $a27->slug)
            ->assertStatus(200)
            ->assertSee('Garnier Pure Active Anti-Acne White Foam')
            ->assertSee('Peringkat #1')
            ->assertSee('0,984376');

        // General Recommendation Page (AIJ + N1 & N2 Academic Tabs)
        $this->get('/recommendations/general')
            ->assertStatus(200)
            ->assertSee('Hasil Rekomendasi Umum Facial Wash')
            ->assertSee('Garnier Pure Active Anti-Acne White Foam')
            ->assertSee('Wardah Perfect Bright Creamy Foam Brightening Oil Control');

        $this->get('/recommendations/general?view=n1')
            ->assertStatus(200)
            ->assertSee('Perangkingan SAW Narasumber 1');

        $this->get('/recommendations/general?view=n2')
            ->assertStatus(200)
            ->assertSee('Perangkingan SAW Narasumber 2');

        // Product Comparison Page
        $this->get('/compare?codes[]=A27&codes[]=A6&codes[]=A20')
            ->assertStatus(200)
            ->assertSee('Bandingkan Karakteristik')
            ->assertSee('Garnier Pure Active Anti-Acne White Foam')
            ->assertSee('Kahf Triple Action Oil and Comedo Defense Face Wash');

        // FAQ, About, SAW Calculations, and Find My Match
        $this->get('/faq')->assertStatus(200)->assertSee('Tanya Jawab Seputar Cloudie Glow');
        $this->get('/find-my-match')->assertStatus(200);
        $this->get('/about')
            ->assertStatus(200)
            ->assertSee('0,03197915')
            ->assertSee('Bobot Prioritas')
            ->assertDontSee('Jalankan simulasi');
        $this->get('/about?session=AHP-N1-ORIGINAL')
            ->assertStatus(200)
            ->assertSee('0,01525072');
    }

    public function test_local_product_images_render_on_catalog_and_product_detail_pages(): void
    {
        $this->seed(DatabaseSeeder::class);

        $a1 = Product::where('code', 'A1')->firstOrFail();
        $this->assertSame('images/products/A1.jpeg', $a1->image_url);

        $this->get('/discover')
            ->assertStatus(200)
            ->assertSee('images/products/A1.jpeg');

        $this->get('/products/' . $a1->slug)
            ->assertStatus(200)
            ->assertSee('images/products/A1.jpeg');
    }
}
