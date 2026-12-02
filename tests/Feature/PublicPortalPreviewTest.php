<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPortalPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_cloudie_glow_theme_and_real_database_stats(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Cloudie');
        $response->assertSee('Find Your Perfect');
        $response->assertSee('Cleanser.');
        $response->assertSee('Find My Match');
        $response->assertSee('Explore Products');
        $response->assertSee('DS-2026-V1-BASELINE');
        $response->assertSee('Facerinna Low pH B5 Gel Cleanser');
        $response->assertSee('Belum Dipublikasikan');
    }

    public function test_discover_brands_product_detail_and_about_pages_render_without_broken_links(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/discover')
            ->assertStatus(200)
            ->assertSee('Katalog Alternatif Facial Wash')
            ->assertSee('Emina Bright Stuff for Acne Prone Skin Face Wash');

        $this->get('/discover?q=NonExistentProductXYZ')
            ->assertStatus(200)
            ->assertSee('Tidak Ada Produk yang Memenuhi Filter');

        $this->get('/brands')
            ->assertStatus(200)
            ->assertSee('29 Brand pada Database Cloudie Glow')
            ->assertSee('La Roche-Posay');

        $a27 = Product::where('code', 'A27')->firstOrFail();
        $this->get('/products/' . $a27->slug)
            ->assertStatus(200)
            ->assertSee('Garnier Pure Active Anti-Acne White Foam')
            ->assertSee('Belum tersedia di workbook sumber');

        $this->get('/find-my-match')->assertStatus(200);
        $this->get('/about')
            ->assertStatus(200)
            ->assertSee('0,03197915')
            ->assertSee('Bobot Prioritas');
        $this->get('/about?session=AHP-N1-ORIGINAL')
            ->assertStatus(200)
            ->assertSee('0,01525072');
    }
}
