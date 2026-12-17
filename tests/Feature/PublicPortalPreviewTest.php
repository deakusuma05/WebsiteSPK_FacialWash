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
            ->assertSee('Bobot Prioritas');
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
