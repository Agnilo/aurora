<?php

namespace Tests\Feature;

use App\Models\Localization\Language;
use App\Models\Localization\Translation;
use App\Models\Localization\TranslationGroup;
use App\Services\TranslationService;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;
use Tests\Support\AuroraModuleTestCase;

final class LanguageLifecycleIntegrationTest extends AuroraModuleTestCase
{
    private const GROUP = 'language_lifecycle';

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['lt' => 'Lithuanian', 'en' => 'English'] as $code => $name) {
            Language::updateOrCreate(['code' => $code], [
                'name' => $name,
                'is_active' => true,
                'is_default' => $code === 'lt',
            ]);
        }
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        TranslationGroup::firstOrCreate(['key' => self::GROUP], ['name' => 'Lifecycle']);
        foreach (['lt' => 'Labas :name', 'en' => 'Hello :name'] as $code => $value) {
            Translation::updateOrCreate($this->identity($code), ['value' => $value]);
        }
        app(TranslationService::class)->flushCache();
    }

    /** @return array{group: string, key: string, language_code: string} */
    private function identity(string $code): array
    {
        return ['group' => self::GROUP, 'key' => 'greeting', 'language_code' => $code];
    }

    private function createLanguage(string $code, string $name): Language
    {
        $this->post('/lt/admin/languages', [
            'code' => $code,
            'name' => $name,
            'is_active' => 0,
            'is_default' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();
        return Language::where('code', strtolower(trim($code)))->firstOrFail();
    }

    private function setActive(Language $language, bool $active): void
    {
        $this->put('/lt/admin/languages/' . $language->id, [
            'code' => $language->code,
            'name' => $language->name,
            'is_active' => (int) $active,
            'is_default' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    private function import(string $csv): void
    {
        $this->post('/lt/admin/translations/import', [
            'file' => UploadedFile::fake()->createWithContent('lifecycle.csv', $csv),
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_two_additional_languages_complete_independent_lifecycles(): void
    {
        $fr = $this->createLanguage('FR', 'French');
        $pt = $this->createLanguage('PT-BR', 'Portuguese (Brazil)');
        $ltId = Translation::where($this->identity('lt'))->firstOrFail()->id;
        $enId = Translation::where($this->identity('en'))->firstOrFail()->id;

        $this->get('/lt/admin/translations?group=' . self::GROUP . '&sort=lang_pt-br')
            ->assertOk()->assertViewHas('languages', fn($codes) => $codes->contains('fr') && $codes->contains('pt-br'));
        $this->assertDatabaseMissing('translations', $this->identity('fr'));
        $this->assertDatabaseMissing('translations', $this->identity('pt-br'));

        $csv = $this->get('/lt/admin/translations/export')->assertOk()->assertDownload()->streamedContent();
        $handle = fopen('php://temp', 'w+');
        $this->assertIsResource($handle);
        $rows = [];
        try {
            fwrite($handle, $csv);
            rewind($handle);
            $this->assertSame(['group', 'key', 'language_code', 'value'], fgetcsv($handle, 0, ',', '"', ''));
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if ($row[0] === self::GROUP && $row[1] === 'greeting') {
                    $rows[$row[2]] = $row[3];
                }
            }
        } finally {
            fclose($handle);
        }
        $this->assertSame('', $rows['fr']);
        $this->assertSame('', $rows['pt-br']);

        $input = "group,key,language_code,value\n"
            . self::GROUP . ",greeting,fr,Bonjour :name\n"
            . self::GROUP . ",greeting,pt-br,Olá :name\n"
            . self::GROUP . ",greeting,lt,Sveiki :name\n"
            . self::GROUP . ",greeting,en,\n";
        $this->import($input);
        $this->import($input);
        $this->assertSame(4, Translation::where('group', self::GROUP)->where('key', 'greeting')->count());
        $this->assertDatabaseHas('translations', ['id' => $ltId, 'value' => 'Sveiki :name']);
        $this->assertDatabaseHas('translations', ['id' => $enId, 'value' => 'Hello :name']);

        $this->setActive($fr, true);
        $this->setActive($pt, true);
        $frenchUser = $this->onboardedUser();
        $portugueseUser = $this->onboardedUser();
        $this->actingAs($frenchUser)->from(route('home', ['locale' => 'lt']))->get('/fr/lang')->assertRedirect();
        $this->actingAs($portugueseUser)->from(route('home', ['locale' => 'lt']))->get('/pt-br/lang')->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $frenchUser->id, 'preferred_locale' => 'fr']);
        $this->assertDatabaseHas('users', ['id' => $portugueseUser->id, 'preferred_locale' => 'pt-br']);
        $this->get('/pt-br')->assertOk()->assertSee('lang="pt-br"', false);
        app()->setLocale('pt-br');
        $this->assertSame('Olá Ada', t(self::GROUP . '.greeting', ['name' => 'Ada']));

        $this->actingAs($this->owner)->delete('/lt/admin/languages/' . $fr->id)
            ->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('languages', ['id' => $fr->id]);
        $this->setActive($fr, false);
        $this->assertDatabaseHas('users', ['id' => $frenchUser->id, 'preferred_locale' => 'lt']);
        $this->assertDatabaseHas('users', ['id' => $portugueseUser->id, 'preferred_locale' => 'pt-br']);
        $this->assertDatabaseHas('translations', $this->identity('fr') + ['value' => 'Bonjour :name']);
        $this->delete('/lt/admin/languages/' . $fr->id)->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('languages', ['code' => 'fr']);
        $this->assertDatabaseMissing('translations', ['language_code' => 'fr']);
        $this->assertDatabaseHas('translations', $this->identity('pt-br') + ['value' => 'Olá :name']);
        $this->assertDatabaseHas('translations', ['id' => $ltId, 'value' => 'Sveiki :name']);
        $this->assertDatabaseHas('translations', ['id' => $enId, 'value' => 'Hello :name']);
        $this->assertDatabaseHas('languages', ['code' => 'pt-br', 'is_active' => true]);

        $this->createLanguage('fr', 'French');
        $this->assertDatabaseMissing('translations', ['language_code' => 'fr']);
        app()->setLocale('fr');
        $this->assertSame('Sveiki Ada', t(self::GROUP . '.greeting', ['name' => 'Ada']));
    }

    public function test_user_cannot_modify_catalog_even_in_additional_active_language(): void
    {
        $fr = $this->createLanguage('fr', 'French');
        $this->setActive($fr, true);
        $ordinary = $this->onboardedUser();
        $this->actingAs($ordinary);
        $this->get('/fr/admin/languages')->assertForbidden();
        $this->post('/fr/admin/languages', ['code' => 'de', 'name' => 'German'])->assertForbidden();
        $this->put('/fr/admin/languages/' . $fr->id, ['code' => 'fr', 'name' => 'Changed'])->assertForbidden();
        $this->delete('/fr/admin/languages/' . $fr->id)->assertForbidden();
        $this->get('/fr/admin/translations/export')->assertForbidden();
        $this->post('/fr/admin/translations/import', [
            'file' => UploadedFile::fake()->createWithContent('blocked.csv', "group,key,language_code,value\n" . self::GROUP . ",greeting,lt,Blocked\n"),
        ])->assertForbidden();
        $this->assertDatabaseHas('languages', ['id' => $fr->id, 'name' => 'French', 'is_active' => true]);
        $this->assertDatabaseMissing('languages', ['code' => 'de']);
        $this->assertDatabaseHas('translations', $this->identity('lt') + ['value' => 'Labas :name']);
    }

    public function test_invalid_locale_cannot_be_used_to_submit_mutations(): void
    {
        $fr = $this->createLanguage('fr', 'French');
        foreach (['fr', 'zz'] as $code) {
            $this->post('/' . $code . '/admin/languages', ['code' => 'de', 'name' => 'German'])->assertNotFound();
            $this->delete('/' . $code . '/admin/languages/' . $fr->id)->assertNotFound();
            $this->get('/' . $code . '/lang')->assertStatus(400);
        }
        $this->assertDatabaseMissing('languages', ['code' => 'de']);
        $this->assertDatabaseHas('languages', ['id' => $fr->id, 'is_active' => false]);
    }
}
