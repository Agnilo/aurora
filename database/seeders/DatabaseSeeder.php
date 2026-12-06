<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call([
                LanguageSeeder::class,
                LookupSeeder::class,
                RolePermissionSeeder::class,
                GamificationSeeder::class,
                AssessmentSeeder::class,
                BadgeSeeder::class,
                MascotCatalogSeeder::class,
                TranslationSeeder::class,
            ]);
        });
    }
}
