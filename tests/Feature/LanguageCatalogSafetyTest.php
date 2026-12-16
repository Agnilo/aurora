<?php

namespace Tests\Feature;

use App\Models\Localization\Language;
use App\Models\Localization\Translation;
use App\Models\Localization\TranslationGroup;
use App\Services\Admin\LanguageAdminService;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\Support\AuroraModuleTestCase;

class LanguageCatalogSafetyTest extends AuroraModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Language::updateOrCreate(['code' => 'lt'], ['name' => 'Lithuanian', 'is_default' => true, 'is_active' => true]);
        Language::updateOrCreate(['code' => 'en'], ['name' => 'English', 'is_default' => false, 'is_active' => true]);
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    }

    public function test_inactive_language_is_available_for_translation_administration(): void
    {
        $service = app(LanguageAdminService::class);
        $service->save(new Language(), ['code' => 'fr', 'name' => 'French', 'is_active' => false]);
        TranslationGroup::firstOrCreate(['key' => 'language_test'], ['name' => 'Language test']);
        Translation::create(['group' => 'language_test', 'key' => 'hello', 'language_code' => 'lt', 'value' => 'Labas']);

        $this->get('/lt/admin/translations?group=language_test&sort=lang_fr')->assertOk()->assertViewHas('languages', fn($languages) => $languages->contains('fr'));
        $this->get('/lt/admin/translations/create')->assertOk()->assertViewHas('languages', fn($languages) => $languages->contains('code', 'fr'));
        $this->get('/lt/admin/translations/language_test/hello/edit')->assertOk()->assertViewHas('languages', fn($languages) => $languages->contains('code', 'fr'));
        $this->assertDatabaseHas('languages', ['code' => 'fr', 'is_active' => false]);
    }

    public function test_core_languages_cannot_be_deleted_or_disabled(): void
    {
        $service = app(LanguageAdminService::class);
        foreach (Language::CORE_CODES as $code) {
            $language = Language::where('code', $code)->firstOrFail();
            $service->save($language, ['code' => $code, 'name' => $language->name, 'is_active' => false]);
            $this->assertDatabaseHas('languages', ['code' => $code, 'is_active' => true]);
            $this->assertFalse($service->delete($language));
        }
    }

    public function test_default_language_is_always_active_and_unique(): void
    {
        app(LanguageAdminService::class)->save(new Language(), ['code' => 'fr', 'name' => 'French', 'is_default' => true, 'is_active' => false]);
        $this->assertSame(1, Language::where('is_default', true)->count());
        $this->assertDatabaseHas('languages', ['code' => 'fr', 'is_default' => true, 'is_active' => true]);
        $this->assertFalse(app(LanguageAdminService::class)->delete(Language::where('code', 'fr')->firstOrFail()));
    }

    public function test_existing_language_code_cannot_change_and_translations_are_preserved(): void
    {
        $service = app(LanguageAdminService::class);
        $language = new Language();
        $service->save($language, ['code' => 'fr', 'name' => 'French', 'is_active' => false]);
        TranslationGroup::firstOrCreate(['key' => 'language_test'], ['name' => 'Language test']);
        Translation::create(['group' => 'language_test', 'key' => 'hello', 'language_code' => 'fr', 'value' => 'Bonjour']);
        try {
            $service->save($language, ['code' => 'de', 'name' => 'German', 'is_active' => false]);
            $this->fail('Existing language code was changed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('code', $exception->errors());
        }
        $this->assertDatabaseHas('translations', ['group' => 'language_test', 'key' => 'hello', 'language_code' => 'fr', 'value' => 'Bonjour']);
        $this->assertDatabaseMissing('languages', ['code' => 'de']);
    }

    public function test_unused_non_default_language_can_be_deleted(): void
    {
        $service = app(LanguageAdminService::class);
        $language = new Language();
        $service->save($language, ['code' => 'fr', 'name' => 'French', 'is_active' => false]);
        $this->assertTrue($service->delete($language));
        $this->assertDatabaseMissing('languages', ['code' => 'fr']);
    }

    public function test_uppercase_language_code_is_normalized_and_duplicates_rejected(): void
    {
        $this->post('/lt/admin/languages', ['code' => ' FR ', 'name' => 'French', 'is_active' => 0])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('languages', ['code' => 'fr', 'is_active' => false]);
        $this->postJson('/lt/admin/languages', ['code' => 'Fr', 'name' => 'Duplicate'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_deleting_additional_language_removes_only_its_translations(): void
    {
        $service = app(LanguageAdminService::class);
        $language = new Language();
        $service->save($language, ['code' => 'fr', 'name' => 'French', 'is_active' => false]);
        TranslationGroup::firstOrCreate(['key' => 'language_test'], ['name' => 'Language test']);
        foreach (['lt' => 'Labas', 'en' => 'Hello', 'fr' => 'Bonjour'] as $code => $value) {
            Translation::create(['group' => 'language_test', 'key' => 'hello', 'language_code' => $code, 'value' => $value]);
        }
        Translation::create(['group' => 'language_test', 'key' => 'empty', 'language_code' => 'fr', 'value' => '']);
        app()->setLocale('fr');
        $this->assertSame('Bonjour', t('language_test.hello'));
        app()->setLocale('lt');
        $this->delete('/lt/admin/languages/' . $language->id)->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('languages', ['code' => 'fr']);
        $this->assertDatabaseMissing('translations', ['language_code' => 'fr']);
        $this->assertDatabaseHas('translations', ['group' => 'language_test', 'key' => 'hello', 'language_code' => 'lt', 'value' => 'Labas']);
        $this->assertDatabaseHas('translations', ['group' => 'language_test', 'key' => 'hello', 'language_code' => 'en', 'value' => 'Hello']);
        app()->setLocale('fr');
        $this->assertSame('Labas', t('language_test.hello'));
    }

}
