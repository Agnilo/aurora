<?php

namespace Tests\Feature;

use App\Models\Localization\{Language, Translation, TranslationGroup};
use App\Models\Preferences\AssessmentQuestion;
use App\Services\Admin\{AssessmentQuestionAdminService, TranslationGroupService};
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class TranslationIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['lt', 'en', 'fr'] as $code) {
            Language::updateOrCreate(['code' => $code], ['name' => strtoupper($code), 'is_active' => true, 'is_default' => $code === 'lt']);
        }
    }

    public function test_populated_group_cannot_be_deleted_and_empty_group_removes_its_labels(): void
    {
        $admin = $this->onboardedUser();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        $this->actingAs($admin);
        $service = app(TranslationGroupService::class);
        $service->create('F2 audit group', 'f2_audit_group');
        $group = TranslationGroup::where('key', 'f2_audit_group')->firstOrFail();
        $identity = ['group' => 'f2_audit_group', 'key' => 'example', 'language_code' => 'fr'];
        Translation::create($identity + ['value' => 'Bonjour']);
        $route = route('admin.translation-groups.destroy', ['locale' => 'lt', 'translation_group' => $group->id]);
        $this->delete($route)->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('translation_groups', ['id' => $group->id]);
        $this->assertDatabaseHas('translations', $identity);
        Translation::where($identity)->delete();
        $this->delete($route)->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('translation_groups', ['id' => $group->id]);
        $this->assertDatabaseMissing('translations', ['group' => 'group', 'key' => 'f2_audit_group.group']);
    }

    public function test_question_edit_invalidates_already_loaded_translation_service(): void
    {
        $question = AssessmentQuestion::create([
            'code' => 'f2_cache_test', 'questionnaire_type' => 'onboarding',
            'questionnaire_version' => '1.0', 'locale' => 'lt',
            'text' => 'Original', 'text_key' => 'preferences.f2_cache_test',
            'answer_type' => 'single', 'options' => [], 'sort_order' => 1, 'is_required' => true,
        ]);
        $identity = ['group' => 'preferences', 'key' => 'f2_cache_test', 'language_code' => 'lt'];
        Translation::create($identity + ['value' => 'Senas tekstas']);
        app()->setLocale('lt');
        $translations = app(TranslationService::class);
        $translations->flushCache();
        $this->assertSame('Senas tekstas', $translations->get('preferences.f2_cache_test'));
        app(AssessmentQuestionAdminService::class)->update($question, static fn() => [
            'sort_order' => 2, 'question_translations' => ['lt' => 'Naujas tekstas'], 'option_translations' => [],
        ]);
        $this->assertSame('Naujas tekstas', $translations->get('preferences.f2_cache_test'));
    }
}
