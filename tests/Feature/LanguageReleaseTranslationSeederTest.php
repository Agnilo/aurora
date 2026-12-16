<?php

namespace Tests\Feature;

use App\Services\TranslationService;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\LanguageReleaseTranslationSeeder;
use Database\Seeders\TranslationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LanguageReleaseTranslationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_release_upgrade_only_adds_missing_rows_and_is_repeatable(): void
    {
        $this->seed(LanguageSeeder::class);
        $this->seed(TranslationSeeder::class);
        $existing = ['group' => 'admin', 'key' => 'language_active_protected', 'language_code' => 'lt'];
        $missing = ['group' => 'admin', 'key' => 'translation_csv_help', 'language_code' => 'en'];
        DB::table('translations')->where($existing)->update(['value' => 'Custom text']);
        $id = DB::table('translations')->where($existing)->value('id');
        DB::table('translations')->where($missing)->delete();
        app()->setLocale('en');
        $service = app(TranslationService::class);
        $service->flushCache();
        $this->assertSame('Custom text', DB::table('translations')->where($existing)->value('value'));
        $this->assertDatabaseMissing('translations', $missing);
        $this->assertNotSame('CSV import updates existing translations. Empty values are skipped.', $service->get('admin.translation_csv_help'));
        $this->seed(LanguageReleaseTranslationSeeder::class);
        $this->assertSame('CSV import updates existing translations. Empty values are skipped.', $service->get('admin.translation_csv_help'));
        $this->assertDatabaseHas('translations', $existing + ['id' => $id, 'value' => 'Custom text']);
        $before = DB::table('translations')->orderBy('id')->get()->all();
        $this->seed(LanguageReleaseTranslationSeeder::class);
        $this->assertEquals($before, DB::table('translations')->orderBy('id')->get()->all());
    }
}
