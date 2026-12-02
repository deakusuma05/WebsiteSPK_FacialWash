<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\TestCase;

class FoundationEnvironmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_configuration_uses_cloudie_glow_and_mysql(): void
    {
        $this->assertSame('Cloudie Glow', config('app.name'));
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('cloudie_glow_spk_test', config('database.connections.mysql.database'));

        $result = DB::selectOne('SELECT 1 AS ok');
        $this->assertSame(1, (int) $result->ok);
    }

    public function test_openspout_excel_library_is_available(): void
    {
        $this->assertTrue(class_exists(XlsxReader::class));
        $this->assertTrue(class_exists(XlsxWriter::class));
    }

    public function test_verified_baseline_dataset_json_is_present_and_complete(): void
    {
        $path = base_path('data/verified_baseline_dataset.json');
        $this->assertFileExists($path);

        $data = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($data);
        $this->assertCount(5, $data['criteria']);
        $this->assertCount(29, $data['brands']);
        $this->assertCount(30, $data['products']);
        $this->assertSame(150, $data['meta']['evaluations_count']);
    }
}
