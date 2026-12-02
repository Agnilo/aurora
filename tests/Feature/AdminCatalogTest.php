<?php

namespace Tests\Feature;

use App\Models\{Badge, BadgeCategory, Level};
use App\Models\Localization\{Language, Translation, TranslationGroup};
use App\Services\Admin\{BadgeAdminService, LanguageAdminService, LevelAdminService, LookupAdminService, TranslationAdminService, TranslationGroupService};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\Support\AuroraModuleTestCase;

class AdminCatalogTest extends AuroraModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Language::updateOrCreate(['code' => 'lt'], ['name' => 'Lithuanian', 'is_default' => true, 'is_active' => true]);
        Language::updateOrCreate(['code' => 'en'], ['name' => 'English', 'is_default' => false, 'is_active' => true]);
        TranslationGroup::firstOrCreate(['key' => 'test_catalog'], ['name' => 'Test catalog']);
    }

    private function translation(string $key, string $lt = 'Lietuviškai', string $en = 'English'): void
    {
        $this->assertTrue(app(TranslationAdminService::class)->create(['group' => 'test_catalog', 'key' => $key, 'value' => ['lt' => $lt, 'en' => $en]]));
    }

    private function csv(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'aurora-csv-');
        $handle = fopen($path, 'wb');
        try {
            foreach ($rows as $row)
                fputcsv($handle, $row, ',', '"', '');
        } finally {
            fclose($handle);
        }
        return $path;
    }

    public function test_translation_edit_invalidates_cache_in_both_languages(): void
    {
        $this->translation('greeting', 'Labas :name', 'Hello :name');
        app()->setLocale('lt');
        $this->assertSame('Labas Ada', t('test_catalog.greeting', ['name' => 'Ada']));
        app()->setLocale('en');
        $this->assertSame('Hello Ada', t('test_catalog.greeting', ['name' => 'Ada']));
        app(TranslationAdminService::class)->update(['group' => 'test_catalog', 'key' => 'greeting', 'value' => ['lt' => 'Sveiki :name', 'en' => 'Welcome :name']], 'test_catalog', 'greeting');
        $this->assertSame('Welcome Ada', t('test_catalog.greeting', ['name' => 'Ada']));
        app()->setLocale('lt');
        $this->assertSame('Sveiki Ada', t('test_catalog.greeting', ['name' => 'Ada']));
    }

    public function test_translation_rename_conflict_preserves_both_records(): void
    {
        $this->translation('first');
        $this->translation('second', 'Antras', 'Second');
        try {
            app(TranslationAdminService::class)->update(['group' => 'test_catalog', 'key' => 'second', 'value' => ['lt' => 'Changed']], 'test_catalog', 'first');
            $this->fail('Conflicting rename accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('key', $e->errors());
        }
        $this->assertDatabaseHas('translations', ['group' => 'test_catalog', 'key' => 'first', 'language_code' => 'lt', 'value' => 'Lietuviškai']);
        $this->assertDatabaseHas('translations', ['group' => 'test_catalog', 'key' => 'second', 'language_code' => 'lt', 'value' => 'Antras']);
    }

    public function test_bulk_translation_delete_removes_selected_keys_in_all_languages_only(): void
    {
        $this->translation('remove');
        $this->translation('keep');
        $ids = Translation::where('group', 'test_catalog')->where('key', 'remove')->pluck('id')->all();
        $this->assertSame(1, app(TranslationAdminService::class)->bulkDelete($ids));
        $this->assertSame(0, Translation::where('group', 'test_catalog')->where('key', 'remove')->count());
        $this->assertSame(2, Translation::where('group', 'test_catalog')->where('key', 'keep')->count());
    }

    public function test_import_preserves_existing_text_and_handles_quotes_commas_and_unicode(): void
    {
        $this->translation('existing', 'Originalas', 'Original');
        $path = $this->csv([['group', 'key', 'language_code', 'value'], ['test_catalog', 'existing', 'lt', 'Do not overwrite'], ['test_catalog', 'new', 'lt', 'Tekstas, su "kabutėmis"'], ['test_catalog', 'new', 'en', "Line one\nLine two"], ['test_catalog', 'new', 'xx', 'Invalid language']]);
        try {
            $summary = app(TranslationAdminService::class)->import($path);
        } finally {
            unlink($path);
        }
        $this->assertSame(2, $summary['added']);
        $this->assertSame(1, $summary['skipped']);
        $this->assertSame(1, $summary['invalid']);
        $this->assertDatabaseHas('translations', ['group' => 'test_catalog', 'key' => 'existing', 'language_code' => 'lt', 'value' => 'Originalas']);
        $this->assertDatabaseHas('translations', ['group' => 'test_catalog', 'key' => 'new', 'language_code' => 'lt', 'value' => 'Tekstas, su "kabutėmis"']);
        $this->assertDatabaseHas('translations', ['group' => 'test_catalog', 'key' => 'new', 'language_code' => 'en', 'value' => "Line one\nLine two"]);
    }

    public function test_import_invalid_header_does_not_insert_translations(): void
    {
        $path = $this->csv([['wrong', 'key', 'language', 'value'], ['test_catalog', 'never', 'lt', 'Never']]);
        try {
            try {
                app(TranslationAdminService::class)->import($path);
                $this->fail('Invalid CSV accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('file', $e->errors());
            }
        } finally {
            unlink($path);
        }
        $this->assertDatabaseMissing('translations', ['group' => 'test_catalog', 'key' => 'never']);
    }

    public function test_export_is_round_trippable_csv(): void
    {
        $this->translation('quoted', 'A, "B"', "First\nSecond");
        $handle = fopen('php://temp', 'w+');
        $rows = [];
        try {
            app(TranslationAdminService::class)->export($handle);
            rewind($handle);
            $this->assertSame(['group', 'key', 'language_code', 'value'], fgetcsv($handle, 0, ',', '"', ''));
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false)
                if ($row[0] === 'test_catalog' && $row[1] === 'quoted')
                    $rows[$row[2]] = $row[3];
        } finally {
            fclose($handle);
        }
        $this->assertSame('A, "B"', $rows['lt']);
        $this->assertSame("First\nSecond", $rows['en']);
    }

    public function test_unknown_translation_language_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        app(TranslationAdminService::class)->create(['group' => 'test_catalog', 'key' => 'invalid', 'value' => ['unknown' => 'No']]);
    }

    public function test_group_creation_produces_labels_for_active_languages(): void
    {
        app(TranslationGroupService::class)->create('New group', 'test_new_group');
        foreach (['lt', 'en'] as $locale)
            $this->assertDatabaseHas('translations', ['group' => 'group', 'key' => 'test_new_group.group', 'language_code' => $locale, 'value' => 'New group']);
    }

    public function test_default_language_cannot_be_deleted_and_new_default_is_unique(): void
    {
        $service = app(LanguageAdminService::class);
        $lt = Language::where('code', 'lt')->firstOrFail();
        $en = Language::where('code', 'en')->firstOrFail();
        $this->assertFalse($service->delete($lt));
        $service->save($en, ['code' => 'en', 'name' => 'English', 'is_default' => true, 'is_active' => true]);
        $this->assertSame(1, Language::where('is_default', true)->count());
        $this->assertTrue($en->fresh()->is_default);
        $this->assertFalse($lt->fresh()->is_default);
        $this->assertFalse($service->delete($en->fresh()));
    }

    public function test_admin_level_ranges_cannot_overlap(): void
    {
        $errors = app(LevelAdminService::class)->save(new Level, ['level_from' => 2, 'level_to' => 4, 'xp_required' => 500, 'reward_coins' => 10, 'title' => 'Overlap'], 'lt');
        $this->assertArrayHasKey('level_from', $errors);
        $this->assertSame(3, Level::count());
    }

    public function test_admin_level_xp_must_increase(): void
    {
        $errors = app(LevelAdminService::class)->save(new Level, ['level_from' => 4, 'level_to' => 4, 'xp_required' => 100, 'reward_coins' => 10, 'title' => 'Low cost'], 'lt');
        $this->assertArrayHasKey('xp_required', $errors);
        $this->assertSame(3, Level::count());
    }

    public function test_level_in_use_cannot_be_deleted(): void
    {
        $level = Level::where('level_from', 1)->firstOrFail();
        $this->assertFalse(app(LevelAdminService::class)->delete($level));
        $this->assertNotNull($level->fresh());
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $this->goal();
        try {
            app(LookupAdminService::class)->delete('categories', 'category', $this->area->id);
            $this->fail('Used category deleted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('category_id', $e->errors());
        }
        $this->assertNotNull($this->area->fresh());
    }

    public function test_earned_badge_cannot_be_deleted(): void
    {
        $category = BadgeCategory::create(['key' => 'task', 'label' => 'Tasks', 'active' => true]);
        $badge = Badge::create(['badge_category_id' => $category->id, 'key' => 'test_owned', 'name' => 'Owned', 'description' => 'Owned', 'condition' => ['tasks_completed' => 1]]);
        $this->owner->badges()->attach($badge->id, ['awarded_at' => now()]);
        try {
            app(BadgeAdminService::class)->delete($badge);
            $this->fail('Earned badge deleted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ids', $e->errors());
        }
        $this->assertNotNull($badge->fresh());
        $this->assertTrue($this->owner->badges()->whereKey($badge->id)->exists());
    }

    public function test_regular_user_cannot_create_or_bulk_delete_translations(): void
    {
        $this->postJson('/lt/admin/translations', ['group' => 'test_catalog', 'key' => 'forbidden', 'value' => ['lt' => 'Forbidden']])->assertForbidden();
        $this->deleteJson('/lt/admin/translations/bulk', ['selected_json' => '[1]'])->assertForbidden();
        $this->assertDatabaseMissing('translations', ['group' => 'test_catalog', 'key' => 'forbidden']);
    }

    public function test_admin_can_create_update_and_delete_translation_through_routes(): void
    {
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        $this->post('/lt/admin/translations', ['group' => 'test_catalog', 'key' => 'route_key', 'value' => ['lt' => 'A', 'en' => 'B']])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('translations', ['group' => 'test_catalog', 'key' => 'route_key', 'language_code' => 'lt', 'value' => 'A']);
        $this->put('/lt/admin/translations/test_catalog/route_key', ['group' => 'test_catalog', 'key' => 'route_key', 'value' => ['lt' => 'C', 'en' => 'D']])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('translations', ['group' => 'test_catalog', 'key' => 'route_key', 'language_code' => 'lt', 'value' => 'C']);
        $this->delete('/lt/admin/translations/test_catalog/route_key')->assertRedirect();
        $this->assertSame(0, Translation::where('group', 'test_catalog')->where('key', 'route_key')->count());
    }
}
