<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class CapstoneHandoffDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $catalogAndBenchmarks = new EducationCatalogCmiDefaultsSeeder;
        $assessment = new SixAptitudeComputationDefaultsSeeder;

        $catalogAndBenchmarks->preflight();
        $assessment->preflight();

        $catalogAndBenchmarks->run();
        $assessment->run();
    }
}
