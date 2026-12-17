<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Bootstrap only: never replay the baseline over existing research or published history.
        if (\App\Models\DatasetVersion::exists()) {
            return;
        }

        $this->call([
            AdminUserSeeder::class,
            BaselineDatasetSeeder::class,
            BaselineAhpCalculationSeeder::class,
            BaselineSawCalculationSeeder::class,
        ]);
    }
}
