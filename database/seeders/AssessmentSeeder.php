<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class AssessmentSeeder extends Seeder
{
    public function run(): void
    {
        CoreSeedData::install(['assessment_questions']);
    }
}
