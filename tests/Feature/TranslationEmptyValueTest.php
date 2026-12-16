<?php

namespace Tests\Feature;

use App\Models\Localization\Language;
use App\Models\Localization\Translation;
use App\Models\Localization\TranslationGroup;
use App\Services\Admin\TranslationAdminService;
use App\Services\TranslationService;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\Support\AuroraModuleTestCase;

class TranslationEmptyValueTest extends AuroraModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Language::updateOrCreate(['code' => 'lt'], ['name' => 'Lithuanian', 'is_default' => true, 'is_active' => true]);
        Language::updateOrCreate(['code' => 'en'], ['name' => 'English', 'is_default' => false, 'is_active' => true]);
        Language::updateOrCreate(['code' => 'fr'], ['name' => 'French', 'is_default' => false, 'is_active' => false]);
        TranslationGroup::firstOrCreate(['key' => 'empty_value_test'], ['name' => 'Empty value test']);
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    }

    private function add(string $code, string $value): Translation
    {
        return Translation::create(['group' => 'empty_value_test', 'key' => 'hello', 'language_code' => $code, 'value' => $value]);
    }

    public function test_edit_clears_one_language_without_creating_empty_rows(): void
    {
        $lt = $this->add('lt', 'Labas');
        $this->add('en', 'Hello');
        app(TranslationService::class)->flushCache();
        app()->setLocale('lt');
        $this->assertSame('Labas', t('empty_value_test.hello'));
        $this->put('/lt/admin/translations/empty_value_test/hello', [
            'group' => 'empty_value_test',
            'key' => 'hello',
            'value' => ['lt' => 'Sveiki', 'en' => '', 'fr' => ''],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('translations', ['id' => $lt->id, 'value' => 'Sveiki']);
        $this->assertDatabaseMissing('translations', ['group' => 'empty_value_test', 'key' => 'hello', 'language_code' => 'en']);
        $this->assertDatabaseMissing('translations', ['group' => 'empty_value_test', 'key' => 'hello', 'language_code' => 'fr']);
        app()->setLocale('lt');
        $this->assertSame('Sveiki', t('empty_value_test.hello'));
    }

    public function test_clearing_last_non_empty_value_rolls_back_rename_and_deletion(): void
    {
        $row = $this->add('lt', 'Labas');
        $this->add('fr', '');
        try {
            app(TranslationAdminService::class)->update([
                'group' => 'empty_value_test',
                'key' => 'renamed',
                'value' => ['lt' => '   ', 'en' => null],
            ], 'empty_value_test', 'hello');
            $this->fail('The last non-empty value was removed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('value', $exception->errors());
        }
        $this->assertDatabaseHas('translations', ['id' => $row->id, 'key' => 'hello', 'value' => 'Labas']);
        $this->assertDatabaseMissing('translations', ['group' => 'empty_value_test', 'key' => 'renamed']);
    }

    public function test_zero_is_valid_and_unsupplied_languages_are_preserved(): void
    {
        $this->add('lt', 'Labas');
        $en = $this->add('en', 'Hello');
        app(TranslationAdminService::class)->update([
            'group' => 'empty_value_test',
            'key' => 'hello',
            'value' => ['lt' => '0', 'fr' => null],
        ], 'empty_value_test', 'hello');
        $this->assertDatabaseHas('translations', ['group' => 'empty_value_test', 'key' => 'hello', 'language_code' => 'lt', 'value' => '0']);
        $this->assertDatabaseHas('translations', ['id' => $en->id, 'value' => 'Hello']);
    }

    public function test_creating_all_blank_translations_is_rejected(): void
    {
        try {
            app(TranslationAdminService::class)->create([
                'group' => 'empty_value_test',
                'key' => 'new',
                'value' => ['lt' => null, 'en' => ' ', 'fr' => ''],
            ]);
            $this->fail('An empty translation key was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('value', $exception->errors());
        }
        $this->assertDatabaseMissing('translations', ['group' => 'empty_value_test', 'key' => 'new']);
    }

    public function test_create_skips_whitespace_and_accepts_zero(): void
    {
        $this->assertTrue(app(TranslationAdminService::class)->create([
            'group' => 'empty_value_test',
            'key' => 'new',
            'value' => ['lt' => '0', 'en' => ' ', 'fr' => null],
        ]));
        $this->assertDatabaseHas('translations', ['group' => 'empty_value_test', 'key' => 'new', 'language_code' => 'lt', 'value' => '0']);
        $this->assertSame(1, Translation::where('group', 'empty_value_test')->where('key', 'new')->count());
    }
}
