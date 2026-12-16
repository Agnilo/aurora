<?php

namespace Tests\Feature;

use App\Models\Localization\Language;
use App\Models\Localization\Translation;
use App\Models\Localization\TranslationGroup;
use App\Models\User;
use App\Services\Admin\LanguageAdminService;
use App\Services\LegalRegistrationService;
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DynamicLanguageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['lt' => 'Lithuanian', 'en' => 'English', 'fr' => 'French'] as $code => $name) {
            Language::updateOrCreate(['code' => $code], ['name' => $name, 'is_active' => $code !== 'fr', 'is_default' => $code === 'lt']);
        }
    }

    private function french(bool $active): Language
    {
        $language = Language::where('code', 'fr')->firstOrFail();
        app(LanguageAdminService::class)->save($language, ['code' => 'fr', 'name' => 'French', 'is_active' => $active]);
        return $language;
    }

    public function test_inactive_language_is_hidden_and_invalid_url_does_not_loop(): void
    {
        $this->get('/lt')->assertOk()->assertDontSee(route('lang.switch', ['locale' => 'fr']));
        $this->get('/fr/dashboard')->assertRedirect(route('home', ['locale' => 'lt']));
        $this->post('/fr/login')->assertNotFound();
        $this->get('/fr/lang')->assertStatus(400);
    }

    public function test_activated_language_appears_and_switches_existing_page(): void
    {
        $this->french(true);
        $this->get('/lt')->assertOk()->assertSee(route('lang.switch', ['locale' => 'fr']));
        $this->from(route('login', ['locale' => 'lt']))->get('/fr/lang')
            ->assertRedirect(route('login', ['locale' => 'fr']))->assertSessionHas('locale', 'fr');
        $this->get('/fr/login')->assertOk()->assertSee('lang="fr"', false);
    }

    public function test_switch_preserves_plan_tab_and_query(): void
    {
        $this->french(true);
        $this->actingAs($this->onboardedUser());
        $previous = route('plans.index', ['locale' => 'lt', 'tab' => 'habits', 'search' => 'abc']);
        $this->from($previous)->get('/fr/lang')->assertRedirect(route('plans.index', ['locale' => 'fr', 'tab' => 'habits', 'search' => 'abc']));
    }

    public function test_active_language_cannot_be_deleted_until_deactivated(): void
    {
        $language = $this->french(true);
        $service = app(LanguageAdminService::class);
        $this->assertFalse($service->delete($language));
        $this->assertDatabaseHas('languages', ['code' => 'fr']);
        $this->french(false);
        $this->assertTrue($service->delete($language));
        $this->assertDatabaseMissing('languages', ['code' => 'fr']);
    }

    public function test_admin_language_delete_uses_existing_dialog_and_active_guard(): void
    {
        $language = $this->french(true);
        $user = $this->onboardedUser();
        $user->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        $this->actingAs($user);
        $this->get('/lt/admin/languages')->assertOk()->assertSee('aurora-admin-confirm', false)
            ->assertSee('language-delete-info-' . $language->id, false);
        $this->delete('/lt/admin/languages/' . $language->id)->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('languages', ['code' => 'fr']);
        $this->french(false);
        $this->get('/lt/admin/languages')->assertOk()->assertSee('data-aurora-confirm-delete', false)
            ->assertDontSee('data-native-confirm', false);
    }

    public function test_language_choice_is_saved_to_account_and_restored_on_login(): void
    {
        $this->french(true);
        $user = User::factory()->create();
        $this->actingAs($user)->from(route('home', ['locale' => 'lt']))->get('/fr/lang')->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'preferred_locale' => 'fr']);
        $this->post('/fr/logout')->assertRedirect('/');
        $this->post('/lt/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', ['locale' => 'fr']));
        $this->french(false);
        $this->post('/lt/logout')->assertRedirect('/');
        $this->post('/lt/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', ['locale' => 'lt']));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'preferred_locale' => 'lt']);
    }

    public function test_default_language_is_used_at_root(): void
    {
        app(LanguageAdminService::class)->save(Language::where('code', 'fr')->firstOrFail(), ['code' => 'fr', 'name' => 'French', 'is_default' => true]);
        $this->get('/')->assertRedirect(route('home', ['locale' => 'fr']));
    }

    public function test_missing_translations_use_lithuanian_then_english_for_keys_and_groups(): void
    {
        TranslationGroup::firstOrCreate(['key' => 'dynamic_language_test'], ['name' => 'Dynamic language test']);
        foreach ([['lt', 'first', 'Labas'], ['en', 'first', 'Hello'], ['en', 'second', 'Only English'], ['fr', 'first', '']] as [$locale, $key, $value]) {
            Translation::create(['group' => 'dynamic_language_test', 'key' => $key, 'language_code' => $locale, 'value' => $value]);
        }
        $service = app(TranslationService::class);
        $service->flushCache();
        app()->setLocale('fr');
        $this->assertSame('Labas', $service->get('dynamic_language_test.first'));
        $this->assertSame('Only English', $service->get('dynamic_language_test.second'));
        $this->assertSame('Labas', $service->group('dynamic_language_test')['first']);
        $this->assertSame('Only English', $service->group('dynamic_language_test')['second']);
    }

    public function test_legal_documents_fall_back_to_actual_lithuanian_document(): void
    {
        $this->french(true);
        $this->get('/fr/legal/privacy')->assertOk()->assertSee('class="legal-document" lang="lt"', false);
        $legal = app(LegalRegistrationService::class);
        $this->assertSame($legal->snapshot('lt'), $legal->snapshot('fr'));
    }
}
