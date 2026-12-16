<?php

namespace Tests\Feature;

use App\Services\TranslationService;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\TranslationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

final class TranslationCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_baseline_installs_both_languages_and_refreshes_cache(): void
    {
        $this->assertDatabaseCount('translations', 534);
        $this->seed(LanguageSeeder::class);
        $service = app(TranslationService::class);
        app()->setLocale('lt');
        $this->assertSame('dashboard.you_can', $service->get('dashboard.you_can'));
        $this->seed(TranslationSeeder::class);
        $this->assertDatabaseCount('translation_groups', 44);
        $this->assertDatabaseCount('translations', 4582);
        $this->assertSame(2291, DB::table('translations')->where('language_code', 'lt')->count());
        $this->assertSame(2291, DB::table('translations')->where('language_code', 'en')->count());
        $this->assertSame('Tu gali.', $service->get('dashboard.you_can'));
        $this->assertSame('Norėdami ištrinti kalbą, pirmiausia ją deaktyvuokite.', $service->get('admin.language_active_protected'));
        app()->setLocale('en');
        $this->assertSame('You can.', $service->get('dashboard.you_can'));
        app()->setLocale('lt');
        $this->assertSame('Užpildyk lauką „el. paštas“.', $service->get('form_validation.rule.required', ['attribute' => 'el. paštas']));
        $this->assertSame(0, DB::table('translations')->where('value', 'like', '%;%')->count());
        $this->assertDatabaseCount('users', 0);
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
    }

    public function test_reseed_preserves_edits_and_deleted_translations(): void
    {
        $this->seed(LanguageSeeder::class);
        $this->seed(TranslationSeeder::class);
        DB::table('translations')->where('group', 'dashboard')->where('key', 'you_can')->where('language_code', 'lt')->update(['value' => 'Edited']);
        DB::table('translations')->where('group', 'dashboard')->where('key', 'you_can')->where('language_code', 'en')->delete();
        $before = $this->snapshot();
        $this->seed(TranslationSeeder::class);
        $this->assertEquals($before, $this->snapshot());
    }

    public function test_modified_legacy_catalog_is_rejected_without_writes(): void
    {
        $this->seed(LanguageSeeder::class);
        DB::table('translations')->where('id', 1)->update(['value' => 'Edited legacy']);
        $before = $this->snapshot();
        try {
            $this->seed(TranslationSeeder::class);
            $this->fail('Modified legacy data must not be overwritten.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('modified legacy translation catalog', $error->getMessage());
        }
        $this->assertEquals($before, $this->snapshot());
    }

    public function test_adopted_database_is_not_modified(): void
    {
        DB::table('migrations')->insert(['migration' => '2025_01_01_000000_legacy', 'batch' => 1]);
        DB::table('translations')->insert(['group' => 'group', 'key' => 'profile.group', 'language_code' => 'fr', 'value' => 'Profile']);
        $before = $this->snapshot();
        $this->seed(TranslationSeeder::class);
        $this->assertEquals($before, $this->snapshot());
    }

    private function snapshot(): array
    {
        return [DB::table('translation_groups')->orderBy('id')->get()->toArray(), DB::table('translations')->orderBy('id')->get()->toArray()];
    }
}
